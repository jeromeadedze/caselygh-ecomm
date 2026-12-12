<?php
/*
 * What this file does: Shop page: cases filtered by phone, collection and price, with pagination.
 *
 * AI Contribution: 50%
 * Independent Contribution: 50%
 *
 * AI-assisted sections:
 * - The remembered phone, collab filter, pagination and the owner's shop order.
 *
 * Independently developed:
 * - My lab work: the product grid and filters.
 * - Reviewing and testing every later change.
 */
$page_title = 'Shop phone cases';
$page_description = 'Shop Casely cases by phone brand, model and collection.';
$active_nav = 'shop';
require_once __DIR__ . '/layout/header.php';
require_once __DIR__ . '/../controllers/ProductController.php';

$productCtrl = new ProductController();
$collections = $productCtrl->getShopCollections();
$modelsByBrand = $productCtrl->getModelsByBrand();

// The phone comes from the URL, or else from the phone they chose before.
// ?model=all shows every phone and forgets the saved one.
$modelParam = $_GET['model'] ?? null;
if ($modelParam === 'all') {
    remember_phone(0);
    $modelId = 0;
} elseif ((int) $modelParam > 0) {
    $modelId = (int) $modelParam;
} else {
    $modelId = remembered_phone_id();
}
$chosenModel = $modelId ? $productCtrl->getModelById($modelId) : null;
if ($chosenModel) {
    remember_phone($modelId);
} elseif ($modelId) {
    remember_phone(0);  // a phone we no longer list
    $modelId = 0;
}

// Read the other filters from the URL (?collection=&q=&sort=)
$filters = [
    'collection' => trim($_GET['collection'] ?? ''),
    'model_id' => $modelId,
    'q' => trim($_GET['q'] ?? ''),
    'sort' => in_array($_GET['sort'] ?? '', ['newest', 'low', 'high'], true) ? $_GET['sort'] : 'featured',
];
$perPage = 24;
$totalProducts = $productCtrl->countProducts($filters);
$pages = max(1, (int) ceil($totalProducts / $perPage));
$page = min($pages, max(1, (int) ($_GET['page'] ?? 1)));
$products = $productCtrl->getProducts($filters + ['limit' => $perPage, 'offset' => ($page - 1) * $perPage]);

// Build a shop URL that keeps the other filters but changes one.
function shop_url($ROOT_DIR, array $filters, array $change)
{
    $params = array_merge([
        'collection' => $filters['collection'],
        'model' => $filters['model_id'] ?: '',
        'q' => $filters['q'],
        'sort' => $filters['sort'] === 'featured' ? '' : $filters['sort'],
    ], $change);
    $params = array_filter($params, fn($v) => $v !== '' && $v !== null);
    return $ROOT_DIR . '/views/shop.php' . ($params ? '?' . http_build_query($params) : '');
}
?>

