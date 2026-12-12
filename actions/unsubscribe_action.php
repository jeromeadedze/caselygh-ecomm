<?php
/*
 * What this file does: Admin: removes someone from the email list.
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

// The team removes someone who asks to leave the list.
require_admin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('../views/admin/subscribers.php');
}
verify_csrf();

if ((new SubscriberController())->unsubscribe($_POST['subscriber_id'] ?? 0)) {
    $_SESSION['success'] = "Removed from the email list.";
} else {
    $_SESSION['error'] = "Unable to remove that email. It may already be off the list.";
}
redirect_back('../views/admin/subscribers.php');
