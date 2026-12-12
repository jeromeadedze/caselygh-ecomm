<?php
/*
 * What this file does: Admin: customers with search, totals, sign-ups and top cities.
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

$page_title = 'Customers';
$admin_page = 'customers';
require_once __DIR__ . '/../layout/header.php';
require_once __DIR__ . '/../../controllers/CustomerController.php';

$customerCtrl = new CustomerController();
$summary = $customerCtrl->getCustomerSummary();
$signups = $customerCtrl->getSignupsByMonth(6);
$cities = $customerCtrl->getTopCities(5);

$total = (int) $summary['total'];
$buyers = (int) $summary['buyers'];
$repeaters = (int) $summary['repeaters'];
$percent = fn($part, $whole) => $whole ? round($part / $whole * 100) . '%' : '0%';

// The list: search by name, email, phone or city; sort by total spent or newest.
$search = trim($_GET['q'] ?? '');
$sort = ($_GET['sort'] ?? '') === 'newest' ? 'newest' : 'spent';
$perPage = 25;
$pages = max(1, (int) ceil($customerCtrl->countCustomersMatching($search) / $perPage));
$page = min($pages, max(1, (int) ($_GET['page'] ?? 1)));
$list = $customerCtrl->getCustomersWithStats($search, $sort, $perPage, ($page - 1) * $perPage);
$listUrl = fn(array $change) => 'customers.php?' . http_build_query(array_filter(array_merge(['q' => $search, 'sort' => $sort === 'newest' ? 'newest' : ''], $change)));
$maxSignups = max(1, max(array_column($signups, 'n')));
?>

<div class="container page">
    <h1 class="display-md">Customers</h1>
    <?php include __DIR__ . '/admin_nav.php'; ?>

    <div class="stat-grid">
        <div class="stat"><p class="stat-label">Customers</p><p class="stat-value"><?php echo number_format($total); ?></p></div>
        <div class="stat"><p class="stat-label">New in the last 30 days</p><p class="stat-value"><?php echo number_format((int) $summary['new_30']); ?></p></div>
        <div class="stat"><p class="stat-label">Have bought</p><p class="stat-value"><?php echo number_format($buyers); ?></p><p class="muted small"><?php echo $percent($buyers, $total); ?> of customers</p></div>
        <div class="stat"><p class="stat-label">Came back to buy again</p><p class="stat-value"><?php echo number_format($repeaters); ?></p><p class="muted small"><?php echo $percent($repeaters, $buyers); ?> of buyers</p></div>
        <div class="stat"><p class="stat-label">Average spend per buyer</p><p class="stat-value"><?php echo ghs($buyers ? $summary['spent'] / $buyers : 0); ?></p></div>
    </div>

    <div class="section split-2">
        <section>
            <h2 class="section-title">New sign-ups</h2>
            <p class="muted small chart-note">Accounts created each month, last 6 months.</p>
            <ol class="bar-chart" aria-label="Sign-ups per month">
                <?php foreach ($signups as $m): ?>
                    <li>
                        <span class="bar-chart-value"><?php echo $m['n']; ?></span>
                        <span class="bar-chart-bar" style="--h: <?php echo round($m['n'] / $maxSignups * 100); ?>%" aria-hidden="true"></span>
                        <span class="bar-chart-label"><?php echo $m['label']; ?><span class="visually-hidden"> <?php echo $m['year']; ?>: <?php echo $m['n']; ?> sign-up<?php echo $m['n'] === 1 ? '' : 's'; ?></span></span>
                    </li>
                <?php endforeach; ?>
            </ol>
        </section>

        <section>
            <h2 class="section-title">Where they live</h2>
            <?php if (!$cities): ?>
                <p class="muted">Cities appear once customers sign up.</p>
            <?php else: ?>
                <ul class="city-list">
                    <?php foreach ($cities as $c): ?>
                        <li>
                            <span class="city-name"><?php echo e($c['city']); ?></span>
                            <span class="city-bar" style="--w: <?php echo round($c['n'] / $total * 100); ?>%" aria-hidden="true"></span>
                            <span class="city-count"><?php echo (int) $c['n']; ?> <span class="muted small">(<?php echo $percent((int) $c['n'], $total); ?>)</span></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    </div>

    <section class="section" id="customer-list">
        <div class="section-head">
            <h2 class="section-title">All customers</h2>
        </div>
        <form method="GET" action="customers.php#customer-list" class="shop-toolbar" role="search">
            <label class="visually-hidden" for="customer-q">Search customers</label>
            <input type="search" id="customer-q" name="q" value="<?php echo e($search); ?>" placeholder="Name, email, phone or city" class="input grow">
            <?php if ($sort === 'newest'): ?><input type="hidden" name="sort" value="newest"><?php endif; ?>
            <button type="submit" class="btn btn-dark btn-sm">Search</button>
        </form>
        <nav class="chip-row" aria-label="Sort customers">
            <a href="<?php echo e($listUrl(['sort' => '', 'page' => '']) . '#customer-list'); ?>" class="chip <?php echo $sort === 'spent' ? 'is-on' : ''; ?>" <?php echo $sort === 'spent' ? 'aria-current="page"' : ''; ?>>Top spenders</a>
            <a href="<?php echo e($listUrl(['sort' => 'newest', 'page' => '']) . '#customer-list'); ?>" class="chip <?php echo $sort === 'newest' ? 'is-on' : ''; ?>" <?php echo $sort === 'newest' ? 'aria-current="page"' : ''; ?>>Newest</a>
        </nav>

        <?php if (!$list): ?>
            <p class="muted"><?php echo $search !== '' ? 'No customers match “' . e($search) . '”.' : 'No customers yet. They appear here when they create an account or check out as a guest.'; ?></p>
        <?php else: ?>
            <div class="table-wrap" tabindex="0" role="region" aria-label="Customers table">
                <table class="table">
                    <thead><tr><th scope="col">Customer</th><th scope="col">Phone · city</th><th scope="col">Joined</th><th scope="col">Paid orders</th><th scope="col">Spent</th><th scope="col">Last order</th></tr></thead>
                    <tbody>
                    <?php foreach ($list as $c): ?>
                        <tr>
                            <td><strong><?php echo e($c['customer_name']); ?></strong><?php if ((int) $c['user_role'] === 3): ?> <span class="status">Guest</span><?php endif; ?><br><span class="muted small"><?php echo e($c['customer_email']); ?></span></td>
                            <td><?php echo e($c['customer_contact']); ?><br><span class="muted small"><?php echo e($c['customer_city']); ?></span></td>
                            <td class="nowrap"><?php echo date('j M Y', strtotime($c['created_at'])); ?></td>
                            <td><?php echo (int) $c['orders']; ?><?php if ($c['orders'] > 1): ?> <span class="status status-approved">Repeat</span><?php endif; ?></td>
                            <td class="nowrap"><?php echo ghs($c['spent']); ?></td>
                            <td class="nowrap"><?php echo $c['last_order'] ? date('j M Y', strtotime($c['last_order'])) : '<span class="muted">Not yet</span>'; ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php
            $pageUrl = fn($n) => $listUrl(['page' => $n > 1 ? $n : '']);
            $pageAnchor = 'customer-list';
            include __DIR__ . '/../layout/pagination.php';
            ?>
        <?php endif; ?>
    </section>
</div>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
