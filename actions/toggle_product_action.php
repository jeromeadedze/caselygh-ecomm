<?php
/*
 * What this file does: Admin: shows or hides a product in the shop.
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

$active = !empty($_POST['active']);
(new ProductController())->setActive((int) ($_POST['product_id'] ?? 0), $active);
$_SESSION['success'] = $active ? "Case is now shown in the shop." : "Case hidden from the shop.";
redirect('../views/admin/products.php#case-' . (int) ($_POST['product_id'] ?? 0));
