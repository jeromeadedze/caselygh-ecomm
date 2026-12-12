<?php
/*
 * What this file does: Admin: create and manage discount codes.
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

$page_title = 'Discounts';
$admin_page = 'discounts';
require_once __DIR__ . '/../layout/header.php';
require_once __DIR__ . '/../../controllers/DiscountController.php';

$ctrl = new DiscountController();
try {
    $codes = $ctrl->getAll();
    $ready = true;
} catch (Exception $e) {
    error_log('Casely discounts: ' . $e->getMessage());
    $codes = [];
    $ready = false;
}
$old = $_SESSION['discount_old'] ?? [];
unset($_SESSION['discount_old']);
$today = date('Y-m-d');

// What a code's state is today, in words.
$state = function (array $d) use ($today) {
    if (!$d['is_active']) return ['Off', 'status-hidden'];
    if ($d['ends_on'] && $today > $d['ends_on']) return ['Ended', 'status-hidden'];
    if ($d['max_uses'] !== null && $d['used_count'] >= $d['max_uses']) return ['Used up', 'status-hidden'];
    if ($d['starts_on'] && $today < $d['starts_on']) return ['Starts ' . date('j M', strtotime($d['starts_on'])), 'status-pending'];
    return ['Working', 'status-approved'];
};
?>

<div class="container page">
    <h1 class="display-md">Discounts</h1>
    <?php include __DIR__ . '/admin_nav.php'; ?>

    <?php if (!$ready): ?>
        <p class="notice">Discount codes are not switched on yet. Run the discount codes database update first.</p>
    <?php endif; ?>

    <form action="<?php echo $ROOT_DIR; ?>/actions/save_discount_action.php" method="POST" class="form-card" id="new-code" data-pending="Creating…">
        <?php echo csrf_field(); ?>
        <h2 class="section-title-sm">New discount code</h2>
        <p class="muted small discount-intro">Customers type the code at checkout. It comes off the cases, not delivery. A code counts as used once its order is paid.</p>
        <div class="two-col">
            <label class="field"><span>Code</span>
                <input type="text" name="code" class="input discount-code-input" required minlength="3" maxlength="30" pattern="[A-Za-z0-9_\- ]{3,30}" placeholder="SUMMER10" autocomplete="off" value="<?php echo e($old['code'] ?? ''); ?>"></label>
            <div class="field"><span>Discount</span>
                <span class="discount-value">
                    <input type="number" name="value" class="input" required min="0.01" max="10000" step="0.01" aria-label="Discount amount" value="<?php echo e($old['value'] ?? ''); ?>">
                    <select name="kind" class="input" aria-label="Discount type">
                        <option value="percent" <?php echo ($old['kind'] ?? '') === 'amount' ? '' : 'selected'; ?>>% off</option>
                        <option value="amount" <?php echo ($old['kind'] ?? '') === 'amount' ? 'selected' : ''; ?>>GHS off</option>
                    </select>
                </span>
            </div>
            <label class="field"><span>Smallest order it works on (GHS) — optional</span>
                <input type="number" name="min_subtotal" class="input" min="0" step="0.01" value="<?php echo e($old['min_subtotal'] ?? ''); ?>"></label>
            <label class="field"><span>How many times it can be used — optional</span>
                <input type="number" name="max_uses" class="input" min="1" step="1" placeholder="No limit" value="<?php echo e($old['max_uses'] ?? ''); ?>"></label>
            <label class="field"><span>Starts on — optional</span>
                <input type="date" name="starts_on" class="input" value="<?php echo e($old['starts_on'] ?? ''); ?>"></label>
            <label class="field"><span>Last day — optional</span>
                <input type="date" name="ends_on" class="input" value="<?php echo e($old['ends_on'] ?? ''); ?>"></label>
        </div>
        <button type="submit" class="btn btn-dark btn-sm">Create code</button>
    </form>

    <section class="section" id="codes">
        <h2 class="section-title-sm">Codes</h2>
        <?php if (!$codes): ?>
            <p class="muted">No codes yet. Create one above.</p>
        <?php else: ?>
            <div class="table-wrap" tabindex="0" role="region" aria-label="Discount codes table">
                <table class="table">
                    <thead><tr><th scope="col">Code</th><th scope="col">Discount</th><th scope="col">Rules</th><th scope="col">Used</th><th scope="col">Given away</th><th scope="col">State</th><th scope="col"><span class="visually-hidden">Actions</span></th></tr></thead>
                    <tbody>
                    <?php foreach ($codes as $d): [$label, $class] = $state($d); ?>
                        <tr>
                            <td><strong class="code-text"><?php echo e($d['code']); ?></strong></td>
                            <td class="nowrap"><?php echo DiscountController::label($d); ?></td>
                            <td class="small"><?php
                                $rules = [];
                                if ($d['min_subtotal'] !== null) $rules[] = 'Orders of ' . ghs($d['min_subtotal']) . '+';
                                if ($d['starts_on'] || $d['ends_on']) $rules[] = ($d['starts_on'] ? date('j M', strtotime($d['starts_on'])) : 'Now') . ' – ' . ($d['ends_on'] ? date('j M Y', strtotime($d['ends_on'])) : 'no end');
                                echo $rules ? implode('<br>', array_map('e', $rules)) : '<span class="muted">Any order</span>';
                            ?></td>
                            <td class="nowrap"><?php echo (int) $d['used_count']; ?><?php echo $d['max_uses'] !== null ? ' of ' . (int) $d['max_uses'] : ''; ?></td>
                            <td class="nowrap"><?php echo ghs($d['given']); ?></td>
                            <td><span class="status <?php echo $class; ?>"><?php echo e($label); ?></span></td>
                            <td>
                                <form action="<?php echo $ROOT_DIR; ?>/actions/save_discount_action.php" method="POST">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="code_id" value="<?php echo (int) $d['code_id']; ?>">
                                    <input type="hidden" name="active" value="<?php echo $d['is_active'] ? 0 : 1; ?>">
                                    <button type="submit" class="btn btn-outline btn-xs"><?php echo $d['is_active'] ? 'Turn off' : 'Turn on'; ?><span class="visually-hidden"> <?php echo e($d['code']); ?></span></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
