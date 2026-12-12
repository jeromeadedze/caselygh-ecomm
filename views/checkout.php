<?php
/*
 * What this file does: Checkout page: delivery details and area, weekend option, discount code and
 *   order summary.
 *
 * AI Contribution: 80%
 * Independent Contribution: 20%
 *
 * AI-assisted sections:
 * - Writing the page from my instructions, including the guest checkout email field.
 *
 * Independently developed:
 * - Deciding what it should do and how it should behave.
 * - Reviewing, testing in the browser and on my phone, and getting problems fixed.
 */
require_once __DIR__ . '/../core/core.php';
// No login needed: guests give an email instead.

$page_title = 'Checkout';
require_once __DIR__ . '/layout/header.php';
require_once __DIR__ . '/../controllers/CustomerController.php';
require_once __DIR__ . '/../controllers/DeliveryController.php';
require_once __DIR__ . '/../controllers/DiscountController.php';

$items = $cartCtrl->getCartItems(get_cart_key());
if (!$items) {
    $_SESSION['warning'] = "Your cart is empty.";
    redirect($ROOT_DIR . '/views/cart.php');
}
if ($cartCtrl->findStockProblems($items)) {
    redirect($ROOT_DIR . '/views/cart.php');
}

$customer = is_logged_in() ? (new CustomerController())->getCustomerById(get_user_id()) : [];
if (!is_logged_in()) {
    // "Log in" on this page brings them back here afterwards.
    $_SESSION['redirect_after_login'] = $ROOT_DIR . '/views/checkout.php';
}
$old = $_SESSION['checkout_old'] ?? [];
unset($_SESSION['checkout_old']);
$subtotal = array_sum(array_column($items, 'line_total'));

// Delivery areas with both arrival windows (weekdays only, and with weekend delivery).
$options = (new DeliveryController())->getOptions();
$chosen = (int) ($old['option'] ?? 0);
if (!in_array($chosen, array_map('intval', array_column($options, 'option_id')), true)) {
    $chosen = (int) ($options[0]['option_id'] ?? 0);
    foreach ($options as $o) {
        if (stripos($customer['customer_city'] ?? '', $o['option_name']) !== false) {
            $chosen = (int) $o['option_id'];
        }
    }
}
$weekendOn = !empty($old['weekend']);
$current = null;
foreach ($options as &$o) {
    $o['eta'] = DeliveryController::formatWindow(...DeliveryController::arrivalWindow($o['days_min'], $o['days_max'], false));
    $o['eta_weekend'] = DeliveryController::formatWindow(...DeliveryController::arrivalWindow($o['days_min'], $o['days_max'], true));
    if ((int) $o['option_id'] === $chosen) {
        $current = $o;
    }
}
unset($o);
$hasWeekend = (bool) array_filter($options, fn($o) => $o['weekend_fee'] !== null);
// A code typed before a failed checkout is shown again; only a working one takes money off.
$code = $old['code'] ?? '';
$applied = $code !== '' ? (new DiscountController())->apply($code, $subtotal) : null;
$discount = $applied && $applied['success'] ? $applied['discount'] : 0;
$deliveryFee = $current ? (float) $current['fee'] + ($weekendOn && $current['weekend_fee'] !== null ? (float) $current['weekend_fee'] : 0) : 0;
?>

