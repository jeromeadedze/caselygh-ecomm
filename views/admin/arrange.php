<?php
/*
 * What this file does: Admin: drag or move cases to set the shop order.
 *
 * AI Contribution: 80%
 * Independent Contribution: 20%
 *
 * AI-assisted sections:
 * - Writing the page from my instructions.
 *
 * Independently developed:
 * - Deciding what it should do and how it should behave.
 * - Reviewing, testing in the browser and on my phone, and getting problems fixed.
 */
define('ROOT_DIR', '../..');
require_once __DIR__ . '/../../core/core.php';
require_admin();

$page_title = 'Arrange shop order';
$admin_page = 'products';
require_once __DIR__ . '/../layout/header.php';
require_once __DIR__ . '/../../controllers/ProductController.php';

$cases = (new ProductController())->getShopOrder();
$unarranged = count(array_filter($cases, fn($c) => $c['sort_order'] === null));
?>

<div class="container page">
    <h1 class="display-md">Products</h1>
    <?php include __DIR__ . '/admin_nav.php'; ?>

    <section class="arrange">
        <p><a href="products.php#all-cases" class="text-link small">&larr; All cases</a></p>
        <h2 class="section-title-sm">Arrange shop order</h2>
        <p class="muted small arrange-note">This is the order customers see in the shop under <strong>Featured</strong>. Drag a case by its handle, use the arrows, or type a position number, then save. Hidden cases are not listed.<?php if ($unarranged === count($cases)): ?> Nothing is arranged yet, so the shop shows the newest cases first.<?php elseif ($unarranged): ?> <?php echo $unarranged === 1 ? '1 new case shows' : $unarranged . ' new cases show'; ?> at the top until you save.<?php endif; ?> New cases always start at the top.</p>

        <?php if (!$cases): ?>
            <p class="muted">No cases are shown in the shop yet.</p>
        <?php else: ?>
            <form action="<?php echo $ROOT_DIR; ?>/actions/save_shop_order_action.php" method="POST" data-pending="Saving…">
                <?php echo csrf_field(); ?>
                <ol class="arrange-list" data-sortable>
                    <?php foreach ($cases as $i => $c): ?>
                        <li class="arrange-item">
                            <span class="arrange-handle" aria-hidden="true" title="Drag to move">
                                <svg width="16" height="16" viewBox="0 0 16 16" fill="currentColor"><circle cx="5.5" cy="3.5" r="1.25"/><circle cx="10.5" cy="3.5" r="1.25"/><circle cx="5.5" cy="8" r="1.25"/><circle cx="10.5" cy="8" r="1.25"/><circle cx="5.5" cy="12.5" r="1.25"/><circle cx="10.5" cy="12.5" r="1.25"/></svg>
                            </span>
                            <label class="arrange-pos">
                                <span class="visually-hidden">Position of <?php echo e($c['product_title']); ?></span>
                                <input type="number" name="position[<?php echo (int) $c['product_id']; ?>]" value="<?php echo $i + 1; ?>" min="1" max="<?php echo count($cases); ?>" class="input" inputmode="numeric">
                            </label>
                            <?php if ($c['product_image']): ?><img class="admin-thumb" src="<?php echo $ROOT_DIR; ?>/images/products/<?php echo e($c['product_image']); ?>" alt=""><?php else: ?><span class="admin-thumb" aria-hidden="true"></span><?php endif; ?>
                            <span class="arrange-name"><strong><?php echo e($c['product_title']); ?></strong><span class="muted small"><?php echo e($c['collection_name']); ?><?php if ($c['sort_order'] === null): ?> · not arranged yet<?php endif; ?></span></span>
                            <span class="arrange-moves">
                                <button type="button" class="btn btn-outline btn-xs" data-move="up">&uarr;<span class="visually-hidden"> Move <?php echo e($c['product_title']); ?> up</span></button>
                                <button type="button" class="btn btn-outline btn-xs" data-move="down">&darr;<span class="visually-hidden"> Move <?php echo e($c['product_title']); ?> down</span></button>
                            </span>
                        </li>
                    <?php endforeach; ?>
                </ol>
                <div class="arrange-save">
                    <button type="submit" class="btn btn-dark">Save shop order</button>
                    <a href="<?php echo $ROOT_DIR; ?>/views/shop.php" class="text-link small">View the shop</a>
                </div>
                <p class="visually-hidden" role="status" data-sortable-status></p>
            </form>
        <?php endif; ?>
    </section>
</div>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
