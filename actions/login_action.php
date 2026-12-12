<?php
/*
 * What this file does: Form handler: logs a customer in, keeps their guest cart, then sends them on.
 *
 * AI Contribution: 5%
 * Independent Contribution: 95%
 *
 * AI-assisted sections:
 * - The "Welcome back" message shown after logging in.
 *
 * Independently developed:
 * - My lab work: the whole handler.
 */

require_once __DIR__ . "/../core/core.php";
require_once __DIR__ . "/../controllers/CustomerController.php";
require_once __DIR__ . "/../controllers/CartController.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('../views/login.php');
}
verify_csrf();

$email = strtolower(trim($_POST['customer_email'] ?? ''));
$pass = $_POST['customer_pass'] ?? '';

if ($email === '' || $pass === '') {
    $_SESSION['error'] = 'Enter your email and password.';
    redirect('../views/login.php');
}

$result = (new CustomerController())->login($email, $pass);
if (!$result['success']) {
    $_SESSION['error'] = $result['error'];
    $_SESSION['old_email'] = $email;
    redirect('../views/login.php');
}

login_user($result['user']);
(new CartController())->attachCustomer(get_cart_key(), get_user_id());
$_SESSION['success'] = "Welcome back, " . strtok($result['user']['customer_name'], ' ') . "! You're logged in.";

// Admins go to the dashboard; customers go back to where they were heading.
if (is_admin()) {
    redirect('../views/admin/dashboard.php');
}
$next = $_SESSION['redirect_after_login'] ?? '../index.php';
unset($_SESSION['redirect_after_login']);
redirect($next);
