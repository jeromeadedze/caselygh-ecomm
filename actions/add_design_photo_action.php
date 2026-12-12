<?php
/*
 * What this file does: Saves the extra original photos of a photo-collage design, one per request.
 *
 * AI Contribution: 80%
 * Independent Contribution: 20%
 *
 * AI-assisted sections:
 * - Writing the upload handler from my instructions.
 *
 * Independently developed:
 * - Deciding what it should do and how it should behave.
 * - Reviewing, testing in the browser and on my phone, and getting problems fixed.
 */
// Called by js/design.js right after a collage is added to the cart: saves the
// collage's other original photos (the first one is saved with the design).
// One photo per request keeps each upload well under the server's size limit.
require_once __DIR__ . "/../core/core.php";
require_once __DIR__ . "/../controllers/CustomDesignController.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['success' => false, 'error' => 'Method not allowed.'], 405);
}
verify_csrf(true);

$result = (new CustomDesignController())->addSourcePhoto(
    (int) ($_POST['design_id'] ?? 0),
    $_FILES['source_photo'] ?? null,
    get_cart_key(),
    get_user_id()
);
json_response($result, $result['success'] ? 200 : 422);
