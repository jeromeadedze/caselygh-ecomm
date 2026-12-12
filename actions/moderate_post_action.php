<?php
/*
 * What this file does: Admin: approves or rejects a community photo.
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
require_once __DIR__ . "/../controllers/CommunityController.php";

require_admin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('../views/admin/community.php');
}
verify_csrf();

$decision = $_POST['decision'] ?? '';
if ((new CommunityController())->moderate((int) ($_POST['post_id'] ?? 0), $decision)) {
    $_SESSION['success'] = $decision === 'approved' ? "Post approved and discount code created." : "Post removed from the wall.";
} else {
    $_SESSION['error'] = "Unable to save that decision. Try again.";
}
redirect_back('../views/admin/community.php');
