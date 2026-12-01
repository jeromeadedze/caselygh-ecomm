<?php

require_once __DIR__ . "/../core/core.php";
require_once __DIR__ . "/../controllers/CollabController.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('../views/community.php#lets-collab');
}
verify_csrf();

$back = '../views/community.php#lets-collab';

// Bots fill in every field, including this hidden one. Pretend it worked.
if (trim((string) ($_POST['website'] ?? '')) !== '') {
    $_SESSION['success'] = "Thanks, we got your collab idea. We'll get back to you soon.";
    redirect($back);
}

// A few requests per visitor per hour.
$recent = array_filter($_SESSION['collab_sent'] ?? [], fn($t) => $t > time() - 3600);
if (count($recent) >= CollabController::HOURLY_LIMIT) {
    $_SESSION['error'] = "You've sent a few requests already. We'll reply to those first, so try again in an hour.";
    redirect($back);
}

$fields = ['name', 'instagram', 'contact', 'idea'];
$input = array_intersect_key($_POST, array_flip($fields));
$result = (new CollabController())->submit(is_logged_in() ? get_user_id() : null, $input);

if ($result['success']) {
    $recent[] = time();
    $_SESSION['collab_sent'] = array_values($recent);
    unset($_SESSION['collab_old']);
    $_SESSION['success'] = "Thanks, we got your collab idea. The Casely team will reply on the contact you gave us.";
} else {
    // Keep what they typed so they only fix the one field.
    $_SESSION['collab_old'] = array_map(fn($v) => mb_substr(trim((string) $v), 0, 1000), $input);
    if ($result['field']) {
        $_SESSION['collab_error'] = ['field' => $result['field'], 'message' => $result['error']];
    } else {
        $_SESSION['error'] = $result['error'];
    }
}
redirect($back);
