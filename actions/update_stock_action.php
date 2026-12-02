<?php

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

// One step for every phone: top everything up to a number, or add a delivery to every phone.
if (isset($_POST['bulk'])) {
    $mode = $_POST['bulk'];
    $amount = (int) ($_POST['amount'] ?? 0);
    if ($productCtrl->bulkUpdateStock($productId, $mode, $amount)) {
        $_SESSION['success'] = $mode === 'top_up'
            ? "Every phone now has at least $amount in stock."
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
