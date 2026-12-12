<?php
/*
 * What this file does: Admin dashboard: revenue by period, visits, recent orders, best sellers and low
 *   stock.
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

$page_title = 'Admin dashboard';
$admin_page = 'dashboard';
require_once __DIR__ . '/../layout/header.php';
require_once __DIR__ . '/../../controllers/OrderController.php';
require_once __DIR__ . '/../../controllers/ProductController.php';
require_once __DIR__ . '/../../controllers/CustomerController.php';
require_once __DIR__ . '/../../controllers/VisitController.php';

$orderCtrl = new OrderController();
$summary = $orderCtrl->getSalesSummary();
$bestSellers = $orderCtrl->getBestSellers(5);
$recent = $orderCtrl->getAllOrders('', 6);
$productCtrl = new ProductController();
$lowStock = $productCtrl->getLowStockVariants(ProductController::LOW_STOCK);
$lowStockTotal = $productCtrl->countLowStockVariants(ProductController::LOW_STOCK);
$customers = (new CustomerController())->countCustomers();
$rev = $orderCtrl->getRevenueForRange($_GET['range'] ?? 'today', $_GET['from'] ?? '', $_GET['to'] ?? '');
$fmtDay = fn($d) => date('j M Y', strtotime($d));
$visits = (new VisitController())->getVisits($rev['from'], $rev['to']);
$showDays = count($visits['days']) > 1 && count($visits['days']) <= 62;
$maxDay = max(1, max($visits['days'] ?: [0]));
$revPeriod = $rev['from'] === $rev['to'] ? $fmtDay($rev['from']) : $fmtDay($rev['from']) . ' – ' . $fmtDay($rev['to']);
?>

<div class="container page">
    <h1 class="display-md">Dashboard</h1>
    <?php include __DIR__ . '/admin_nav.php'; ?>

    <div class="stat-grid">
        <div class="stat"><p class="stat-label">Revenue today</p><p class="stat-value"><?php echo ghs($summary['revenue_today']); ?></p></div>
        <div class="stat"><p class="stat-label">Total revenue</p><p class="stat-value"><?php echo ghs($summary['revenue']); ?></p></div>
        <a href="orders.php?status=paid" class="stat stat-link"><span class="stat-label">Orders to fulfil</span><span class="stat-value"><?php echo (int) $summary['to_fulfil']; ?></span><span class="stat-action">View orders &rarr;</span></a>
        <a href="designs.php" class="stat stat-link"><span class="stat-label">Designs to review</span><span class="stat-value"><?php echo $pendingDesigns; ?></span><span class="stat-action">Review designs &rarr;</span></a>
        <a href="customers.php" class="stat stat-link"><span class="stat-label">Customers</span><span class="stat-value"><?php echo $customers; ?></span><span class="stat-action">See customer analytics &rarr;</span></a>
    </div>

    <section class="section" id="revenue">
        <h2 class="section-title">Sales and visits</h2>
        <nav class="chip-row" aria-label="Period">
            <?php foreach (OrderController::REVENUE_RANGES as $key => $label): ?>
                <a href="dashboard.php?range=<?php echo $key; ?>#revenue" class="chip <?php echo $rev['range'] === $key ? 'is-on' : ''; ?>" <?php echo $rev['range'] === $key ? 'aria-current="page"' : ''; ?>><?php echo $label; ?></a>
            <?php endforeach; ?>
        </nav>
        <form method="GET" action="dashboard.php#revenue" class="revenue-custom">
            <input type="hidden" name="range" value="custom">
            <label>From <input type="date" name="from" class="input" required value="<?php echo $rev['range'] === 'custom' ? e($rev['from']) : ''; ?>" max="<?php echo date('Y-m-d'); ?>"></label>
            <label>To <input type="date" name="to" class="input" required value="<?php echo $rev['range'] === 'custom' ? e($rev['to']) : ''; ?>" max="<?php echo date('Y-m-d'); ?>"></label>
            <button type="submit" class="btn <?php echo $rev['range'] === 'custom' ? 'btn-dark' : 'btn-outline'; ?> btn-sm">Show range</button>
        </form>
        <div class="stat-grid">
            <div class="stat"><p class="stat-label">Revenue · <?php echo $revPeriod; ?></p><p class="stat-value"><?php echo ghs($rev['revenue']); ?></p></div>
            <div class="stat"><p class="stat-label">Paid orders</p><p class="stat-value"><?php echo number_format($rev['orders']); ?></p></div>
            <div class="stat"><p class="stat-label">Average order</p><p class="stat-value"><?php echo ghs($rev['orders'] ? $rev['revenue'] / $rev['orders'] : 0); ?></p></div>
            <div class="stat"><p class="stat-label">Visitors</p><p class="stat-value"><?php echo number_format($visits['visitors']); ?></p><?php if ($visits['visitors']): ?><p class="muted small"><?php echo round($rev['orders'] / $visits['visitors'] * 100, 1); ?>% of visitors placed a paid order</p><?php endif; ?></div>
            <div class="stat"><p class="stat-label">Pages viewed</p><p class="stat-value"><?php echo number_format($visits['views']); ?></p></div>
        </div>
        <?php if (!$visits['ready']): ?>
            <p class="muted small visits-note">Visit counting is not switched on yet. Run the site visits database update to start counting.</p>
        <?php elseif ($showDays): ?>
            <h3 class="section-title-sm visits-title">Visitors per day</h3>
            <ol class="bar-chart bar-chart-dense" aria-label="Visitors per day">
                <?php foreach ($visits['days'] as $day => $n): ?>
                    <li title="<?php echo date('D j M', strtotime($day)) . ': ' . $n; ?>">
                        <span class="bar-chart-value"><?php echo $n; ?></span>
                        <span class="bar-chart-bar" style="--h: <?php echo round($n / $maxDay * 100); ?>%" aria-hidden="true"></span>
                        <span class="bar-chart-label"><?php echo date('j', strtotime($day)); ?><span class="visually-hidden"> <?php echo date('M', strtotime($day)); ?>: <?php echo $n; ?> visitor<?php echo $n === 1 ? '' : 's'; ?></span></span>
                    </li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>
        <p class="muted small visits-note">Visitors are counted once a day per phone or computer. Your own visits while logged in as admin are not counted.</p>
    </section>

    <div class="section split-2">
        <section>
            <div class="section-head">
                <h2 class="section-title">Recent orders</h2>
                <a href="orders.php" class="text-link">All orders &rarr;</a>
            </div>
            <?php if (!$recent): ?>
                <p class="muted">No orders yet.</p>
            <?php else: ?>
                <div class="table-wrap" tabindex="0" role="region" aria-label="Recent orders table">
                    <table class="table">
                        <thead><tr><th scope="col">Order</th><th scope="col">Customer</th><th scope="col">Total</th><th scope="col">Status</th></tr></thead>
                        <tbody>
                        <?php foreach ($recent as $o): ?>
                            <tr>
                                <td class="nowrap"><a href="orders.php#order-<?php echo (int) $o['order_id']; ?>" class="text-link"><?php echo e($o['invoice_no']); ?></a></td>
                                <td><?php echo e($o['customer_name']); ?></td>
                                <td><?php echo ghs($o['total']); ?></td>
                                <td><span class="status status-<?php echo e($o['order_status']); ?>"><?php echo order_status_label($o['order_status']); ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

        <section>
            <div class="section-head">
                <h2 class="section-title">Low stock</h2>
                <a href="products.php#all-cases" class="text-link">Manage stock &rarr;</a>
            </div>
            <?php if (!$lowStock): ?>
                <p class="muted">Every case has more than <?php echo ProductController::LOW_STOCK; ?> in stock for each phone.</p>
            <?php else: ?>
                <p class="muted small low-stock-note">Showing <?php echo count($lowStock); ?> of <?php echo $lowStockTotal; ?> with <?php echo ProductController::LOW_STOCK; ?> or fewer left, lowest first.</p>
                <div class="table-wrap" tabindex="0" role="region" aria-label="Low stock table">
                    <table class="table">
                        <thead><tr><th scope="col">Case</th><th scope="col">Phone</th><th scope="col">Left</th></tr></thead>
                        <tbody>
                        <?php foreach ($lowStock as $v): ?>
                            <tr><td><a href="products.php?edit=<?php echo (int) $v['product_id']; ?>" class="text-link"><?php echo e($v['product_title']); ?></a> (<?php echo e($v['case_type']); ?>)</td><td><?php echo e($v['model_name']); ?></td><td><?php echo (int) $v['stock']; ?></td></tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
            <h2 class="section-title best-sellers-title">Best sellers</h2>
            <?php if (!$bestSellers): ?>
                <p class="muted">Best sellers appear once orders are paid.</p>
            <?php else: ?>
                <div class="table-wrap" tabindex="0" role="region" aria-label="Best sellers table">
                    <table class="table">
                        <thead><tr><th scope="col">Case</th><th scope="col">Sold</th></tr></thead>
                        <tbody>
                        <?php foreach ($bestSellers as $b): ?>
                            <tr><td><?php echo e($b['product_title']); ?></td><td><?php echo (int) $b['sold']; ?></td></tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

        </section>
    </div>
</div>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
