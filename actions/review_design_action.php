<?php
/*
 * What this file does: Admin: approves or rejects a custom design before printing, and emails
 *   the customer when a design is rejected.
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
require_once __DIR__ . "/../controllers/CustomDesignController.php";
require_once __DIR__ . "/../controllers/OrderMailer.php";

require_admin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('../views/admin/designs.php');
}
verify_csrf();

$decision = $_POST['decision'] ?? '';
$note = $_POST['note'] ?? '';
$designId = (int) ($_POST['design_id'] ?? 0);
$ok = (new CustomDesignController())->review($designId, $decision, $note);

if (!$ok) {
    $_SESSION['error'] = $decision === 'rejected'
        ? "Add a reason for rejecting this design."
        : "Unable to save that decision. Try again.";
} elseif ($decision === 'approved') {
    $_SESSION['success'] = "Design approved for printing.";
} else {
    $sent = (new OrderMailer())->sendDesignRejected($designId);
    $_SESSION['warning'] = $sent
        ? "Design rejected. We emailed the customer the reason and asked for a new design or whether they want a refund. Follow up under Rejected."
        : "Design rejected, but the email to the customer didn't send. Contact them from the Rejected tab.";
}
redirect('../views/admin/designs.php');
