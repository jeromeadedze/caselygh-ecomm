<?php
/*
 * What this file does: Admin: updates stock for one case, many at once, or restocks all.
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
require_once __DIR__ . "/../controllers/ProductController.php";

require_admin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('../views/admin/products.php');
}
verify_csrf();

$productCtrl = new ProductController();
$productId = (int) ($_POST['product_id'] ?? 0);
$back = '../views/admin/products.php?edit=' . $productId . '#stock';
// Restocking from the cases list goes back to the list, with the same filter.
if (($_POST['back'] ?? '') === 'list') {
    $back = strtok($_SERVER['HTTP_REFERER'] ?? '../views/admin/products.php', '#') . '#all-cases';
}

// Every case at once, from the "Needs restock" list.
if (($_POST['bulk'] ?? '') === 'restock_all') {
    $amount = (int) ($_POST['amount'] ?? 0);
    $raised = $productCtrl->restockAll($amount);
    if ($raised === false) {
        $_SESSION['error'] = 'Enter a number from ' . (ProductController::LOW_STOCK + 1) . ' to 10,000.';
    } else {
        $_SESSION['success'] = $raised ? "Restocked $raised phone and case type combinations to $amount." : 'Nothing needed restocking.';
    }
    redirect($back);
}

// One step for every phone: top everything up to a number, or add a delivery to every phone.
if (isset($_POST['bulk'])) {
    $mode = $_POST['bulk'];
    $amount = (int) ($_POST['amount'] ?? 0);
    if ($productCtrl->bulkUpdateStock($productId, $mode, $amount)) {
        $title = ($_POST['product_title'] ?? '') !== '' ? ' for ' . $_POST['product_title'] : '';
        $_SESSION['success'] = $mode === 'top_up'
            ? "Restocked$title: every phone now has at least $amount."
            : "Added $amount to every phone.";
    } else {
        $_SESSION['error'] = "Enter a number from 1 to 10,000.";
    }
    redirect($back);
}

$allowed = array_map('intval', array_column($productCtrl->getVariantsForProduct($productId), 'variant_id'));
foreach ((array) ($_POST['stock'] ?? []) as $variantId => $stock) {
    // Only update variants that belong to this product.
    if (in_array((int) $variantId, $allowed, true)) {
        $productCtrl->updateVariantStock((int) $variantId, (int) $stock);
    }
}
$_SESSION['success'] = "Stock updated.";
redirect($back);
