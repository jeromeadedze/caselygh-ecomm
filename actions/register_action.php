<?php
/*
 * What this file does: Form handler: creates an account, logs it in and keeps the guest cart.
 *
 * AI Contribution: 15%
 * Independent Contribution: 85%
 *
 * AI-assisted sections:
 * - Sending the welcome email after sign-up.
 *
 * Independently developed:
 * - My lab work: the whole handler.
 */

require_once __DIR__ . "/../core/core.php";
require_once __DIR__ . "/../controllers/CustomerController.php";
require_once __DIR__ . "/../controllers/CartController.php";
require_once __DIR__ . "/../core/mailer.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('../views/register.php');
}
verify_csrf();

$name = trim($_POST['customer_name'] ?? '');
$email = strtolower(trim($_POST['customer_email'] ?? ''));
$contact = trim($_POST['customer_contact'] ?? '');
$city = trim($_POST['customer_city'] ?? '');

$result = (new CustomerController())->register(
    $name, $email, $_POST['customer_pass'] ?? '', $_POST['confirm_pass'] ?? '', $contact, $city
);

if (!$result['success']) {
    $_SESSION['error'] = $result['error'];
    $_SESSION['old_register'] = compact('name', 'email', 'contact', 'city');
    redirect('../views/register.php');
}

// Log the new customer straight in and keep their cart.
login_user($result['user']);
(new CartController())->attachCustomer(get_cart_key(), get_user_id());
$_SESSION['success'] = "Welcome to Casely, " . strtok($result['user']['customer_name'], ' ') . "!";

// Welcome email. If it can't be sent, sign-up still works.
$first = strtok($result['user']['customer_name'], ' ');
$shop = site_url() . '/views/shop.php';
$design = site_url() . '/views/design.php';
send_mail(
    $result['user']['customer_email'],
    $result['user']['customer_name'],
    "Welcome to Casely, $first",
    mail_layout("Welcome to Casely, $first!", [
        "Your account is ready. You can now save case designs as drafts, see all your orders in one place and check out faster.",
        "Browse our ready-made cases, or design your own with your photos and name.",
    ], 'Start shopping', $shop, "Want something one of a kind? Design your own case: $design"),
    "Welcome to Casely, $first!\n\nYour account is ready. You can now save case designs as drafts, see all your orders in one place and check out faster.\n\nStart shopping: $shop\nDesign your own case: $design\n"
);

$next = $_SESSION['redirect_after_login'] ?? '../index.php';
unset($_SESSION['redirect_after_login']);
redirect($next);
