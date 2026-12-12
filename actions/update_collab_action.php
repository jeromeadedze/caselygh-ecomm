<?php
/*
 * What this file does: Admin: moves a collab request to another status.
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
require_once __DIR__ . "/../controllers/CollabController.php";

require_admin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('../views/admin/collabs.php');
}
verify_csrf();

$status = $_POST['status'] ?? '';
if ((new CollabController())->setStatus((int) ($_POST['request_id'] ?? 0), $status)) {
    $_SESSION['success'] = [
        'new' => "Request moved back to New.",
        'replied' => "Request marked as replied.",
        'archived' => "Request archived.",
    ][$status];
} else {
    $_SESSION['error'] = "Unable to update that request. Try again.";
}
redirect_back('../views/admin/collabs.php');
