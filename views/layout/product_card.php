<?php
/*
 * What this file does: One product tile in a grid.
 *
 * AI Contribution: 80%
 * Independent Contribution: 20%
 *
 * AI-assisted sections:
 * - Writing the snippet from my instructions.
 *
 * Independently developed:
 * - Deciding what it should do and how it should behave.
 * - Reviewing, testing in the browser and on my phone, and getting problems fixed.
 */
require_once __DIR__ . '/../../controllers/ProductController.php';
// One product tile. Expects $product (a row from ProductController) and $ROOT_DIR.
?>
<a href="<?php echo $ROOT_DIR; ?>/views/single_product.php?slug=<?php echo urlencode($product['product_slug']); ?>" class="product-card" data-case-id="<?php echo (int) $product['product_id']; ?>">
    <div class="product-card-media">
        <?php if (!empty($product['product_image'])): ?>
            <img src="<?php echo $ROOT_DIR; ?>/images/products/<?php echo e($product['product_image']); ?>" alt="<?php echo e($product['product_title']); ?> phone case" loading="lazy" width="768" height="960">
        <?php else: ?>
            <span class="image-placeholder">No photo yet</span>
        <?php endif; ?>
    </div>
    <div class="product-card-body">
        <div class="product-card-text">
            <p class="product-card-title case-name"><?php echo e($product['product_title']); ?></p>
            <?php if (!in_array($product['collection_slug'] ?? '', ProductController::HIDDEN_COLLECTIONS, true)): ?>
                <p class="product-card-meta"><?php echo e($product['collection_name']); ?></p>
            <?php endif; ?>
        </div>
        <p class="product-card-price"><?php echo ghs(price_for($product['product_price'], ($product['collection_slug'] ?? '') === 'tough' ? 'Tough' : 'Standard')); ?></p>
    </div>
</a>
