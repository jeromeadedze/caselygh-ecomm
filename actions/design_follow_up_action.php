<?php
/*
 * What this file does: Admin: next steps for a rejected design: the customer wants a refund,
 *   the refund was sent, or the customer's new design is uploaded and approved.
 *
 * AI Contribution: 80%
 * Independent Contribution: 20%
 *
 * AI-assisted sections:
 * - Writing the handler from my instructions.
 *
 * Independently developed:
 * - Deciding what it should do and how it should behave.
 * - Reviewing, testing it, and getting problems fixed.
 */

require_once __DIR__ . "/../core/core.php";
require_once __DIR__ . "/../controllers/CustomDesignController.php";

require_admin();
$back = '../views/admin/designs.php?status=rejected';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect($back);
}
verify_csrf();

$designs = new CustomDesignController();
$designId = (int) ($_POST['design_id'] ?? 0);
$step = $_POST['step'] ?? '';
$design = $designs->getDesign($designId);

if (!$design || $design['status'] !== 'rejected') {
    $_SESSION['error'] = 'This design is no longer waiting for a follow-up.';
    redirect($back);
}

if ($step === 'replace') {
    $result = $designs->replaceDesign($designId, $_FILES['new_design'] ?? null);
    $done = 'New design saved and approved for printing. You can find it under Approved.';
} else {
    $result = $designs->followUp($designId, $step);
    $done = [
        'refund_due' => 'Marked as refund to send.',
        'refunded' => 'Marked as refunded. If nothing else is left in the order, cancel it on the Orders page.',
        'waiting' => 'Moved back to waiting for the customer.',
    ][$step] ?? 'Saved.';
}

if ($result === true) {
    $_SESSION['success'] = $done;
} else {
    $_SESSION['error'] = $result;
}
redirect($back . '#design-' . $designId);
