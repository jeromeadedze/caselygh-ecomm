<?php
/*
 * What this file does: "Forgot your password?" page: the customer enters their email to get a reset link.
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
$page_title = 'Reset your password';
require_once __DIR__ . '/layout/header.php';
$sentTo = $_SESSION['reset_sent'] ?? null;
unset($_SESSION['reset_sent']);
?>

<div class="container auth-page">
    <?php if ($sentTo): ?>
        <div class="form-card auth-card">
            <p class="script script-lg">Check your inbox</p>
            <h1 class="display-md">Email on its way</h1>
            <p>If <strong><?php echo e($sentTo); ?></strong> has a Casely account, we've sent it a link to reset your password. The link works for 1 hour.</p>
            <p class="muted small">Nothing there after a few minutes? Check your spam folder, or <a href="<?php echo $ROOT_DIR; ?>/views/forgot_password.php" class="text-link">try again</a>.</p>
            <a href="<?php echo $ROOT_DIR; ?>/views/login.php" class="btn btn-outline btn-block">Back to log in</a>
        </div>
    <?php else: ?>
        <form action="<?php echo $ROOT_DIR; ?>/actions/forgot_password_action.php" method="POST" class="form-card auth-card" data-pending="Sending…">
            <?php echo csrf_field(); ?>
            <p class="script script-lg">It happens</p>
            <h1 class="display-md">Reset your password</h1>
            <p class="muted">Enter the email you use for Casely and we'll send you a link to choose a new password.</p>
            <label class="field">
                <span>Email</span>
                <input type="email" name="customer_email" class="input" required maxlength="100" autocomplete="email" placeholder="name@example.com" value="<?php echo e($_SESSION['customer_email'] ?? ''); ?>">
            </label>
            <button type="submit" class="btn btn-primary btn-block">Send reset link</button>
            <p class="muted small center">Remembered it? <a href="<?php echo $ROOT_DIR; ?>/views/login.php" class="text-link">Log in</a></p>
        </form>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/layout/footer.php'; ?>
