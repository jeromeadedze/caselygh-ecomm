<?php
/*
 * What this file does: Customer account: details, orders with tracking, drafts and community posts.
 *
 * AI Contribution: 80%
 * Independent Contribution: 20%
 *
 * AI-assisted sections:
 * - The Account settings section: details, password, email and email-list forms.
 * - Writing the page from my instructions.
 *
 * Independently developed:
 * - Deciding what it should do and how it should behave.
 * - Reviewing, testing in the browser and on my phone, and getting problems fixed.
 */
require_once __DIR__ . '/../core/core.php';
require_login();
$page_title = 'My account';
require_once __DIR__ . '/layout/header.php';
require_once __DIR__ . '/../controllers/OrderController.php';
require_once __DIR__ . '/../controllers/CommunityController.php';
require_once __DIR__ . '/../controllers/DraftController.php';
require_once __DIR__ . '/../controllers/CustomerController.php';
require_once __DIR__ . '/../controllers/SubscriberController.php';

$orderCtrl = new OrderController();
$orders = $orderCtrl->getOrdersByCustomer(get_user_id());
$communityCtrl = new CommunityController();
$posts = $communityCtrl->getPostsByCustomer(get_user_id());
$rewardCodes = $communityCtrl->getUsableRewardCodes(get_user_id());
$drafts = (new DraftController())->getDrafts(get_user_id());
$me = (new CustomerController())->getCustomerById(get_user_id());
$onList = (new SubscriberController())->isSubscribed($me['customer_email']);
?>

