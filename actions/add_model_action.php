<?php
/*
 * What this file does: Admin form handler: adds a new phone model.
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

if ((new ProductController())->addModel((int) ($_POST['brand_id'] ?? 0), $_POST['model_name'] ?? '')) {
    $_SESSION['success'] = "Phone model added. Tick it on each case that fits it.";
} else {
    $_SESSION['error'] = "Enter a model name.";
}
redirect_back('../views/admin/products.php');
