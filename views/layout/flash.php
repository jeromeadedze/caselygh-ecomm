<?php
/*
 * What this file does: Shows one-time success, warning and error messages (toasts) set by actions.
 *
 * AI Contribution: 25%
 * Independent Contribution: 75%
 *
 * AI-assisted sections:
 * - The fade-out when a toast is dismissed.
 *
 * Independently developed:
 * - My lab work: the toast messages.
 * - Reviewing and testing every later change.
 */
// Toast messages set by actions via $_SESSION['success'|'warning'|'error'].
// Shown once, then removed from the session.
$ROOT_DIR = $ROOT_DIR ?? root_dir();
$flashes = [];
foreach (['success', 'warning', 'error'] as $type) {
    if (!empty($_SESSION[$type])) {
        $flashes[$type] = $_SESSION[$type];
        unset($_SESSION[$type]);
    }
}
?>
<?php if ($flashes): ?>
    <div class="toast-stack" aria-live="polite">
        <script>
        // Fade a toast up and out, then remove it (with reduced motion it only fades).
        window.caselyDismissToast = window.caselyDismissToast || function (t) {
            if (!t || t.classList.contains('is-leaving')) return;
            t.classList.add('is-leaving');
            setTimeout(function () { t.remove(); }, 200);
        };
        </script>
        <?php foreach ($flashes as $type => $message): ?>
            <div class="toast toast-<?php echo $type; ?>" role="<?php echo $type === 'error' ? 'alert' : 'status'; ?>">
                <p><?php echo e($message); ?></p>
                <?php if ($type === 'success' && stripos($message, 'cart') !== false): ?>
                    <a href="<?php echo $ROOT_DIR; ?>/views/cart.php" class="toast-link">View cart</a>
                <?php endif; ?>
                <button type="button" class="toast-close" aria-label="Dismiss message" onclick="window.caselyDismissToast ? caselyDismissToast(this.parentElement) : this.parentElement.remove()">&times;</button>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
