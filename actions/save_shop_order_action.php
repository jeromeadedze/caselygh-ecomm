<?php
/*
 * What this file does: Admin: saves the order cases appear in the shop.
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
    redirect('../views/admin/arrange.php');
}
verify_csrf();

// Each case posts its position number; sort by it. On a tie, a case whose number was typed in
// wins over the case already there, then the on-screen order decides.
$positions = (array) ($_POST['position'] ?? []);
$ids = array_keys($positions);
$rank = array_flip($ids);
$key = fn($id) => [(float) $positions[$id], (int) ((float) $positions[$id] === (float) ($rank[$id] + 1)), $rank[$id]];
usort($ids, fn($a, $b) => $key($a) <=> $key($b));

$result = (new ProductController())->saveShopOrder($ids);
if ($result['success']) {
    $_SESSION['success'] = 'Shop order saved.';
} else {
    $_SESSION['error'] = $result['error'];
}
redirect('../views/admin/arrange.php');
