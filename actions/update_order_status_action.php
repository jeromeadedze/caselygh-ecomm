<?php
/*
 * What this file does: Admin: moves an order to its next status (printing, out for delivery,
 *   delivered).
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
require_once __DIR__ . "/../controllers/OrderController.php";

require_admin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('../views/admin/orders.php');
}
verify_csrf();

$status = $_POST['order_status'] ?? '';
if ((new OrderController())->updateStatus((int) ($_POST['order_id'] ?? 0), $status)) {
    $_SESSION['success'] = "Order marked as " . strtolower(order_status_label($status)) . ".";
} else {
    $_SESSION['error'] = in_array($status, OrderController::STEPS, true)
        ? "This order hasn't been paid yet, so it can't move to " . strtolower(order_status_label($status)) . ". Use Check payment first."
        : "Unable to save that status. Try again.";
}
redirect_back('../views/admin/orders.php');
