<?php
/*
 * What this file does: Admin: edit delivery areas, prices and days.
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

$page_title = 'Delivery';
$admin_page = 'delivery';
require_once __DIR__ . '/../layout/header.php';
require_once __DIR__ . '/../../controllers/DeliveryController.php';

$areas = (new DeliveryController())->getOptions(false);
$old = $_SESSION['delivery_old'] ?? null;
unset($_SESSION['delivery_old']);

// One form per area, and an empty one to add an area. Shows what was typed if saving failed.
$areaForm = function (array $a) use ($ROOT_DIR, $old) {
    $id = (int) ($a['option_id'] ?? 0);
    if ($old && (int) $old['id'] === $id) {
        $a = array_merge($a, array_intersect_key($old, array_flip(['option_name', 'fee', 'weekend_fee', 'days_min', 'days_max', 'transit_note'])));
        $a['is_active'] = !empty($old['is_active']);
    }
    $f = 'area-' . ($id ?: 'new');
    [$from, $to] = DeliveryController::arrivalWindow($a['days_min'] ?? 1, $a['days_max'] ?? 2, false);
    ?>
    <form action="<?php echo $ROOT_DIR; ?>/actions/save_delivery_action.php" method="POST" data-pending="Saving…" class="form-card delivery-area" id="<?php echo $id ? 'area-' . $id : 'add-area'; ?>">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="option_id" value="<?php echo $id; ?>">
        <h2 class="section-title-sm"><?php echo $id ? e($a['option_name']) : 'Add a delivery area'; ?><?php if ($id && !$a['is_active']): ?> <span class="status status-hidden">Hidden</span><?php endif; ?></h2>
        <div class="two-col">
            <label class="field"><span>Area name</span>
                <input type="text" name="option_name" class="input" required maxlength="60" value="<?php echo e($a['option_name'] ?? ''); ?>" placeholder="Takoradi"></label>
            <label class="field"><span>Delivery price (GHS)</span>
                <input type="number" name="fee" class="input" required min="0" max="10000" step="0.01" value="<?php echo e($a['fee'] ?? ''); ?>"></label>
            <label class="field"><span>Weekend delivery adds (GHS) — leave empty for no weekend delivery</span>
                <input type="number" name="weekend_fee" class="input" min="0" max="10000" step="0.01" value="<?php echo e($a['weekend_fee'] ?? ''); ?>"></label>
            <div class="field"><span>Arrives in (working days, after the order is paid)</span>
                <span class="days-range">
                    <input type="number" name="days_min" class="input" required min="1" max="30" value="<?php echo e($a['days_min'] ?? 1); ?>" aria-label="Fewest days">
                    <span>to</span>
                    <input type="number" name="days_max" class="input" required min="1" max="30" value="<?php echo e($a['days_max'] ?? 2); ?>" aria-label="Most days">
                    <span class="muted small">days</span>
                </span>
            </div>
        </div>
        <label class="field"><span>Note for the customer (shown at checkout and on tracking)</span>
            <input type="text" name="transit_note" class="input" maxlength="255" value="<?php echo e($a['transit_note'] ?? ''); ?>" placeholder="Your case is sent from our workshop in Kumasi down to you in Accra."></label>
        <label class="check-line"><input type="checkbox" name="is_active" value="1" <?php echo ($a['is_active'] ?? 1) ? 'checked' : ''; ?>> Offer this area at checkout</label>
        <div class="delivery-area-foot">
            <button type="submit" class="btn btn-dark btn-sm"><?php echo $id ? 'Save ' . e($a['option_name']) : 'Add area'; ?></button>
            <?php if ($id): ?><span class="muted small">Ordered today, it would arrive <?php echo DeliveryController::formatWindow($from, $to); ?>.</span><?php endif; ?>
        </div>
    </form>
    <?php
};
?>

<div class="container page">
    <h1 class="display-md">Delivery</h1>
    <?php include __DIR__ . '/admin_nav.php'; ?>

    <p class="muted small delivery-intro">Customers choose one of these areas at checkout. They see the price, the arrival date and your note before they pay. Changes apply to new orders only. Arrival dates skip Saturday and Sunday unless the customer pays for weekend delivery.</p>

    <div class="delivery-areas">
        <?php foreach ($areas as $a) { $areaForm($a); } ?>
        <?php $areaForm([]); ?>
    </div>
</div>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
