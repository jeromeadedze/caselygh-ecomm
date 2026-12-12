<?php
/*
 * What this file does: Saves a 'Let's collab' request from the Community page.
 *
 * AI Contribution: 80%
 * Independent Contribution: 20%
 *
 * AI-assisted sections:
 * - Writing the handler and its limits from my instructions.
 *
 * Independently developed:
 * - Deciding what it should do and how it should behave.
 * - Reviewing, testing in the browser and on my phone, and getting problems fixed.
 */

require_once __DIR__ . "/../core/core.php";
require_once __DIR__ . "/../controllers/CollabController.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('../views/community.php#lets-collab');
}
verify_csrf();

$back = '../views/community.php#lets-collab';

// Bots fill in every field, including this hidden one. Pretend it worked.
if (trim((string) ($_POST['website'] ?? '')) !== '') {
    $_SESSION['collab_sent_ok'] = trim((string) ($_POST['contact'] ?? ''));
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
    // The form is swapped for a thank-you message (views/layout/collab_form.php).
    $_SESSION['collab_sent_ok'] = trim((string) $input['contact']);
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
