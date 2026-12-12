<?php
/*
 * What this file does: Admin: orders by status, moving them on, and checking payments with Paystack.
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

$page_title = 'Orders';
$admin_page = 'orders';
require_once __DIR__ . '/../layout/header.php';
require_once __DIR__ . '/../../controllers/OrderController.php';
require_once __DIR__ . '/../../controllers/DeliveryController.php';
require_once __DIR__ . '/../../controllers/CustomDesignController.php';

$orderCtrl = new OrderController();
// Opens on "To do": paid orders that still need printing or delivery.
$status = $_GET['status'] ?? 'todo';
$search = trim($_GET['q'] ?? '');
$counts = $orderCtrl->countByStatus();
$perPage = 25;
$pages = max(1, (int) ceil($orderCtrl->countAllOrders($status, $search) / $perPage));
$page = min($pages, max(1, (int) ($_GET['page'] ?? 1)));
$orders = $orderCtrl->getAllOrders($status, $perPage, ($page - 1) * $perPage, $search);
$listUrl = fn(array $change) => 'orders.php?' . http_build_query(array_filter(array_merge(['status' => $status, 'q' => $search], $change), fn($v) => $v !== '' && $v !== null));
$views = ['todo' => 'To do'];
foreach (OrderController::STATUSES as $s) {
    $views[$s] = order_status_label($s);
}
$views['all'] = 'All';
$viewCount = fn($v) => $v === 'todo' ? array_sum(array_intersect_key($counts, array_flip(OrderController::TO_DO)))
    : ($v === 'all' ? array_sum($counts) : ($counts[$v] ?? 0));
$statusAction = $ROOT_DIR . '/actions/update_order_status_action.php';
// One small form per action button. Every button says which order it changes, for screen readers.
$actionForm = function ($order, $toStatus, $label, $class, $confirm = null) use ($statusAction) {
    $attrs = $confirm ? ' data-confirm-title="' . e($confirm[0]) . '" data-confirm-body="' . e($confirm[1]) . '" data-confirm-yes="' . e($confirm[2]) . '" data-confirm-no="' . e($confirm[3]) . '"' : '';
    return '<form action="' . $statusAction . '" method="POST" data-keep-place' . $attrs . '>' . csrf_field()
        . '<input type="hidden" name="order_id" value="' . (int) $order['order_id'] . '">'
        . '<input type="hidden" name="order_status" value="' . e($toStatus) . '">'
        . '<button type="submit" class="' . $class . '">' . e($label) . '<span class="visually-hidden"> for ' . e($order['invoice_no']) . '</span></button></form>';
};
?>

<div class="container page">
    <h1 class="display-md">Orders</h1>
    <?php include __DIR__ . '/admin_nav.php'; ?>

    <div class="orders-toolbar">
        <nav class="chip-row tight" aria-label="Filter by status">
            <?php foreach ($views as $v => $label): $n = $viewCount($v); ?>
                <a href="<?php echo e($listUrl(['status' => $v, 'page' => ''])); ?>" class="chip <?php echo $status === $v ? 'is-on' : ''; ?>" <?php echo $status === $v ? 'aria-current="page"' : ''; ?>>
                    <?php echo $label; ?><?php if ($n): ?> <span class="chip-count"><?php echo number_format($n); ?></span><?php endif; ?>
                </a>
            <?php endforeach; ?>
        </nav>
        <form method="GET" action="orders.php" class="orders-search" role="search">
            <input type="hidden" name="status" value="<?php echo e($status); ?>">
            <label class="visually-hidden" for="order-q">Search orders</label>
            <input type="search" id="order-q" name="q" value="<?php echo e($search); ?>" placeholder="Order number, name or phone" class="input">
            <button type="submit" class="btn btn-dark btn-sm">Search</button>
        </form>
    </div>
    <?php if ($status === 'pending_payment'): ?>
        <p class="muted small">These customers started checkout but Paystack hasn't confirmed a payment. Most are abandoned checkouts. “Check payment” asks Paystack again.</p>
    <?php endif; ?>

    <?php if (!$orders): ?>
        <p class="muted orders-empty"><?php
            if ($search !== '') echo 'No orders match “' . e($search) . '” here. <a class="text-link" href="' . e($listUrl(['status' => 'all', 'page' => ''])) . '">Search all orders</a>';
            elseif ($status === 'todo') echo 'Nothing to do right now. New orders appear here once Paystack confirms the payment.';
            else echo 'No orders with this status. <a class="text-link" href="' . e($listUrl(['status' => 'all', 'page' => ''])) . '">See all orders</a>';
        ?></p>
    <?php else: ?>
        <div class="table-wrap" tabindex="0" role="region" aria-label="Orders table">
            <table class="table orders-table">
                <thead>
                <tr><th scope="col">Order</th><th scope="col">Customer &amp; delivery</th><th scope="col">Items</th><th scope="col">Total</th><th scope="col">Status</th></tr>
                </thead>
                <tbody>
                <?php foreach ($orders as $o): ?>
                    <tr id="order-<?php echo (int) $o['order_id']; ?>">
                        <td>
                            <strong><?php echo e($o['invoice_no']); ?></strong><br>
                            <span class="muted small"><?php echo date('j M Y, H:i', strtotime($o['order_date'])); ?></span><br>
                            <a href="<?php echo e($orderCtrl->trackingUrl($o, $ROOT_DIR)); ?>" class="text-link small">Tracking page<span class="visually-hidden"> for <?php echo e($o['invoice_no']); ?></span></a>
                        </td>
                        <td class="order-delivery">
                            <?php // The rider looks for the delivery name; show who placed the order when it's someone else (a gift). ?>
                            <?php echo e($o['delivery_name'] ?: $o['customer_name']); ?><br>
                            <?php $dn = mb_strtolower(trim((string) $o['delivery_name'])); $cn = mb_strtolower(trim((string) $o['customer_name'])); ?>
                            <?php // Skip it when one name is just a longer form of the other ("Kwabena" and "Kwabena Mensah"). ?>
                            <?php if ($dn !== '' && !str_starts_with($dn, $cn) && !str_starts_with($cn, $dn)): ?>
                                <span class="muted small">Ordered by <?php echo e($o['customer_name']); ?></span><br>
                            <?php endif; ?>
                            <span class="muted small"><?php echo e($o['delivery_phone']); ?> · <?php echo e($o['delivery_address']); ?>, <?php echo e($o['delivery_city']); ?></span>
                            <?php if ($o['delivery_zone']): ?><br><span class="small"><?php echo e($o['delivery_zone']); ?><?php if ($o['weekend_delivery']): ?> · <strong>Weekend</strong><?php endif; ?><?php if ($o['eta_from'] && !in_array($o['order_status'], ['delivered', 'cancelled'], true)): ?> · due <?php echo DeliveryController::formatWindow($o['eta_from'], $o['eta_to']); ?><?php endif; ?></span><?php endif; ?>
                        </td>
                        <td>
                            <ul class="order-items">
                                <?php foreach ($orderCtrl->getOrderItems($o['order_id']) as $item):
                                    // Stored as "Name · Phone model · Case type".
                                    $parts = array_map('trim', explode('·', $item['item_name']));
                                    $name = array_shift($parts);
                                    $img = $item['design_id']
                                        ? $ROOT_DIR . '/actions/design_image_action.php?id=' . (int) $item['design_id']
                                        : ($item['product_image'] ? $ROOT_DIR . '/images/products/' . $item['product_image'] : null);
                                ?>
                                    <li class="order-item">
                                        <?php if ($img): ?><img src="<?php echo e($img); ?>" alt="" class="order-item-thumb" loading="lazy"><?php else: ?><span class="order-item-thumb"></span><?php endif; ?>
                                        <span class="order-item-text">
                                            <strong><?php echo (int) $item['qty'] > 1 ? (int) $item['qty'] . ' × ' : ''; ?><?php echo e($name); ?></strong>
                                            <?php if ($parts): ?><span class="order-item-spec"><?php echo e(implode(' · ', $parts)); ?></span><?php endif; ?>
                                            <?php if ($item['design_id']): ?>
                                                <span class="order-item-links">
                                                    <a href="<?php echo $ROOT_DIR; ?>/actions/design_image_action.php?id=<?php echo (int) $item['design_id']; ?>&amp;download=1" class="text-link">Print file<span class="visually-hidden"> for <?php echo e($o['invoice_no']); ?></span></a>
                                                    <?php $nSources = count(CustomDesignController::sourceList($item)); ?>
                                                    <?php if ($nSources === 1): ?><a href="<?php echo $ROOT_DIR; ?>/actions/design_image_action.php?id=<?php echo (int) $item['design_id']; ?>&amp;source=1&amp;download=1" class="text-link">Original photo<span class="visually-hidden"> for <?php echo e($o['invoice_no']); ?></span></a>
                                                    <?php elseif ($nSources > 1): ?><a href="designs.php?status=<?php echo e($item['design_status']); ?>#design-<?php echo (int) $item['design_id']; ?>" class="text-link"><?php echo $nSources; ?> original photos<span class="visually-hidden"> for <?php echo e($o['invoice_no']); ?></span></a><?php endif; ?>
                                                    <a href="designs.php?status=<?php echo e($item['design_status']); ?>" class="text-link">Open design<span class="visually-hidden"> for <?php echo e($o['invoice_no']); ?></span></a>
                                                    <span class="muted">Design <?php echo e($item['design_status']); ?></span>
                                                </span>
                                            <?php endif; ?>
                                        </span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </td>
                        <td class="nowrap"><?php echo ghs($o['total']); ?><?php if ((float) $o['discount'] > 0): ?><span class="muted small order-discount"><?php echo ghs($o['discount']); ?> off · <?php echo e($o['discount_code']); ?></span><?php endif; ?></td>
                        <td>
                            <?php
                            $st = $o['order_status'];
                            $next = OrderController::NEXT_STEP[$st] ?? null;
                            $back = OrderController::previousStep($st);
                            $stepAt = array_search($st, OrderController::STEPS, true);
                            $late = in_array($st, OrderController::TO_DO, true) && $o['eta_to'] && $o['eta_to'] < date('Y-m-d');
                            $cancel = ['Cancel order ' . $o['invoice_no'] . '?', 'The customer will see this order as cancelled on their tracking page. You can restore it later.', 'Cancel order', 'Keep order'];
                            ?>
                            <div class="order-flow">
                                <p class="order-now">
                                    <span class="status status-<?php echo e($st); ?>"><?php echo order_status_label($st); ?></span>
                                    <?php if ($late): ?><span class="status status-late">Late</span><?php endif; ?>
                                </p>
                                <?php if ($stepAt !== false): ?>
                                    <ol class="order-steps" aria-label="Progress: step <?php echo $stepAt + 1; ?> of <?php echo count(OrderController::STEPS); ?>">
                                        <?php foreach (OrderController::STEPS as $i => $step): ?>
                                            <li class="<?php echo $i < $stepAt ? 'is-done' : ($i === $stepAt ? 'is-current' : ''); ?>"><span class="visually-hidden"><?php echo order_status_label($step); ?><?php echo $i <= $stepAt ? ' (done)' : ''; ?></span></li>
                                        <?php endforeach; ?>
                                    </ol>
                                <?php endif; ?>

                                <div class="order-actions">
                                    <?php if ($next): ?>
                                        <?php echo $actionForm($o, $next[0], $next[1], 'btn btn-dark btn-sm'); ?>
                                    <?php elseif ($st === 'pending_payment'): ?>
                                        <form action="<?php echo $ROOT_DIR; ?>/actions/check_payment_action.php" method="POST" data-keep-place data-pending="Checking…">
                                            <?php echo csrf_field(); ?>
                                            <input type="hidden" name="order_id" value="<?php echo (int) $o['order_id']; ?>">
                                            <button type="submit" class="btn btn-outline btn-sm">Check payment<span class="visually-hidden"> for <?php echo e($o['invoice_no']); ?></span></button>
                                        </form>
                                    <?php elseif ($st === 'cancelled'): ?>
                                        <?php echo $actionForm($o, $o['payment_status'] === 'success' ? 'paid' : 'pending_payment', 'Restore order', 'btn btn-outline btn-sm'); ?>
                                    <?php endif; ?>

                                    <?php if ($back || !in_array($st, ['cancelled', 'delivered'], true)): ?>
                                        <details class="order-more">
                                            <summary class="order-more-btn">More<span class="visually-hidden"> actions for <?php echo e($o['invoice_no']); ?></span></summary>
                                            <div class="order-more-list">
                                                <?php if ($back): ?>
                                                    <?php echo $actionForm($o, $back, 'Move back to ' . strtolower(order_status_label($back)), 'btn btn-outline btn-xs'); ?>
                                                <?php endif; ?>
                                                <?php if (!in_array($st, ['cancelled', 'delivered'], true)): ?>
                                                    <?php echo $actionForm($o, 'cancelled', 'Cancel order', 'btn btn-outline btn-xs status-cancel', $cancel); ?>
                                                <?php endif; ?>
                                            </div>
                                        </details>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php
        $pageUrl = fn($n) => $listUrl(['page' => $n > 1 ? $n : '']);
        include __DIR__ . '/../layout/pagination.php';
        ?>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
