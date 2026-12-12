<?php
/*
 * What this file does: Form handler: adds a ready-made case (phone model, case type, quantity) to the
 *   cart.
 *
 * AI Contribution: 5%
 * Independent Contribution: 95%
 *
 * AI-assisted sections:
 * - The note shown when fewer cases were added than asked for, and blocking admins from the cart.
 *
 * Independently developed:
 * - My lab work: the whole handler.
 * - Reviewing and testing every later change.
 */

require_once __DIR__ . "/../core/core.php";
require_once __DIR__ . "/../controllers/CartController.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('../views/shop.php');
}
verify_csrf();

// The Casely team manages the shop; they don't use a cart.
if (is_admin()) {
    $_SESSION['warning'] = "Admins cannot add items to the cart.";
    redirect_back('../views/shop.php');
}

$result = (new CartController())->addProduct(
    get_cart_key(),
    get_user_id(),
    (int) ($_POST['product_id'] ?? 0),
    (int) ($_POST['model_id'] ?? 0),
    $_POST['case_type'] ?? '',
    (int) ($_POST['qty'] ?? 1)
);

if ($result['success']) {
    $_SESSION['success'] = $result['note'] ?? "Added to your cart.";
} else {
    $_SESSION['error'] = $result['error'];
}
redirect_back('../views/shop.php');
