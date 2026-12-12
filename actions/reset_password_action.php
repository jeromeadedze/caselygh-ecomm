<?php
/*
 * What this file does: Form handler: saves the new password from a reset link and emails a confirmation.
 *
 * AI Contribution: 80%
 * Independent Contribution: 20%
 *
 * AI-assisted sections:
 * - Writing it from my instructions.
 *
 * Independently developed:
 * - Deciding what it should do and how it should behave.
 * - Reviewing, testing it, and getting problems fixed.
 */

require_once __DIR__ . "/../core/core.php";
require_once __DIR__ . "/../controllers/CustomerController.php";
require_once __DIR__ . "/../core/mailer.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('../views/forgot_password.php');
}
verify_csrf();

$token = (string) ($_POST['token'] ?? '');
$result = (new CustomerController())->resetPassword($token, $_POST['customer_pass'] ?? '', $_POST['confirm_pass'] ?? '');
if (!$result['success']) {
    $_SESSION['error'] = $result['error'];
    redirect(!empty($result['expired']) ? '../views/forgot_password.php' : '../views/reset_password.php?token=' . urlencode($token));
}

// Let them know, in case it wasn't them.
$user = $result['user'];
$first = strtok($user['customer_name'], ' ');
send_mail(
    $user['customer_email'],
    $user['customer_name'],
    'Your Casely password was changed',
    mail_layout("Hi $first, your password was changed", [
        "The password for your Casely account was just changed. You can now log in with the new one.",
    ], 'Log in', site_url() . '/views/login.php', "If you didn't do this, reply to this email or message us on Instagram straight away."),
    "Hi $first,\n\nThe password for your Casely account was just changed. You can now log in with the new one.\n\nIf you didn't do this, reply to this email or message us on Instagram straight away.\n"
);

$_SESSION['success'] = 'Password changed. Log in with your new password.';
$_SESSION['old_email'] = $user['customer_email'];
redirect('../views/login.php');
