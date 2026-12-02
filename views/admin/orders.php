<?php
define('ROOT_DIR', '../..');
require_once __DIR__ . '/../../core/core.php';
require_admin();

$page_title = 'Orders';
$admin_page = 'orders';
require_once __DIR__ . '/../layout/header.php';
require_once __DIR__ . '/../../controllers/OrderController.php';
require_once __DIR__ . '/../../controllers/DeliveryController.php';

$orderCtrl = new OrderController();
$status = $_GET['status'] ?? '';
$perPage = 25;
$pages = max(1, (int) ceil($orderCtrl->countAllOrders($status ?: null) / $perPage));
$page = min($pages, max(1, (int) ($_GET['page'] ?? 1)));
$orders = $orderCtrl->getAllOrders($status ?: null, $perPage, ($page - 1) * $perPage);
?>

<div class="container page">
    <h1 class="display-md">Orders</h1>
    <?php include __DIR__ . '/admin_nav.php'; ?>

    <nav class="chip-row tight" aria-label="Filter by status">
        <a href="orders.php" class="chip <?php echo $status === '' ? 'is-on' : ''; ?>">All</a>
        <?php foreach (OrderController::STATUSES as $s): ?>
            <a href="orders.php?status=<?php echo $s; ?>" class="chip <?php echo $status === $s ? 'is-on' : ''; ?>"><?php echo order_status_label($s); ?></a>
        <?php endforeach; ?>
    </nav>

    <?php if (!$orders): ?>
        <p class="muted"><?php echo $status ? 'No orders with this status.' : 'No orders yet. Paid orders appear here after Paystack confirms the payment.'; ?></p>
    <?php else: ?>
        <div class="table-wrap" tabindex="0" role="region" aria-label="Orders table">
            <table class="table">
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
                        <td>
                            <?php echo e($o['customer_name']); ?><br>
                            <span class="muted small"><?php echo e($o['delivery_phone']); ?> · <?php echo e($o['delivery_address']); ?>, <?php echo e($o['delivery_city']); ?></span>
                            <?php if ($o['delivery_zone']): ?><br><span class="small"><?php echo e($o['delivery_zone']); ?><?php if ($o['weekend_delivery']): ?> · <strong>Weekend</strong><?php endif; ?><?php if ($o['eta_from'] && !in_array($o['order_status'], ['delivered', 'cancelled'], true)): ?> · due <?php echo DeliveryController::formatWindow($o['eta_from'], $o['eta_to']); ?><?php endif; ?></span><?php endif; ?>
                        </td>
                        <td>
                            <details class="order-details">
                                <summary><?php echo (int) $o['item_count']; ?> item<?php echo $o['item_count'] == 1 ? '' : 's'; ?></summary>
                                <ul>
                                    <?php foreach ($orderCtrl->getOrderItems($o['order_id']) as $item): ?>
                                        <li>
                                            <?php echo (int) $item['qty']; ?> × <?php echo e($item['item_name']); ?>
                                            <?php if ($item['design_id']): ?>
                                                — <a href="designs.php?status=<?php echo e($item['design_status']); ?>" class="text-link">design <?php echo e($item['design_status']); ?></a>
                                            <?php endif; ?>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </details>
                        </td>
                        <td class="nowrap"><?php echo ghs($o['total']); ?><?php if ((float) $o['discount'] > 0): ?><br><span class="muted small"><?php echo e($o['discount_code']); ?> &minus;<?php echo ghs($o['discount']); ?></span><?php endif; ?></td>
                        <td>
                            <?php
                            $statusAction = $ROOT_DIR . '/actions/update_order_status_action.php';
                            $next = OrderController::NEXT_STEP[$o['order_status']] ?? null;
                            $others = array_diff(OrderController::STATUSES, [$o['order_status'], $next[0] ?? '', 'cancelled']);
                            ?>
                            <div class="order-status">
                                <span class="status status-<?php echo e($o['order_status']); ?>"><?php echo order_status_label($o['order_status']); ?></span>
                                <?php if ($next): ?>
                                    <form action="<?php echo $statusAction; ?>" method="POST" data-keep-place>
                                        <?php echo csrf_field(); ?>
                                        <input type="hidden" name="order_id" value="<?php echo (int) $o['order_id']; ?>">
                                        <input type="hidden" name="order_status" value="<?php echo $next[0]; ?>">
                                        <button type="submit" class="btn btn-dark btn-sm"><?php echo $next[1]; ?><span class="visually-hidden"> for <?php echo e($o['invoice_no']); ?></span></button>
                                    </form>
                                <?php endif; ?>
                                <details class="order-details status-menu">
                                    <summary>Change<span class="visually-hidden"> status of <?php echo e($o['invoice_no']); ?></span></summary>
                                    <div class="status-menu-list">
                                        <?php foreach ($others as $s): ?>
                                            <form action="<?php echo $statusAction; ?>" method="POST" data-keep-place>
                                                <?php echo csrf_field(); ?>
                                                <input type="hidden" name="order_id" value="<?php echo (int) $o['order_id']; ?>">
                                                <input type="hidden" name="order_status" value="<?php echo $s; ?>">
                                                <button type="submit" class="btn btn-outline btn-xs"><?php echo order_status_label($s); ?></button>
                                            </form>
                                        <?php endforeach; ?>
                                        <?php if ($o['order_status'] !== 'cancelled'): ?>
                                            <form action="<?php echo $statusAction; ?>" method="POST" data-keep-place
                                                  data-confirm-title="Cancel order <?php echo e($o['invoice_no']); ?>?"
                                                  data-confirm-body="The customer will see this order as cancelled on their tracking page. You can change the status back later."
                                                  data-confirm-yes="Cancel order" data-confirm-no="Keep order">
                                                <?php echo csrf_field(); ?>
                                                <input type="hidden" name="order_id" value="<?php echo (int) $o['order_id']; ?>">
                                                <input type="hidden" name="order_status" value="cancelled">
                                                <button type="submit" class="btn btn-outline btn-xs status-cancel">Cancel order</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </details>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php
        $pageUrl = fn($n) => 'orders.php?' . http_build_query(array_filter(['status' => $status, 'page' => $n > 1 ? $n : '']));
        include __DIR__ . '/../layout/pagination.php';
        ?>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
