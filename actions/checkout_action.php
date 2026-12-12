<?php
/*
 * What this file does: Checkout: checks stock, delivery and discount, creates the order, then starts
 *   the Paystack payment.
 *
 * AI Contribution: 80%
 * Independent Contribution: 20%
 *
 * AI-assisted sections:
 * - Writing the checkout steps (stock check, delivery quote, discount); it calls my Paystack
 *   initialize() from my instructions.
 *
 * Independently developed:
 * - Deciding what it should do and how it should behave.
 * - Reviewing, testing in the browser and on my phone, and getting problems fixed.
 */

require_once __DIR__ . "/../core/core.php";
require_once __DIR__ . "/../controllers/CartController.php";
require_once __DIR__ . "/../controllers/OrderController.php";
require_once __DIR__ . "/../controllers/PaymentController.php";
require_once __DIR__ . "/../controllers/DeliveryController.php";
require_once __DIR__ . "/../controllers/DiscountController.php";
require_once __DIR__ . "/../controllers/CustomerController.php";

// No login needed: guests check out with just an email.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('../views/checkout.php');
}
verify_csrf();

$cartCtrl = new CartController();
$items = $cartCtrl->getCartItems(get_cart_key());
if ($problems = $cartCtrl->findStockProblems($items)) {
    $_SESSION['error'] = "Not enough stock for: " . implode(', ', $problems) . ". Lower the quantity to check out.";
    redirect('../views/cart.php');
}

$delivery = [
    'name' => $_POST['delivery_name'] ?? '',
    'phone' => $_POST['delivery_phone'] ?? '',
    'address' => $_POST['delivery_address'] ?? '',
    'city' => $_POST['delivery_city'] ?? '',
];

$weekend = !empty($_POST['weekend_delivery']);
$code = DiscountController::clean($_POST['discount_code'] ?? '');
$guestEmail = is_logged_in() ? null : trim($_POST['email'] ?? '');
$old = $delivery + ['option' => (int) ($_POST['delivery_option'] ?? 0), 'weekend' => $weekend, 'code' => $code, 'email' => $guestEmail];

$customerId = get_user_id();
if (!is_logged_in()) {
    $guest = (new CustomerController())->guestCheckout($delivery['name'], $guestEmail, $delivery['phone'], $delivery['city']);
    if (!$guest['success']) {
        $_SESSION['error'] = $guest['error'];
        $_SESSION['checkout_old'] = $old;
        redirect('../views/checkout.php');
    }
    $customerId = $guest['customer_id'];
}
$quote = (new DeliveryController())->quote($_POST['delivery_option'] ?? 0, $weekend);
if ($quote['success'] && $code !== '') {
    $discount = (new DiscountController())->apply($code, array_sum(array_column($items, 'line_total')));
    if ($discount['success']) {
        $quote['quote'] += ['discount_code' => $discount['code'], 'discount' => $discount['discount']];
    } else {
        $quote = $discount;
    }
}
$orderCtrl = new OrderController();
$created = $quote['success']
    ? $orderCtrl->createFromCart($customerId, $delivery, $items, $quote['quote'])
    : $quote;
if (!$created['success']) {
    $_SESSION['error'] = $created['error'];
    $_SESSION['checkout_old'] = $old;
    redirect('../views/checkout.php');
}

// The cart is cleared only after Paystack confirms payment, so a customer
// who backs out of payment still has their cart.
$order = $orderCtrl->getOrder($created['order_id']);
if (!is_logged_in()) {
    remember_guest_order($order['order_id']);
}
$payment = (new PaymentController())->initialize($order, $order['customer_email']);
if (!$payment['success']) {
    $_SESSION['error'] = $payment['error'];
    redirect('../views/order_confirmation.php?order=' . (int) $order['order_id']);
}

// Off to Paystack's secure checkout page.
redirect($payment['url']);
