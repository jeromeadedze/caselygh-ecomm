<?php
/*
 * What this file does: Login page.
 *
 * AI Contribution: 25%
 * Independent Contribution: 75%
 *
 * AI-assisted sections:
 * - Returning to the studio or photo upload after login, and the 'Logging in' button state.
 *
 * Independently developed:
 * - My lab work: the login form.
 * - Reviewing and testing every later change.
 */
require_once __DIR__ . '/../core/core.php';
// Arriving from the studio's "Save draft": go back to the studio after signing in.
if (($_GET['next'] ?? '') === 'studio') {
    $_SESSION['redirect_after_login'] = '../views/design.php';
}
// Arriving from "Log in to share a photo": go back to the upload form.
if (($_GET['next'] ?? '') === 'share') {
    $_SESSION['redirect_after_login'] = '../views/community.php#share';
}
if (is_logged_in()) {
    redirect(root_dir() . '/views/account.php');
}
$page_title = 'Log in';
require_once __DIR__ . '/layout/header.php';
$oldEmail = $_SESSION['old_email'] ?? '';
unset($_SESSION['old_email']);
?>

<div class="container auth-page">
    <form action="<?php echo $ROOT_DIR; ?>/actions/login_action.php" method="POST" class="form-card auth-card" data-pending="Logging in…">
        <?php echo csrf_field(); ?>
        <p class="script script-lg">Welcome back</p>
        <h1 class="display-md">Log in</h1>
        <label class="field">
            <span>Email</span>
            <input type="email" name="customer_email" class="input" required autocomplete="email" value="<?php echo e($oldEmail); ?>">
        </label>
        <label class="field">
            <span>Password</span>
            <input type="password" name="customer_pass" class="input" required autocomplete="current-password">
        </label>
        <p class="small"><a href="<?php echo $ROOT_DIR; ?>/views/forgot_password.php" class="text-link">Forgot your password?</a></p>
        <button type="submit" class="btn btn-primary btn-block">Log in</button>
        <p class="muted small center">New to Casely? <a href="<?php echo $ROOT_DIR; ?>/views/register.php" class="text-link">Create an account</a></p>
    </form>
</div>

<?php require_once __DIR__ . '/layout/footer.php'; ?>