<div class="container container-narrow page">
    <h1 class="display-lg">Checkout</h1>

    <div class="cart-layout">
        <form action="<?php echo $ROOT_DIR; ?>/actions/checkout_action.php" method="POST" class="form-card" id="checkout-form" data-pending="Taking you to payment…">
            <?php echo csrf_field(); ?>
            <h2 class="section-title-sm">Delivery details</h2>
            <?php if (!is_logged_in()): ?>
                <p class="field-note">No account needed. Have one? <a href="<?php echo $ROOT_DIR; ?>/views/login.php" class="text-link">Log in</a> to check out faster.</p>
                <label class="field">
                    <span>Email (for your receipt)</span>
                    <input type="email" name="email" class="input" required maxlength="100" autocomplete="email" placeholder="name@example.com"
                           value="<?php echo e($old['email'] ?? ''); ?>">
                </label>
            <?php endif; ?>
            <label class="field">
                <span>Full name</span>
                <input type="text" name="delivery_name" class="input" required maxlength="100" autocomplete="name"
                       value="<?php echo e($old['name'] ?? $customer['customer_name'] ?? ''); ?>">
            </label>
            <label class="field">
                <span>Phone number (for the rider)</span>
                <input type="tel" name="delivery_phone" class="input" required maxlength="20" data-rule="phone" autocomplete="tel" placeholder="024 123 4567"
                       value="<?php echo e($old['phone'] ?? $customer['customer_contact'] ?? ''); ?>">
            </label>
            <label class="field">
                <span>Address or landmark</span>
                <input type="text" name="delivery_address" class="input" required maxlength="255" autocomplete="street-address" placeholder="House number, street, nearest landmark"
                       value="<?php echo e($old['address'] ?? ''); ?>">
            </label>
            <label class="field">
                <span>Town or city</span>
                <input type="text" name="delivery_city" class="input" required maxlength="60" autocomplete="address-level2"
                       value="<?php echo e($old['city'] ?? $customer['customer_city'] ?? ''); ?>">
            </label>

            <fieldset class="delivery-options" data-delivery data-subtotal="<?php echo $subtotal; ?>" data-discount="<?php echo $discount; ?>">
                <legend class="section-title-sm">Where should we deliver?</legend>
                <?php foreach ($options as $o): ?>
                    <label class="delivery-option">
                        <input type="radio" name="delivery_option" value="<?php echo (int) $o['option_id']; ?>" required <?php echo (int) $o['option_id'] === $chosen ? 'checked' : ''; ?>
                               data-fee="<?php echo (float) $o['fee']; ?>" data-weekend-fee="<?php echo $o['weekend_fee'] === null ? '' : (float) $o['weekend_fee']; ?>"
                               data-eta="<?php echo e($o['eta']); ?>" data-eta-weekend="<?php echo e($o['eta_weekend']); ?>">
                        <span class="delivery-option-body">
                            <span class="delivery-option-head"><strong><?php echo e($o['option_name']); ?></strong><span><?php echo ghs($o['fee']); ?></span></span>
                            <span class="muted small">Arrives <span data-eta-text><?php echo e($weekendOn && $o['weekend_fee'] !== null ? $o['eta_weekend'] : $o['eta']); ?></span></span>
                            <?php if ($o['transit_note']): ?><span class="muted small"><?php echo e($o['transit_note']); ?></span><?php endif; ?>
                        </span>
                    </label>
                <?php endforeach; ?>
                <?php if ($hasWeekend): ?>
                    <label class="check-row delivery-weekend">
                        <input type="checkbox" name="weekend_delivery" value="1" <?php echo $weekendOn ? 'checked' : ''; ?>>
                        <span>Weekend delivery <span class="muted" data-weekend-price><?php echo $current && $current['weekend_fee'] !== null ? '(+' . ghs($current['weekend_fee']) . ')' : ''; ?></span><br>
                            <span class="muted small" data-weekend-hint>We also deliver on Saturday and Sunday, so it can arrive sooner.</span></span>
                    </label>
                <?php endif; ?>
            </fieldset>

            <div class="field discount-field" data-discount-box data-check-url="<?php echo $ROOT_DIR; ?>/actions/check_discount_action.php">
                <label for="discount-code">Discount code <span class="muted">(optional)</span></label>
                <span class="discount-row">
                    <input type="text" id="discount-code" name="discount_code" class="input" maxlength="30" pattern="[A-Za-z0-9 _\-]*" data-msg-pattern="Codes use only letters and numbers, like SUMMER10." autocomplete="off" autocapitalize="characters" spellcheck="false"
                           value="<?php echo e($code); ?>" aria-describedby="discount-msg">
                    <button type="button" class="btn btn-outline btn-sm" data-discount-apply hidden>Apply</button>
                </span>
                <span id="discount-msg" class="small <?php echo $applied && !$applied['success'] ? 'field-error' : 'discount-ok'; ?>" role="status"><?php
                    if ($applied) { echo $applied['success'] ? e($applied['code'] . ': ' . $applied['label']) . ' applied.' : e($applied['error']); }
                ?></span>
            </div>

            <p class="field-note">You'll choose Mobile Money (MTN, Telecel, AT) or card on Paystack's secure page. Casely never sees your card or MoMo PIN.</p>
            <button type="submit" class="btn btn-primary btn-block">Pay <span data-total><?php echo ghs($subtotal - $discount + $deliveryFee); ?></span> with MoMo or card</button>
        </form>

        <aside class="summary-card">
            <?php foreach ($items as $item): ?>
                <div class="summary-row small">
                    <span><?php echo (int) $item['qty']; ?> × <?php echo $item['is_custom'] ? 'Custom case' : e($item['item_name']); ?><br><span class="muted-on-dark"><?php echo e($item['model_name'] . ' · ' . $item['case_type']); ?></span></span>
                    <span><?php echo ghs($item['line_total']); ?></span>
                </div>
            <?php endforeach; ?>
            <div class="summary-row" data-discount-row <?php echo $discount ? '' : 'hidden'; ?>><span>Discount<span data-discount-code><?php echo $discount ? ' · ' . e($applied['code']) : ''; ?></span></span><span data-discount-amount><?php echo $discount ? '−' . ghs($discount) : ''; ?></span></div>
            <div class="summary-row"><span>Delivery<span data-delivery-zone><?php echo $current ? ' · ' . e($current['option_name']) : ''; ?></span></span><span data-delivery-fee><?php echo ghs($deliveryFee); ?></span></div>
            <div class="summary-row summary-total"><span>Total</span><span data-total><?php echo ghs($subtotal - $discount + $deliveryFee); ?></span></div>
            <p class="summary-note">Payments secured by Paystack</p>
        </aside>
    </div>
</div>

<?php require_once __DIR__ . '/layout/footer.php'; ?>
