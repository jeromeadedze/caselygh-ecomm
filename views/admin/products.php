<?php
/*
 * What this file does: Admin: add and edit products, phones, stock and latest designs.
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

$page_title = 'Products';
$admin_page = 'products';
require_once __DIR__ . '/../layout/header.php';
require_once __DIR__ . '/../../controllers/ProductController.php';

$productCtrl = new ProductController();
$collections = $productCtrl->getCollections();
$modelsByBrand = $productCtrl->getModelsByBrand();
$brands = $productCtrl->getBrands();

// ?edit=ID opens a product for editing; otherwise the form adds a new one.
$editing = isset($_GET['edit']) ? $productCtrl->getProductById((int) $_GET['edit']) : null;
$variants = $editing ? $productCtrl->getVariantsForProduct($editing['product_id']) : [];
$chosenModels = array_unique(array_map('intval', array_column($variants, 'model_id')));
$products = $productCtrl->getAllProductsAdmin();
$latestCount = $productCtrl->countFeatured();
$latestMax = ProductController::LATEST_DESIGNS;
?>

<div class="container page">
    <h1 class="display-md">Products</h1>
    <?php include __DIR__ . '/admin_nav.php'; ?>

    <div class="cart-layout" style="grid-template-columns: minmax(0, 1fr)">
        <section class="form-card" id="case-form">
            <h2 class="section-title-sm"><?php echo $editing ? 'Edit ' . e($editing['product_title']) : 'Add a case'; ?></h2>
            <form action="<?php echo $ROOT_DIR; ?>/actions/save_product_action.php" method="POST" enctype="multipart/form-data" data-pending="Saving…">
                <?php echo csrf_field(); ?>
                <?php if ($editing): ?>
                    <input type="hidden" name="product_id" value="<?php echo (int) $editing['product_id']; ?>">
                <?php endif; ?>
                <div class="two-col">
                    <label class="field"><span>Name</span>
                        <input type="text" name="title" class="input" required maxlength="150" value="<?php echo e($editing['product_title'] ?? ''); ?>"></label>
                    <label class="field"><span>Collection</span>
                        <select name="collection_id" class="input" required>
                            <?php foreach ($collections as $c): ?>
                                <option value="<?php echo (int) $c['collection_id']; ?>" <?php echo ($editing['collection_id'] ?? 0) == $c['collection_id'] ? 'selected' : ''; ?>><?php echo e($c['collection_name']); ?></option>
                            <?php endforeach; ?>
                        </select></label>
                    <label class="field"><span>Standard price (GHS) — Tough adds <?php echo ghs(TOUGH_EXTRA); ?></span>
                        <input type="number" name="price" class="input" required min="1" step="0.01" value="<?php echo e($editing['product_price'] ?? ''); ?>"></label>
                    <label class="field"><span>Starting stock for newly ticked phones</span>
                        <input type="number" name="stock" class="input" min="0" value="10"></label>
                </div>
                <label class="field"><span>Description</span>
                    <textarea name="desc" class="input" rows="3"><?php echo e($editing['product_desc'] ?? ''); ?></textarea></label>
                <label class="field"><span>Search keywords</span>
                    <input type="text" name="keywords" class="input" maxlength="255" value="<?php echo e($editing['product_keywords'] ?? ''); ?>" placeholder="e.g. pink floral name"></label>
                <label class="field"><span>Photo <?php echo $editing ? '(leave empty to keep the current one)' : ''; ?></span>
                    <input type="file" name="image" class="input" accept="image/jpeg,image/png,image/webp" <?php echo $editing ? '' : 'required'; ?>></label>

                <fieldset class="form-block">
                    <legend>Made for these phones</legend>
                    <?php foreach ($modelsByBrand as $brand => $models): ?>
                        <p class="small strong" style="margin:.5rem 0 .25rem"><?php echo e($brand); ?></p>
                        <div class="check-grid">
                            <?php foreach ($models as $m): ?>
                                <label><input type="checkbox" name="model_ids[]" value="<?php echo (int) $m['model_id']; ?>" <?php echo in_array((int) $m['model_id'], $chosenModels, true) ? 'checked' : ''; ?>> <?php echo e($m['model_name']); ?></label>
                            <?php endforeach; ?>
                        </div>
                    <?php endforeach; ?>
                </fieldset>

                <div class="button-row" style="margin-top:0">
                    <button type="submit" class="btn btn-primary"><?php echo $editing ? 'Save changes' : 'Add case'; ?></button>
                    <?php if ($editing): ?><a href="products.php#case-<?php echo (int) $editing['product_id']; ?>" class="btn btn-outline">Cancel</a><?php endif; ?>
                </div>
            </form>
        </section>

        <section class="form-card">
            <h2 class="section-title-sm">Phone models</h2>
            <p class="muted small" style="margin-bottom: .75rem;">New phone launched? Add it here, then tick it on each case that fits.</p>
            <form action="<?php echo $ROOT_DIR; ?>/actions/add_model_action.php" method="POST" data-keep-place class="inline-form">
                <?php echo csrf_field(); ?>
                <label class="visually-hidden" for="new-model-brand">Brand</label>
                <select name="brand_id" id="new-model-brand" class="input">
                    <?php foreach ($brands as $b): ?>
                        <option value="<?php echo (int) $b['brand_id']; ?>"><?php echo e($b['brand_name']); ?></option>
                    <?php endforeach; ?>
                </select>
                <label class="visually-hidden" for="new-model-name">Model name</label>
                <input type="text" name="model_name" id="new-model-name" class="input" placeholder="e.g. iPhone 18 Pro" required maxlength="60">
                <button type="submit" class="btn btn-outline btn-sm">Add phone model</button>
            </form>
        </section>

        <?php if ($editing && $variants):
            // One row per phone, with its Standard and Tough stock side by side.
            $lowAt = ProductController::LOW_STOCK;
            $byPhone = [];
            foreach ($variants as $v) {
                $byPhone[$v['model_id']]['name'] = $v['model_name'];
                $byPhone[$v['model_id']][$v['case_type']] = $v;
            }
            $soldOut = count(array_filter($variants, fn($v) => (int) $v['stock'] === 0));
            $low = count(array_filter($variants, fn($v) => $v['stock'] > 0 && $v['stock'] <= $lowAt));
            $stockInput = function ($v) use ($lowAt) {
                if (!$v) return '<span class="muted small">Not made</span>';
                $n = (int) $v['stock'];
                $flag = $n === 0 ? '<span class="status status-cancelled">Sold out</span>' : ($n <= $lowAt ? '<span class="status status-pending">Low</span>' : '');
                return '<div class="stock-cell"><label class="visually-hidden" for="stock-' . (int) $v['variant_id'] . '">' . e($v['model_name'] . ' ' . $v['case_type']) . ' stock</label>'
                    . '<input type="number" min="0" max="10000" inputmode="numeric" id="stock-' . (int) $v['variant_id'] . '" name="stock[' . (int) $v['variant_id'] . ']" value="' . $n . '" class="input stock-input">' . $flag . '</div>';
            };
        ?>
            <section class="form-card" id="stock">
                <h2 class="section-title-sm">Stock per phone</h2>
                <p class="muted small stock-summary">
                    <?php echo count($byPhone); ?> phones<?php if ($soldOut): ?> · <strong class="text-danger"><?php echo $soldOut; ?> sold out</strong><?php endif; ?><?php if ($low): ?> · <strong><?php echo $low; ?> low (<?php echo $lowAt; ?> or fewer)</strong><?php endif; ?><?php if (!$soldOut && !$low): ?> · everything is in stock<?php endif; ?>.
                    Stock goes down by itself when an order is paid.
                </p>

                <div class="stock-bulk">
                    <form action="<?php echo $ROOT_DIR; ?>/actions/update_stock_action.php" method="POST" class="inline-form">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="product_id" value="<?php echo (int) $editing['product_id']; ?>">
                        <input type="hidden" name="bulk" value="top_up">
                        <label for="top-up-amount">Top up every phone to</label>
                        <input type="number" id="top-up-amount" name="amount" class="input stock-input" min="1" max="10000" value="20" required>
                        <button type="submit" class="btn btn-dark btn-sm">Top up</button>
                    </form>
                    <p class="field-note">Only raises phones below that number. Nothing goes down.</p>
                    <form action="<?php echo $ROOT_DIR; ?>/actions/update_stock_action.php" method="POST" class="inline-form">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="product_id" value="<?php echo (int) $editing['product_id']; ?>">
                        <input type="hidden" name="bulk" value="add">
                        <label for="add-amount">New delivery: add</label>
                        <input type="number" id="add-amount" name="amount" class="input stock-input" min="1" max="10000" value="10" required>
                        <span>to every phone</span>
                        <button type="submit" class="btn btn-outline btn-sm">Add</button>
                    </form>
                </div>

                <form action="<?php echo $ROOT_DIR; ?>/actions/update_stock_action.php" method="POST" data-pending="Saving…">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="product_id" value="<?php echo (int) $editing['product_id']; ?>">
                    <?php if ($soldOut || $low): ?>
                        <label class="check-row stock-filter"><input type="checkbox" data-stock-filter checked> Only show phones that need stock</label>
                    <?php endif; ?>
                    <div class="table-wrap" tabindex="0" role="region" aria-label="Stock per phone table">
                        <table class="table stock-table">
                            <thead><tr><th scope="col">Phone</th><th scope="col">Standard · <?php echo ghs($editing['product_price']); ?></th><th scope="col">Tough · <?php echo ghs($editing['product_price'] + TOUGH_EXTRA); ?></th></tr></thead>
                            <tbody>
                            <?php foreach ($byPhone as $phone):
                                $needs = false;
                                foreach (['Standard', 'Tough'] as $t) {
                                    if (isset($phone[$t]) && (int) $phone[$t]['stock'] <= $lowAt) $needs = true;
                                }
                            ?>
                                <tr<?php echo $needs ? ' data-needs-stock' : ''; ?>>
                                    <td><?php echo e($phone['name']); ?></td>
                                    <td><?php echo $stockInput($phone['Standard'] ?? null); ?></td>
                                    <td><?php echo $stockInput($phone['Tough'] ?? null); ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <button type="submit" class="btn btn-dark stock-save">Save stock</button>
                </form>
            </section>
        <?php endif; ?>

        <section id="all-cases">
            <div class="section-head">
                <h2 class="section-title-sm">All cases</h2>
                <a href="arrange.php" class="text-link small">Arrange shop order &rarr;</a>
            </div>
            <p class="muted small latest-note"><strong>Latest designs on the home page: <?php echo $latestCount; ?> of <?php echo $latestMax; ?> chosen.</strong> The newest cases fill any empty places.</p>
            <?php
            $needRestock = array_filter($products, fn($p) => $p['sold_out'] > 0 || $p['low_stock'] > 0);
            $onlyRestock = ($_GET['stock'] ?? '') === 'restock';
            $listed = $onlyRestock ? $needRestock : $products;
            ?>
            <nav class="chip-row" aria-label="Filter cases">
                <a href="products.php#all-cases" class="chip <?php echo $onlyRestock ? '' : 'is-on'; ?>" <?php echo $onlyRestock ? '' : 'aria-current="page"'; ?>>All cases (<?php echo count($products); ?>)</a>
                <a href="products.php?stock=restock#all-cases" class="chip <?php echo $onlyRestock ? 'is-on' : ''; ?>" <?php echo $onlyRestock ? 'aria-current="page"' : ''; ?>>Needs restock (<?php echo count($needRestock); ?>)</a>
            </nav>
            <?php if ($needRestock): ?>
                <form action="<?php echo $ROOT_DIR; ?>/actions/update_stock_action.php" method="POST" class="restock-all" data-inline="#all-cases" data-pending="Restocking…"
                      data-confirm-title="Restock all <?php echo count($needRestock); ?> cases?"
                      data-confirm-body="Every phone with <?php echo ProductController::LOW_STOCK; ?> or fewer left, in every case, goes up to the number you chose. Phones with more stock don't change."
                      data-confirm-yes="Restock all" data-confirm-no="Not now">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="bulk" value="restock_all">
                    <input type="hidden" name="back" value="list">
                    <p><strong><?php echo count($needRestock); ?> <?php echo count($needRestock) === 1 ? 'case has' : 'cases have'; ?> phones that are sold out or low.</strong> Restock them all at once:</p>
                    <span class="restock-pop-row">
                        <label for="restock-all-amount">up to</label>
                        <input type="number" id="restock-all-amount" name="amount" class="input stock-input" min="<?php echo ProductController::LOW_STOCK + 1; ?>" max="10000" value="20" required>
                        <button type="submit" class="btn btn-dark btn-sm">Restock all</button>
                    </span>
                </form>
            <?php endif; ?>
            <?php if ($onlyRestock && !$listed): ?><p class="muted">Nothing needs restocking. Every phone has more than <?php echo ProductController::LOW_STOCK; ?> of every case.</p><?php endif; ?>
            <div class="table-wrap" tabindex="0" role="region" aria-label="All cases table">
                <table class="table">
                    <thead><tr><th scope="col"><span class="visually-hidden">Photo</span></th><th scope="col">Case</th><th scope="col">Price</th><th scope="col">Phones</th><th scope="col">Stock</th><th scope="col">Shown</th><th scope="col"><span class="visually-hidden">Actions</span></th></tr></thead>
                    <tbody>
                    <?php foreach ($listed as $p): ?>
                        <tr id="case-<?php echo (int) $p['product_id']; ?>">
                            <td><?php if ($p['product_image']): ?><img class="admin-thumb" src="<?php echo $ROOT_DIR; ?>/images/products/<?php echo e($p['product_image']); ?>" alt=""><?php endif; ?></td>
                            <td><strong><?php echo e($p['product_title']); ?></strong><br><span class="muted small"><?php echo e($p['collection_name']); ?></span><?php if ($p['featured_at'] && $p['is_active']): ?><br><span class="status status-approved">Latest design</span><?php endif; ?></td>
                            <td><?php echo ghs($p['product_price']); ?></td>
                            <td><?php echo (int) $p['model_count']; ?></td>
                            <td><div class="stock-health">
                                <?php if ($p['sold_out'] || $p['low_stock']): ?>
                                    <?php if ($p['sold_out']): ?><span class="status status-cancelled"><?php echo (int) $p['sold_out']; ?> sold out</span><?php endif; ?>
                                    <?php if ($p['low_stock']): ?><span class="status status-pending"><?php echo (int) $p['low_stock']; ?> low</span><?php endif; ?>
                                    <details class="order-more restock-menu">
                                        <summary class="order-more-btn restock-btn">Restock<span class="visually-hidden"> <?php echo e($p['product_title']); ?></span></summary>
                                        <div class="order-more-list restock-pop">
                                            <p class="restock-pop-title">Needs stock</p>
                                            <ul class="restock-pop-list">
                                                <?php foreach (array_filter(explode('|', (string) $p['restock_list'])) as $line): ?>
                                                    <li><?php echo e($line); ?></li>
                                                <?php endforeach; ?>
                                            </ul>
                                            <form action="<?php echo $ROOT_DIR; ?>/actions/update_stock_action.php" method="POST" data-inline="#all-cases" data-pending="Restocking…" class="restock-pop-form">
                                                <?php echo csrf_field(); ?>
                                                <input type="hidden" name="product_id" value="<?php echo (int) $p['product_id']; ?>">
                                                <input type="hidden" name="product_title" value="<?php echo e($p['product_title']); ?>">
                                                <input type="hidden" name="bulk" value="top_up">
                                                <input type="hidden" name="back" value="list">
                                                <label for="restock-<?php echo (int) $p['product_id']; ?>">Bring each phone up to</label>
                                                <span class="restock-pop-row">
                                                    <input type="number" id="restock-<?php echo (int) $p['product_id']; ?>" name="amount" class="input stock-input" min="1" max="10000" value="20" required>
                                                    <button type="submit" class="btn btn-dark btn-sm">Restock</button>
                                                </span>
                                            </form>
                                            <a href="products.php?edit=<?php echo (int) $p['product_id']; ?>#stock" class="text-link small">Set exact numbers per phone</a>
                                        </div>
                                    </details>
                                <?php else: ?>
                                    <span class="muted small"><?php echo number_format((int) $p['total_stock']); ?> in stock</span>
                                <?php endif; ?>
                            </div></td>
                            <td><span class="status <?php echo $p['is_active'] ? 'status-approved' : 'status-hidden'; ?>"><?php echo $p['is_active'] ? 'Shown' : 'Hidden'; ?></span></td>
                            <td>
                                <div class="row-actions">
                                    <?php if ($p['is_active']): ?>
                                        <form action="<?php echo $ROOT_DIR; ?>/actions/toggle_latest_action.php" method="POST" data-inline="#all-cases">
                                            <?php echo csrf_field(); ?>
                                            <input type="hidden" name="product_id" value="<?php echo (int) $p['product_id']; ?>">
                                            <input type="hidden" name="featured" value="<?php echo $p['featured_at'] ? 0 : 1; ?>">
                                            <button type="submit" class="btn btn-outline btn-xs"><?php echo $p['featured_at'] ? 'Remove from latest' : 'Add to latest'; ?><span class="visually-hidden"> <?php echo e($p['product_title']); ?></span></button>
                                        </form>
                                    <?php endif; ?>
                                    <a href="products.php?edit=<?php echo (int) $p['product_id']; ?>#case-form" class="btn btn-outline btn-xs">Edit<span class="visually-hidden"> <?php echo e($p['product_title']); ?></span></a>
                                    <form action="<?php echo $ROOT_DIR; ?>/actions/toggle_product_action.php" method="POST" data-inline="#all-cases">
                                        <?php echo csrf_field(); ?>
                                        <input type="hidden" name="product_id" value="<?php echo (int) $p['product_id']; ?>">
                                        <input type="hidden" name="active" value="<?php echo $p['is_active'] ? 0 : 1; ?>">
                                        <button type="submit" class="btn btn-outline btn-xs"><?php echo $p['is_active'] ? 'Hide' : 'Show'; ?><span class="visually-hidden"> <?php echo e($p['product_title']); ?> in the shop</span></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</div>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