<div class="container container-narrow page">
    <div class="section-head">
        <div>
            <p class="script script-lg">Hi, <?php echo e(strtok($_SESSION['customer_name'], ' ')); ?></p>
            <h1 class="display-md">My account</h1>
        </div>
        <div class="button-row account-actions">
            <a href="#settings" class="btn btn-outline btn-sm">Account settings</a>
            <a href="<?php echo $ROOT_DIR; ?>/logout.php" class="btn btn-outline btn-sm">Log out</a>
        </div>
    </div>

    <?php if ($rewardCodes): ?>
        <div class="notice notice-pink">
            <strong>Your discount <?php echo count($rewardCodes) === 1 ? 'code' : 'codes'; ?>, thanks for sharing your photo:</strong>
            <?php foreach ($rewardCodes as $r): ?>
                <span class="reward-code"><code class="code-chip"><?php echo e($r['code']); ?></code>
                    <span class="small"><?php echo rtrim(rtrim(number_format($r['value'], 2), '0'), '.'); ?>% off your cases<?php echo $r['ends_on'] ? ', until ' . date('j M Y', strtotime($r['ends_on'])) : ''; ?></span></span>
            <?php endforeach; ?>
            <span class="small">Enter it at checkout. Each code works once.</span>
        </div>
    <?php endif; ?>

    <section class="section">
        <h2 class="section-title">My orders</h2>
        <?php if (!$orders): ?>
            <div class="soft-panel empty-state">
                <p class="muted">No orders yet.</p>
                <a href="<?php echo $ROOT_DIR; ?>/views/shop.php" class="btn btn-primary">Find a case</a>
            </div>
        <?php else: ?>
            <div class="table-wrap" tabindex="0" role="region" aria-label="My orders table">
                <table class="table">
                    <thead><tr><th scope="col">Order</th><th scope="col">Date</th><th scope="col">Items</th><th scope="col">Total</th><th scope="col">Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($orders as $o): ?>
                        <tr>
                            <td><a href="<?php echo $ROOT_DIR; ?>/views/order_confirmation.php?order=<?php echo (int) $o['order_id']; ?>" class="text-link"><?php echo e($o['invoice_no']); ?></a></td>
                            <td><?php echo date('j M Y', strtotime($o['order_date'])); ?></td>
                            <td><?php echo (int) $o['item_count']; ?></td>
                            <td><?php echo ghs($o['total']); ?></td>
                            <td>
                                <span class="status status-<?php echo e($o['order_status']); ?>"><?php echo order_status_label($o['order_status']); ?></span>
                                <a href="<?php echo e($orderCtrl->trackingUrl($o, $ROOT_DIR)); ?>" class="text-link small">Track<span class="visually-hidden"> order <?php echo e($o['invoice_no']); ?></span></a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section class="section" id="drafts">
        <div class="section-head">
            <h2 class="section-title">Drafts</h2>
            <a href="<?php echo $ROOT_DIR; ?>/views/design.php" class="text-link">Start a new design &rarr;</a>
        </div>
        <?php if (!$drafts): ?>
            <p class="muted">No drafts yet. In the <a href="<?php echo $ROOT_DIR; ?>/views/design.php" class="text-link">custom case studio</a>, press <strong>Save draft</strong> to keep a design and finish it later.</p>
        <?php else: ?>
            <ul class="draft-grid">
                <?php foreach ($drafts as $d): ?>
                    <li class="draft-card">
                        <a href="<?php echo $ROOT_DIR; ?>/views/design.php?draft=<?php echo (int) $d['draft_id']; ?>" class="draft-thumb">
                            <?php if ($d['preview_image']): ?>
                                <img src="<?php echo $ROOT_DIR; ?>/actions/draft_file_action.php?f=<?php echo e($d['preview_image']); ?>" alt="" loading="lazy">
                            <?php endif; ?>
                            <span class="visually-hidden">Continue editing <?php echo e($d['draft_name']); ?></span>
                        </a>
                        <div class="draft-info">
                            <p class="strong draft-name"><?php echo e($d['draft_name']); ?></p>
                            <p class="muted small">Saved <?php echo date('j M Y, H:i', strtotime($d['updated_at'])); ?></p>
                        </div>
                        <div class="draft-actions">
                            <a href="<?php echo $ROOT_DIR; ?>/views/design.php?draft=<?php echo (int) $d['draft_id']; ?>" class="btn btn-dark btn-xs">Continue</a>
                            <form action="<?php echo $ROOT_DIR; ?>/actions/delete_draft_action.php" method="POST" data-keep-place
                                  data-confirm-title="Delete the draft “<?php echo e($d['draft_name']); ?>”?" data-confirm-body="This design and its photos will be deleted. This can't be undone." data-confirm-yes="Delete draft" data-confirm-no="Keep draft">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="draft_id" value="<?php echo (int) $d['draft_id']; ?>">
                                <button type="submit" class="btn btn-outline btn-xs">Delete<span class="visually-hidden"> <?php echo e($d['draft_name']); ?></span></button>
                            </form>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <section class="section">
        <h2 class="section-title">My community posts</h2>
        <?php if (!$posts): ?>
            <p class="muted">You haven't shared a photo yet. <a href="<?php echo $ROOT_DIR; ?>/views/community.php#share" class="text-link">Share your case</a> and earn a discount code.</p>
        <?php else: ?>
            <div class="post-strip">
                <?php foreach ($posts as $post): ?>
                    <figure>
                        <img src="<?php echo $ROOT_DIR; ?>/uploads/public/community/<?php echo e($post['post_image']); ?>" alt="Your community post" loading="lazy">
                        <figcaption><span class="status status-<?php echo e($post['status']); ?>"><?php echo ucfirst($post['status']); ?></span></figcaption>
                    </figure>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <?php
    // A problem the server found (e.g. a wrong current password) is shown under its field,
    // with what the customer typed kept. Passwords are never kept.
    $accErr = $_SESSION['account_error'] ?? null;
    unset($_SESSION['account_error']);
    $val = function ($form, $field, $saved) use ($accErr) {
        return ($accErr && $accErr['form'] === $form && isset($accErr['old'][$field])) ? $accErr['old'][$field] : $saved;
    };
    // Extra attributes and the note for a field the server flagged.
    $flag = function ($form, $field) use ($accErr) {
        if (!$accErr || $accErr['form'] !== $form || $accErr['field'] !== $field) {
            return ['', ''];
        }
        $id = 'server-error-' . $form;
        return [
            ' aria-invalid="true" autofocus data-server-error="' . $id . '"',
            '<span class="field-error field-error-inline" id="' . $id . '" aria-hidden="true">' . e($accErr['message']) . '</span>',
        ];
    };
    $describe = function ($form, $field, $hint = '') use ($accErr) {
        $ids = trim($hint . (($accErr && $accErr['form'] === $form && $accErr['field'] === $field) ? ' server-error-' . $form : ''));
        return $ids ? ' aria-describedby="' . $ids . '"' : '';
    };
    $letters = '.*\p{L}.*';
    ?>
    <section class="section" id="settings">
        <h2 class="section-title">Account settings</h2>
        <div class="settings-grid">
            <form action="<?php echo $ROOT_DIR; ?>/actions/update_account_action.php" method="POST" class="form-card" id="settings-details" data-pending="Saving…">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="form" value="details">
                <h3 class="section-title-sm">Your details</h3>
                <label class="field">
                    <span>Full name</span>
                    <?php [$a, $n] = $flag('details', 'customer_name'); ?>
                    <input type="text" name="customer_name" class="input" required maxlength="100" pattern="<?php echo $letters; ?>" data-msg-pattern="Use letters in your name." data-msg-missing="Enter your full name." autocomplete="name" value="<?php echo e($val('details', 'customer_name', $me['customer_name'])); ?>"<?php echo $a . $describe('details', 'customer_name'); ?>>
                    <?php echo $n; ?>
                </label>
                <label class="field">
                    <span>Phone number</span>
                    <?php [$a, $n] = $flag('details', 'customer_contact'); ?>
                    <input type="tel" name="customer_contact" class="input" required maxlength="20" data-rule="phone" data-msg-missing="Enter your phone number." autocomplete="tel" inputmode="tel" placeholder="024 123 4567" value="<?php echo e($val('details', 'customer_contact', $me['customer_contact'])); ?>"<?php echo $a . $describe('details', 'customer_contact'); ?>>
                    <?php echo $n; ?>
                </label>
                <label class="field">
                    <span>Town or city</span>
                    <?php [$a, $n] = $flag('details', 'customer_city'); ?>
                    <input type="text" name="customer_city" class="input" required maxlength="60" pattern="<?php echo $letters; ?>" data-msg-pattern="Use letters in your town or city." data-msg-missing="Enter your town or city." autocomplete="address-level2" value="<?php echo e($val('details', 'customer_city', $me['customer_city'])); ?>"<?php echo $a . $describe('details', 'customer_city'); ?>>
                    <?php echo $n; ?>
                </label>
                <p class="field-note">We fill these in for you at checkout.</p>
                <button type="submit" class="btn btn-primary">Save details</button>
            </form>

            <form action="<?php echo $ROOT_DIR; ?>/actions/update_account_action.php" method="POST" class="form-card" id="settings-password" data-pending="Saving…">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="form" value="password">
                <h3 class="section-title-sm">Change password</h3>
                <label class="field">
                    <span>Current password</span>
                    <?php [$a, $n] = $flag('password', 'current_pass'); ?>
                    <input type="password" name="current_pass" class="input" required data-msg-missing="Enter your current password." autocomplete="current-password"<?php echo $a . $describe('password', 'current_pass'); ?>>
                    <?php echo $n; ?>
                </label>
                <label class="field">
                    <span>New password</span>
                    <?php [$a, $n] = $flag('password', 'customer_pass'); ?>
                    <input type="password" name="customer_pass" class="input" required minlength="8" maxlength="72" data-rule="password" data-differ="current_pass" data-msg-differ="Choose a new password that’s different from your current one." data-msg-missing="Enter a new password." autocomplete="new-password"<?php echo $a . $describe('password', 'customer_pass', 'new-pass-hint'); ?>>
                    <?php echo $n; ?>
                </label>
                <p class="field-note" id="new-pass-hint">At least 8 characters, with a letter and a number.</p>
                <label class="field">
                    <span>Confirm new password</span>
                    <?php [$a, $n] = $flag('password', 'confirm_pass'); ?>
                    <input type="password" name="confirm_pass" class="input" required maxlength="72" data-match="customer_pass" data-msg-missing="Type your new password again." data-msg-match="The two passwords don’t match." autocomplete="new-password"<?php echo $a . $describe('password', 'confirm_pass'); ?>>
                    <?php echo $n; ?>
                </label>
                <button type="submit" class="btn btn-primary">Change password</button>
                <p class="muted small">Forgot your current password? <a href="<?php echo $ROOT_DIR; ?>/views/forgot_password.php" class="text-link">Get a reset link by email</a></p>
            </form>

            <form action="<?php echo $ROOT_DIR; ?>/actions/update_account_action.php" method="POST" class="form-card" id="settings-email" data-pending="Saving…">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="form" value="email">
                <h3 class="section-title-sm">Email address</h3>
                <p class="muted small">You log in with <strong><?php echo e($me['customer_email']); ?></strong>. Receipts and order updates go here.</p>
                <label class="field">
                    <span>New email</span>
                    <?php [$a, $n] = $flag('email', 'customer_email'); ?>
                    <input type="email" name="customer_email" class="input" required maxlength="100" pattern="[^@\s]+@[^@\s]+\.[^@\s]+" data-msg-pattern="Enter an email address like name@example.com." data-not-value="<?php echo e($me['customer_email']); ?>" data-msg-not-value="That’s already your email address." data-msg-missing="Enter your new email address." autocomplete="email" placeholder="name@example.com" value="<?php echo e($val('email', 'customer_email', '')); ?>"<?php echo $a . $describe('email', 'customer_email'); ?>>
                    <?php echo $n; ?>
                </label>
                <label class="field">
                    <span>Current password</span>
                    <?php [$a, $n] = $flag('email', 'current_pass'); ?>
                    <input type="password" name="current_pass" class="input" required data-msg-missing="Enter your current password." autocomplete="current-password"<?php echo $a . $describe('email', 'current_pass'); ?>>
                    <?php echo $n; ?>
                </label>
                <button type="submit" class="btn btn-primary">Change email</button>
            </form>

            <form action="<?php echo $ROOT_DIR; ?>/actions/update_account_action.php" method="POST" class="form-card" id="settings-newsletter" data-pending="Saving…">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="form" value="newsletter">
                <h3 class="section-title-sm">Emails from Casely</h3>
                <label class="check-row">
                    <input type="checkbox" name="subscribe" value="1" <?php echo $onList ? 'checked' : ''; ?>>
                    <span>Send me new designs and offers</span>
                </label>
                <p class="field-note">You'll always get receipts and order updates, whatever you choose here.</p>
                <button type="submit" class="btn btn-outline">Save choice</button>
            </form>
        </div>
    </section>
</div>

<?php require_once __DIR__ . '/layout/footer.php'; ?>
