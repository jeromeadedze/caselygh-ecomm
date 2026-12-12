<?php
/*
 * What this file does: Admin button: asks Paystack whether an unpaid order was in fact paid, and marks
 *   it paid if so.
 *
 * AI Contribution: 50%
 * Independent Contribution: 50%
 *
 * AI-assisted sections:
 * - Help writing this admin button on top of my verify() logic.
 *
 * Independently developed:
 * - The Paystack integration: starting payments, verifying them with Paystack, and the webhook.
 * - Setting up the Paystack keys and testing payments.
 */
// Admin > Orders: ask Paystack about an order that is still awaiting payment.
// If the customer did pay (e.g. they closed the tab before coming back), the order
// is marked paid, stock goes down and the discount code counts as used, exactly as
// if they had come back from Paystack themselves.
require_once __DIR__ . "/../core/core.php";
require_once __DIR__ . "/../controllers/PaymentController.php";
require_once __DIR__ . "/../controllers/OrderController.php";

require_admin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('../views/admin/orders.php');
}
verify_csrf();

$orderId = (int) ($_POST['order_id'] ?? 0);
$payment = (new OrderController())->getPaymentForOrder($orderId);
if (!$payment) {
    $_SESSION['error'] = "This order has no payment yet. The customer didn't reach Paystack.";
} elseif ((new PaymentController())->verify($payment['reference'])['success']) {
    $_SESSION['success'] = "Paystack confirmed the payment. The order is now paid.";
} else {
    $_SESSION['warning'] = "Paystack has no completed payment for this order yet. If the customer says they paid, ask for their Paystack receipt.";
}
redirect_back('../views/admin/orders.php');
