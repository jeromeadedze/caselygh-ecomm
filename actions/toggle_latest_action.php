<?php
/*
 * What this file does: Admin: marks a case as a home page 'latest design'.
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

$featured = !empty($_POST['featured']);
$result = (new ProductController())->setFeatured((int) ($_POST['product_id'] ?? 0), $featured);
if ($result['success']) {
    $_SESSION['success'] = $featured ? "Case added to Latest designs." : "Case removed from Latest designs.";
} else {
    $_SESSION['error'] = $result['error'];
}
redirect('../views/admin/products.php#case-' . (int) ($_POST['product_id'] ?? 0));
