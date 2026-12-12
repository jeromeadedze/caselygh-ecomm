<?php
/*
 * What this file does: Checkout: previews a discount code's saving and returns JSON.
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
// Checkout: checks a discount code against the shopper's cart and returns JSON.
// The code is checked again when the order is placed, so this only previews the saving.

require_once __DIR__ . "/../core/core.php";
require_once __DIR__ . "/../controllers/CartController.php";
require_once __DIR__ . "/../controllers/DiscountController.php";

header('Content-Type: application/json');
if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Log in to use a discount code.']);
    exit;
}

$items = (new CartController())->getCartItems(get_cart_key());
$subtotal = array_sum(array_column($items, 'line_total'));
$result = (new DiscountController())->apply($_GET['code'] ?? '', $subtotal);
echo json_encode($result + ['subtotal' => $subtotal]);