<div class="container page">
    <h1 class="display-lg">Shop <span class="script">all cases</span></h1>
    <?php if ($chosenModel): ?>
        <div class="phone-fit" role="status">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
            <p><?php if ($totalProducts === 1): ?>This case fits<?php elseif ($totalProducts > 1): ?>All <?php echo $totalProducts; ?> cases here fit<?php else: ?>No cases match these filters for<?php endif; ?> your <strong><?php echo e($chosenModel['model_name']); ?></strong>.
            <a href="#shop-model" class="text-link">Change phone</a> · <a href="<?php echo e(shop_url($ROOT_DIR, $filters, ['model' => 'all', 'page' => ''])); ?>" class="text-link">Show all phones</a></p>
        </div>
    <?php else: ?>
        <form method="GET" class="phone-finder phone-finder-shop">
            <p class="phone-finder-title">What phone do you have?</p>
            <p class="phone-finder-note">We'll show every case made for it. Product photos show one phone, but each case comes in many sizes.</p>
            <?php if ($filters['collection']): ?><input type="hidden" name="collection" value="<?php echo e($filters['collection']); ?>"><?php endif; ?>
            <?php if ($filters['q']): ?><input type="hidden" name="q" value="<?php echo e($filters['q']); ?>"><?php endif; ?>
            <label class="field">
                <span>Phone model</span>
                <select name="model" class="input" required>
                    <option value="">Choose your phone</option>
                    <?php foreach ($modelsByBrand as $brand => $models): ?>
                        <optgroup label="<?php echo e($brand); ?>">
                            <?php foreach ($models as $m): ?>
                                <option value="<?php echo (int) $m['model_id']; ?>"><?php echo e($m['model_name']); ?></option>
                            <?php endforeach; ?>
                        </optgroup>
                    <?php endforeach; ?>
                </select>
            </label>
            <button type="submit" class="btn btn-dark">Show my cases</button>
        </form>
    <?php endif; ?>

    <nav class="chip-row" aria-label="Collections">
        <a href="<?php echo e(shop_url($ROOT_DIR, $filters, ['collection' => ''])); ?>" class="chip <?php echo $filters['collection'] === '' ? 'is-on' : ''; ?>">All</a>
        <?php foreach ($collections as $c): ?>
            <a href="<?php echo e(shop_url($ROOT_DIR, $filters, ['collection' => $c['collection_slug']])); ?>" class="chip <?php echo $filters['collection'] === $c['collection_slug'] ? 'is-on' : ''; ?>"><?php echo e($c['collection_name']); ?></a>
        <?php endforeach; ?>
    </nav>

    <form method="GET" class="shop-toolbar" role="search">
        <?php if ($filters['collection']): ?>
            <input type="hidden" name="collection" value="<?php echo e($filters['collection']); ?>">
        <?php endif; ?>
        <label class="visually-hidden" for="shop-q">Search cases</label>
        <input type="search" id="shop-q" name="q" value="<?php echo e($filters['q']); ?>" placeholder="Search cases…" class="input input-pill grow">
        <label class="visually-hidden" for="shop-model">Phone model</label>
        <select name="model" id="shop-model" class="input input-pill" data-autosubmit>
            <option value="all">All phones</option>
            <?php foreach ($modelsByBrand as $brand => $models): ?>
                <optgroup label="<?php echo e($brand); ?>">
                    <?php foreach ($models as $m): ?>
                        <option value="<?php echo (int) $m['model_id']; ?>" <?php echo $filters['model_id'] === (int) $m['model_id'] ? 'selected' : ''; ?>><?php echo e($m['model_name']); ?></option>
                    <?php endforeach; ?>
                </optgroup>
            <?php endforeach; ?>
        </select>
        <label class="visually-hidden" for="shop-sort">Sort by</label>
        <select name="sort" id="shop-sort" class="input input-pill" data-autosubmit>
            <option value="" <?php echo $filters['sort'] === 'featured' ? 'selected' : ''; ?>>Featured</option>
            <option value="newest" <?php echo $filters['sort'] === 'newest' ? 'selected' : ''; ?>>Newest</option>
            <option value="low" <?php echo $filters['sort'] === 'low' ? 'selected' : ''; ?>>Price: low to high</option>
            <option value="high" <?php echo $filters['sort'] === 'high' ? 'selected' : ''; ?>>Price: high to low</option>
        </select>
        <button type="submit" class="btn btn-dark btn-sm">Search</button>
    </form>

    <?php if ($products): ?>
        <div class="product-grid cols-3" id="results">
            <?php foreach ($products as $product): ?>
                <?php include __DIR__ . '/layout/product_card.php'; ?>
            <?php endforeach; ?>
        </div>
        <?php
        $pageUrl = fn($n) => shop_url($ROOT_DIR, $filters, ['page' => $n > 1 ? $n : '']);
        $pageAnchor = 'results';
        include __DIR__ . '/layout/pagination.php';
        ?>
    <?php else: ?>
        <div class="empty-state">
            <p class="script script-lg">Nothing here yet</p>
            <?php if ($chosenModel): ?>
                <p class="muted">Try another collection or search, or design your own.</p>
            <?php else: ?>
                <p class="muted">No cases match those filters. Try another phone or collection, or design your own.</p>
            <?php endif; ?>
            <a href="<?php echo $ROOT_DIR; ?>/views/design.php" class="btn btn-primary">Design a custom case</a>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/layout/footer.php'; ?>
