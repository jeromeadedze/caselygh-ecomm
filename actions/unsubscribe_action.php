<?php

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
