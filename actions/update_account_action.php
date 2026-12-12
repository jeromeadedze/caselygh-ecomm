<?php
/*
 * What this file does: Form handler for My account > Account settings: saves details, email,
 *   password and the email-list choice.
 *
 * AI Contribution: 80%
 * Independent Contribution: 20%
 *
 * AI-assisted sections:
 * - Writing it from my instructions.
 *
 * Independently developed:
 * - Deciding what customers can change and how it should behave.
 * - Reviewing, testing it, and getting problems fixed.
 */

require_once __DIR__ . "/../core/core.php";
require_once __DIR__ . "/../controllers/CustomerController.php";
require_once __DIR__ . "/../controllers/SubscriberController.php";
require_once __DIR__ . "/../core/mailer.php";

require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('../views/account.php#settings');
}
verify_csrf();

$customers = new CustomerController();
$id = get_user_id();
$form = $_POST['form'] ?? '';
$back = '../views/account.php#' . (in_array($form, ['details', 'password', 'email', 'newsletter'], true) ? 'settings-' . $form : 'settings');

switch ($form) {
    case 'details':
        $result = $customers->updateDetails($id, $_POST['customer_name'] ?? '', $_POST['customer_contact'] ?? '', $_POST['customer_city'] ?? '');
        if ($result['success']) {
            $_SESSION['customer_name'] = trim($_POST['customer_name']);
            $_SESSION['success'] = 'Your details are saved.';
        }
        break;

    case 'email':
        $result = $customers->changeEmail($id, $_POST['customer_email'] ?? '', $_POST['current_pass'] ?? '');
        if ($result['success']) {
            $_SESSION['customer_email'] = strtolower(trim($_POST['customer_email']));
            // Keep the email list on the new address.
            $subs = new SubscriberController();
            if ($subs->isSubscribed($result['old_email'])) {
                $subs->unsubscribeEmail($result['old_email']);
                $subs->subscribe($_SESSION['customer_email'], $id);
            }
            // Tell the old address, in case someone else made the change.
            $first = strtok($result['name'], ' ');
            send_mail($result['old_email'], $result['name'], 'Your Casely email was changed',
                mail_layout("Hi $first, your email was changed", [
                    "The email for your Casely account was changed to {$_SESSION['customer_email']}. From now on, log in with the new address.",
                ], null, null, "If you didn't do this, message us on WhatsApp at 0509868659 straight away."),
                "Hi $first,\n\nThe email for your Casely account was changed to {$_SESSION['customer_email']}.\nIf you didn't do this, message us on WhatsApp at 0509868659 straight away.\n");
            $_SESSION['success'] = 'Email changed. Log in with ' . $_SESSION['customer_email'] . ' from now on.';
        }
        break;

    case 'password':
        $result = $customers->changePassword($id, $_POST['current_pass'] ?? '', $_POST['customer_pass'] ?? '', $_POST['confirm_pass'] ?? '');
        if ($result['success']) {
            session_regenerate_id(true);
            $first = strtok($result['user']['customer_name'], ' ');
            send_mail($result['user']['customer_email'], $result['user']['customer_name'], 'Your Casely password was changed',
                mail_layout("Hi $first, your password was changed", [
                    "The password for your Casely account was just changed from your account page.",
                ], null, null, "If you didn't do this, use Forgot your password on the login page, or message us on WhatsApp at 0509868659."),
                "Hi $first,\n\nThe password for your Casely account was just changed.\nIf you didn't do this, use Forgot your password on the login page, or message us on WhatsApp at 0509868659.\n");
            $_SESSION['success'] = 'Password changed.';
        }
        break;

    case 'newsletter':
        $subs = new SubscriberController();
        if (!empty($_POST['subscribe'])) {
            $result = $subs->subscribe($_SESSION['customer_email'], $id);
            if ($result['success']) {
                $_SESSION['success'] = "You're on the list. We'll email you about new designs and offers.";
            }
        } else {
            $subs->unsubscribeEmail($_SESSION['customer_email']);
            $result = ['success' => true];
            $_SESSION['success'] = "You're off the list. You'll still get emails about your orders.";
        }
        break;

    default:
        $result = ['success' => false, 'error' => 'Unable to save that. Try again.'];
}

if (!$result['success']) {
    if (!empty($result['field'])) {
        // Shown under the field that needs fixing, with what was typed kept (never passwords).
        $keep = ['details' => ['customer_name', 'customer_contact', 'customer_city'], 'email' => ['customer_email']][$form] ?? [];
        $_SESSION['account_error'] = [
            'form' => $form,
            'field' => $result['field'],
            'message' => $result['error'],
            'old' => array_intersect_key(array_map(fn($v) => is_string($v) ? $v : '', $_POST), array_flip($keep)),
        ];
    } else {
        $_SESSION['error'] = $result['error'];
    }
}
redirect($back);
