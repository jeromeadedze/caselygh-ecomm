<?php
/*
 * What this file does: Adds an email to the newsletter list.
 *
 * AI Contribution: 80%
 * Independent Contribution: 20%
 *
 * AI-assisted sections:
 * - Writing the handler from my instructions.
 *
 * Independently developed:
 * - Deciding what it should do and how it should behave.
 * - Reviewing, testing in the browser and on my phone, and getting problems fixed.
 */

require_once __DIR__ . "/../core/core.php";
require_once __DIR__ . "/../controllers/SubscriberController.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('../index.php');
}
verify_csrf();

// Back to the sign-up in the footer of the page they came from. Without JavaScript the page
// reloads there; with it, only the footer box is swapped (data-inline).
$back = strtok($_SERVER['HTTP_REFERER'] ?? '../index.php', '#') . '#footer-signup';
$email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));

// Bots fill in the hidden field too. Pretend it worked.
if (trim((string) ($_POST['website'] ?? '')) !== '') {
    $_SESSION['signup_done'] = $email;
    redirect($back);
}

// The same reply whether or not the email was already on the list, so the form can't be used
// to find out who subscribes.
$result = (new SubscriberController())->subscribe($email, is_logged_in() ? get_user_id() : null);
if ($result['success']) {
    $_SESSION['signup_done'] = $email;
} else {
    $_SESSION['signup_error'] = $result['error'];
    $_SESSION['signup_old'] = mb_substr($email, 0, 150);
}
redirect($back);
