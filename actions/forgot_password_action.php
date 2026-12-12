<?php
/*
 * What this file does: Form handler: emails a password reset link if the email has an account.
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

$email = strtolower(trim($_POST['customer_email'] ?? ''));
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['error'] = 'Enter a valid email address, like name@example.com.';
    redirect('../views/forgot_password.php');
}

// At most 3 requests per 15 minutes from one browser, so nobody can flood an inbox.
$tries = array_filter($_SESSION['reset_requests'] ?? [], fn($t) => $t > time() - 900);
if (count($tries) >= 3) {
    $_SESSION['error'] = 'Too many reset requests. Wait 15 minutes and try again.';
    redirect('../views/forgot_password.php');
}
$tries[] = time();
$_SESSION['reset_requests'] = array_values($tries);

// The page says the same thing whether or not the email has an account,
// so it can't be used to find out who shops at Casely.
$reset = (new CustomerController())->createResetToken($email);
if ($reset) {
    $first = strtok($reset['user']['customer_name'], ' ');
    $link = site_url() . '/views/reset_password.php?token=' . $reset['token'];
    send_mail(
        $reset['user']['customer_email'],
        $reset['user']['customer_name'],
        'Reset your Casely password',
        mail_layout("Hi $first, reset your password", [
            "We got a request to reset the password for your Casely account.",
            "Click the button to choose a new one. The link works for 1 hour and only once.",
        ], 'Choose a new password', $link, "Didn't ask for this? You can ignore this email. Your password stays the same."),
        "Hi $first,\n\nWe got a request to reset the password for your Casely account.\nChoose a new one here (works for 1 hour, once):\n$link\n\nDidn't ask for this? Ignore this email. Your password stays the same.\n"
    );
}

$_SESSION['reset_sent'] = $email;
redirect('../views/forgot_password.php');
