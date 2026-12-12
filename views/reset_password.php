<?php
/*
 * What this file does: Page the reset email links to: checks the link and lets the customer choose a
 *   new password.
 *
 * AI Contribution: 80%
 * Independent Contribution: 20%
 *
 * AI-assisted sections:
 * - Writing it from my instructions.
 *
 * Independently developed:
 * - Deciding what it should do and how it should behave.
 * - Reviewing, testing it, and getting problems fixed.
 */
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/CustomerController.php';

$token = (string) ($_GET['token'] ?? '');
// Keep the reset link out of the Referer header sent to other sites (fonts, Instagram).
header('Referrer-Policy: no-referrer');
$user = (new CustomerController())->checkResetToken($token);
$page_title = 'Choose a new password';
require_once __DIR__ . '/layout/header.php';
?>

<div class="container auth-page">
    <?php if (!$user): ?>
        <div class="form-card auth-card">
            <h1 class="display-md">This link has expired</h1>
            <p>Reset links work for 1 hour and only once. Ask for a new one and use the latest email.</p>
            <a href="<?php echo $ROOT_DIR; ?>/views/forgot_password.php" class="btn btn-primary btn-block">Send a new link</a>
        </div>
    <?php else: ?>
        <form action="<?php echo $ROOT_DIR; ?>/actions/reset_password_action.php" method="POST" class="form-card auth-card" data-pending="Saving…">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="token" value="<?php echo e($token); ?>">
            <p class="script script-lg">Almost done</p>
            <h1 class="display-md">Choose a new password</h1>
            <p class="muted">For <?php echo e($user['customer_email']); ?></p>
            <label class="field">
                <span>New password</span>
                <input type="password" name="customer_pass" class="input" required minlength="8" data-rule="password" autocomplete="new-password" aria-describedby="pass-hint">
            </label>
            <p class="field-note" id="pass-hint">At least 8 characters, with a letter and a number.</p>
            <label class="field">
                <span>Confirm new password</span>
                <input type="password" name="confirm_pass" class="input" required data-match="customer_pass" data-msg-missing="Type your password again." data-msg-match="The two passwords don’t match." autocomplete="new-password">
            </label>
            <button type="submit" class="btn btn-primary btn-block">Save new password</button>
        </form>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/layout/footer.php'; ?>
