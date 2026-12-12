<?php
/*
 * What this file does: Admin: the email list with export.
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

$page_title = 'Email list';
$admin_page = 'subscribers';
require_once __DIR__ . '/../layout/header.php';
require_once __DIR__ . '/../../controllers/SubscriberController.php';

$subCtrl = new SubscriberController();
$total = $subCtrl->countSubscribed();
$perPage = 50;
$pages = max(1, (int) ceil($total / $perPage));
$page = min($pages, max(1, (int) ($_GET['page'] ?? 1)));
$subscribers = $subCtrl->getSubscribed($perPage, ($page - 1) * $perPage);
?>

<div class="container page">
    <h1 class="display-md">Email list</h1>
    <?php include __DIR__ . '/admin_nav.php'; ?>

    <div class="section-head">
        <p class="muted"><?php echo $total === 1 ? '1 person has' : number_format($total) . ' people have'; ?> signed up for new drops and offers from the footer of the shop.</p>
        <?php if ($total): ?>
            <a href="<?php echo $ROOT_DIR; ?>/actions/export_subscribers_action.php" class="btn btn-dark btn-sm" download>Download list (CSV)</a>
        <?php endif; ?>
    </div>
    <p class="muted small">Import the CSV into Brevo, Mailchimp or Gmail to email everyone. If someone asks to leave the list, remove them here.</p>

    <?php if (!$subscribers): ?>
        <p class="muted section">No one has signed up yet. The sign-up form is in the footer of every shop page.</p>
    <?php else: ?>
        <div class="table-wrap subscriber-table" tabindex="0" role="region" aria-label="Email list">
            <table class="table">
                <thead><tr><th scope="col">Email</th><th scope="col" class="subscriber-date">Signed up</th><th scope="col"><span class="visually-hidden">Actions</span></th></tr></thead>
                <tbody>
                <?php foreach ($subscribers as $s): ?>
                    <tr>
                        <?php $signedUp = date('j M Y', strtotime($s['created_at'])); ?>
                        <td class="subscriber-email"><?php echo e($s['email']); ?><span class="subscriber-date-inline muted small">Signed up <?php echo $signedUp; ?></span></td>
                        <td class="subscriber-date"><?php echo $signedUp; ?></td>
                        <td>
                            <form action="<?php echo $ROOT_DIR; ?>/actions/unsubscribe_action.php" method="POST" data-keep-place class="inline-form"
                                  data-confirm-title="Remove <?php echo e($s['email']); ?> from the email list?" data-confirm-body="They won't be in the next download. They can sign up again from the shop." data-confirm-yes="Remove" data-confirm-no="Keep">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="subscriber_id" value="<?php echo (int) $s['subscriber_id']; ?>">
                                <button type="submit" class="btn btn-outline btn-xs">Remove<span class="visually-hidden"> <?php echo e($s['email']); ?></span></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php
        $pageUrl = fn($n) => 'subscribers.php' . ($n > 1 ? '?page=' . $n : '');
        include __DIR__ . '/../layout/pagination.php';
        ?>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
