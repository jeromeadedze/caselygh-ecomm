<?php
/*
 * What this file does: Shared page footer: links, contact and scripts.
 *
 * AI Contribution: 60%
 * Independent Contribution: 40%
 *
 * AI-assisted sections:
 * - The email list sign-up, its pop-up card and the policy links.
 *
 * Independently developed:
 * - My lab work: the footer layout and links.
 * - Reviewing and testing every later change.
 */
$ROOT_DIR = $ROOT_DIR ?? root_dir();
// Email list sign-up: shown once after signing up, or with the problem to fix.
$signupDone = $_SESSION['signup_done'] ?? null;
$signupError = $_SESSION['signup_error'] ?? null;
$signupOld = $_SESSION['signup_old'] ?? null;
unset($_SESSION['signup_done'], $_SESSION['signup_error'], $_SESSION['signup_old']);

// The small "Join our email list" card (bottom right). Never in admin, on pages where it would
// get in the way of a task, or for a logged-in customer who is already on the list.
// js/main.js decides when it appears: from the second page of a visit, and not again for
// two weeks once closed.
$listNudge = !isset($admin_page) && !is_admin() && !$signupDone
    && !in_array(basename($_SERVER['SCRIPT_NAME'] ?? ''), ['design.php', 'checkout.php', 'login.php', 'register.php', 'order_confirmation.php'], true);
if ($listNudge && is_logged_in()) {
    require_once __DIR__ . '/../../controllers/SubscriberController.php';
    $listNudge = !(new SubscriberController())->isSubscribed($_SESSION['customer_email'] ?? '');
}
?>
    </main>

    <footer class="site-footer">
        <?php if (!isset($admin_page)): ?>
            <div class="container footer-signup" id="footer-signup">
                <div>
                    <h2 class="footer-signup-title">Get new drops first</h2>
                    <p class="muted-on-dark">New designs, restocks and offers by email, now and then. Leave the list any time.</p>
                </div>
                <?php if ($signupDone): ?>
                    <div class="signup-done" role="status" tabindex="-1" data-focus-after>
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                        <p><strong>You're on the list.</strong> We'll email new drops and offers to <span class="signup-done-email"><?php echo e($signupDone); ?></span>.</p>
                    </div>
                <?php else: ?>
                    <form action="<?php echo $ROOT_DIR; ?>/actions/subscribe_action.php" method="POST" class="footer-signup-form" data-pending="Signing up…" data-inline="#footer-signup">
                        <?php echo csrf_field(); ?>
                        <label class="visually-hidden" for="signup-email">Email address</label>
                        <input type="email" name="email" id="signup-email" class="input" maxlength="150" autocomplete="email" required
                               placeholder="you@example.com" value="<?php echo e($signupOld ?? ($_SESSION['customer_email'] ?? '')); ?>"
                               <?php if ($signupError): ?>aria-invalid="true" aria-describedby="signup-error"<?php endif; ?>>
                        <div class="spam-trap" aria-hidden="true">
                            <label>Leave this empty <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
                        </div>
                        <button type="submit" class="btn btn-primary">Sign up</button>
                        <?php if ($signupError): ?><p class="footer-signup-error" id="signup-error"><?php echo e($signupError); ?></p><?php endif; ?>
                    </form>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        <div class="container footer-grid">
            <div>
                <p class="footer-logo"><?php include __DIR__ . '/logo_mark.php'; ?>Casely</p>
                <p class="script footer-tagline">Your case. Your way.</p>
            </div>
            <div class="footer-links">
                <a href="<?php echo $ROOT_DIR; ?>/views/shop.php">Shop all cases</a>
                <a href="<?php echo $ROOT_DIR; ?>/views/design.php">Custom case studio</a>
                <a href="<?php echo $ROOT_DIR; ?>/views/community.php">Casely Community</a>
                <a href="<?php echo $ROOT_DIR; ?>/views/account.php">Track my order</a>
            </div>
            <div class="footer-links">
                <a href="https://www.instagram.com/casely.gh/" target="_blank" rel="noopener" class="footer-ig">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="2" width="20" height="20" rx="5"/><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/></svg>
                    @casely.gh
                </a>
                <p class="muted-on-dark">Pay with MTN MoMo, Telecel Cash, AT Money or card. Secured by Paystack.</p>
                <p class="faint-on-dark">&copy; <?php echo date('Y'); ?> Casely, Accra, Ghana</p>
            </div>
        </div>
        <nav class="container footer-policies" aria-label="Policies">
            <a href="<?php echo $ROOT_DIR; ?>/views/policy.php?page=privacy">Privacy policy</a>
            <a href="<?php echo $ROOT_DIR; ?>/views/policy.php?page=terms">Terms of service</a>
            <a href="<?php echo $ROOT_DIR; ?>/views/policy.php?page=refund">Refund policy</a>
            <a href="<?php echo $ROOT_DIR; ?>/views/policy.php?page=shipping">Shipping policy</a>
        </nav>
    </footer>
    <?php if ($listNudge): ?>
        <aside class="list-nudge" id="list-nudge" aria-labelledby="list-nudge-title" hidden data-list-nudge>
            <button type="button" class="list-nudge-close" data-list-nudge-close aria-label="Close email list sign-up">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
            <div data-list-nudge-body>
                <p class="list-nudge-title" id="list-nudge-title">Join our email list</p>
                <p class="list-nudge-text">Be first to see new drops, restocks and offers. Now and then, never spam.</p>
                <form action="<?php echo $ROOT_DIR; ?>/actions/subscribe_action.php" method="POST" class="list-nudge-form">
                    <?php echo csrf_field(); ?>
                    <label class="visually-hidden" for="list-nudge-email">Email address</label>
                    <input type="email" name="email" id="list-nudge-email" class="input" maxlength="150" autocomplete="email" required
                           placeholder="you@example.com" value="<?php echo e($_SESSION['customer_email'] ?? ''); ?>">
                    <div class="spam-trap" aria-hidden="true">
                        <label>Leave this empty <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm">Join</button>
                </form>
            </div>
            <p class="list-nudge-done" data-list-nudge-done role="status"></p>
        </aside>
    <?php endif; ?>
    <script src="<?php echo $ROOT_DIR; ?>/js/main.js?v=<?php echo filemtime(__DIR__ . '/../../js/main.js'); ?>"></script>
</body>
</html>
