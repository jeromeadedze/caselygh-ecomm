<?php

require_once __DIR__ . "/../core/core.php";
require_once __DIR__ . "/../controllers/SubscriberController.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('../index.php');
}
verify_csrf();

$thanks = "You're on the list. We'll email you about new drops and offers.";

// Bots fill in the hidden field too. Pretend it worked.
if (trim((string) ($_POST['website'] ?? '')) !== '') {
    $_SESSION['success'] = $thanks;
    redirect_back();
}

// The same reply whether or not the email was already on the list, so the form can't be used
// to find out who subscribes.
$result = (new SubscriberController())->subscribe($_POST['email'] ?? '', is_logged_in() ? get_user_id() : null);
if ($result['success']) {
    $_SESSION['success'] = $thanks;
} else {
    $_SESSION['error'] = $result['error'];
}
redirect_back();
