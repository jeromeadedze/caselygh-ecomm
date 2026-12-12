<?php
/*
 * What this file does: Admin sub-navigation with counts of items waiting.
 *
 * AI Contribution: 80%
 * Independent Contribution: 20%
 *
 * AI-assisted sections:
 * - Writing the menu from my instructions.
 *
 * Independently developed:
 * - Deciding what it should do and how it should behave.
 * - Reviewing, testing in the browser and on my phone, and getting problems fixed.
 */
// Admin sub-navigation. Expects $admin_page and $ROOT_DIR.
require_once __DIR__ . '/../../controllers/CustomDesignController.php';
require_once __DIR__ . '/../../controllers/CommunityController.php';
require_once __DIR__ . '/../../controllers/ReviewController.php';
require_once __DIR__ . '/../../controllers/CollabController.php';

$designCount = new CustomDesignController();
$pendingDesigns = $designCount->countPendingPaid() + $designCount->countFollowUps();
$pendingPosts = (new CommunityController())->countPending();
$pendingReviews = (new ReviewController())->countPending();
$newCollabs = (new CollabController())->countNew();
$adminLinks = [
    'dashboard' => ['Dashboard', 'dashboard.php', 0],
    'orders' => ['Orders', 'orders.php', 0],
    'customers' => ['Customers', 'customers.php', 0],
    'delivery' => ['Delivery', 'delivery.php', 0],
    'designs' => ['Designs', 'designs.php', $pendingDesigns],
    'products' => ['Products', 'products.php', 0],
    'community' => ['Community', 'community.php', $pendingPosts],
    'reviews' => ['Reviews', 'reviews.php', $pendingReviews],
    'collabs' => ['Collabs', 'collabs.php', $newCollabs],
    'discounts' => ['Discounts', 'discounts.php', 0],
    'subscribers' => ['Email list', 'subscribers.php', 0],
];
?>
<nav class="admin-nav" aria-label="Admin">
    <?php foreach ($adminLinks as $key => [$label, $file, $count]): ?>
        <a href="<?php echo $ROOT_DIR; ?>/views/admin/<?php echo $file; ?>" class="<?php echo $admin_page === $key ? 'is-active' : ''; ?>" <?php echo $admin_page === $key ? 'aria-current="page"' : ''; ?>>
            <?php echo $label; ?><?php if ($count): ?><span class="badge"><?php echo number_format($count); ?><span class="visually-hidden"> waiting</span></span><?php endif; ?>
        </a>
    <?php endforeach; ?>
</nav>
