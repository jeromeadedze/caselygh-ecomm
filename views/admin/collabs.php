<?php
/*
 * What this file does: Admin: collab requests by status.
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

$page_title = 'Collab requests';
$admin_page = 'collabs';
require_once __DIR__ . '/../layout/header.php';
require_once __DIR__ . '/../../controllers/CollabController.php';

$status = isset(CollabController::STATUSES[$_GET['status'] ?? '']) ? $_GET['status'] : 'new';
$collabCtrl = new CollabController();
$perPage = 25;
$pages = max(1, (int) ceil($collabCtrl->countByStatus($status) / $perPage));
$page = min($pages, max(1, (int) ($_GET['page'] ?? 1)));
$requests = $collabCtrl->getByStatus($status, $perPage, ($page - 1) * $perPage);
// Buttons offered for each tab: the status a request moves to, and the button label.
$moves = [
    'new' => ['replied' => 'Mark as replied', 'archived' => 'Archive'],
    'replied' => ['archived' => 'Archive', 'new' => 'Move back to New'],
    'archived' => ['new' => 'Move back to New'],
][$status];
?>

<div class="container page">
    <h1 class="display-md">Collab requests</h1>
    <?php include __DIR__ . '/admin_nav.php'; ?>
    <p class="muted">Brands and creators send these from the “Let's collab” form on the Community page. Reply to them on Instagram, WhatsApp or email, then mark them as replied.</p>

    <nav class="chip-row" aria-label="Filter collab requests">
        <?php foreach (CollabController::STATUSES as $key => $label): ?>
            <a href="collabs.php?status=<?php echo $key; ?>" class="chip <?php echo $status === $key ? 'is-on' : ''; ?>" <?php echo $status === $key ? 'aria-current="page"' : ''; ?>><?php echo $label; ?></a>
        <?php endforeach; ?>
    </nav>

    <?php if (!$requests): ?>
        <p class="muted section"><?php echo [
            'new' => 'No new requests. They arrive from the “Let\'s collab” form on the Community page.',
            'replied' => 'No replied requests yet.',
            'archived' => 'No archived requests.',
        ][$status]; ?></p>
    <?php else: ?>
        <div class="collab-inbox">
            <?php foreach ($requests as $r): $contactLink = CollabController::contactLink($r['contact']); ?>
                <article class="customer-review collab-request">
                    <div class="collab-request-head">
                        <h2 class="section-title-sm"><?php echo e($r['name']); ?></h2>
                        <p class="muted small"><?php echo date('j M Y, H:i', strtotime($r['created_at'])); ?></p>
                    </div>
                    <p class="collab-request-contact small">
                        <?php if ($contactLink): ?>
                            <a href="<?php echo e($contactLink); ?>" class="text-link" <?php echo str_starts_with($contactLink, 'https://') ? 'target="_blank" rel="noopener"' : ''; ?>><?php echo e($r['contact']); ?><?php if (str_starts_with($contactLink, 'https://wa.me/')): ?> (WhatsApp)<span class="visually-hidden">, opens in a new tab</span><?php endif; ?></a>
                        <?php else: ?>
                            <?php echo e($r['contact']); ?>
                        <?php endif; ?>
                        <?php if ($r['instagram']): ?>
                            · <a href="https://instagram.com/<?php echo e(rawurlencode($r['instagram'])); ?>" class="text-link" target="_blank" rel="noopener">@<?php echo e($r['instagram']); ?><span class="visually-hidden"> on Instagram (opens in a new tab)</span></a>
                        <?php endif; ?>
                    </p>
                    <p class="collab-request-idea"><?php echo nl2br(e($r['idea'])); ?></p>
                    <form action="<?php echo $ROOT_DIR; ?>/actions/update_collab_action.php" method="POST" data-keep-place class="inline-form">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="request_id" value="<?php echo (int) $r['request_id']; ?>">
                        <?php $first = true; foreach ($moves as $to => $label): ?>
                            <button type="submit" name="status" value="<?php echo $to; ?>" class="btn <?php echo $first ? 'btn-dark' : 'btn-outline'; ?> btn-sm"><?php echo $label; ?><span class="visually-hidden">: <?php echo e($r['name']); ?></span></button>
                        <?php $first = false; endforeach; ?>
                    </form>
                </article>
            <?php endforeach; ?>
        </div>
        <?php
        $pageUrl = fn($n) => 'collabs.php?' . http_build_query(array_filter(['status' => $status === 'new' ? '' : $status, 'page' => $n > 1 ? $n : '']));
        include __DIR__ . '/../layout/pagination.php';
        ?>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
