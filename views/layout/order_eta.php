<?php
/*
 * What this file does: Shows an order's arrival estimate.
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
// Arrival estimate and transit note for an order. Expects $order.
// Hidden once the order is delivered or cancelled, and for orders placed before delivery areas existed.
if (!empty($order['eta_from']) && !in_array($order['order_status'], ['delivered', 'cancelled'], true)):
    require_once __DIR__ . '/../../controllers/DeliveryController.php'; ?>
    <p class="order-eta"><strong>Estimated arrival: <?php echo DeliveryController::formatWindow($order['eta_from'], $order['eta_to']); ?></strong><?php if (!empty($order['delivery_note'])): ?><br><span class="muted small"><?php echo e($order['delivery_note']); ?></span><?php endif; ?></p>
<?php endif; ?>
