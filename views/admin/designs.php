<?php
/*
 * What this file does: Admin: approve or reject custom designs before printing, and follow up
 *   on rejected ones (contact the customer, new design or refund).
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

$page_title = 'Custom designs';
$admin_page = 'designs';
require_once __DIR__ . '/../layout/header.php';
require_once __DIR__ . '/../../controllers/CustomDesignController.php';

$status = in_array($_GET['status'] ?? '', ['pending', 'approved', 'rejected'], true) ? $_GET['status'] : 'pending';
$designCtrl = new CustomDesignController();
$designs = $designCtrl->getDesignsForReview($status);
$followUps = $designCtrl->countFollowUps();

// Rejected: the ones still needing the team come first.
$followUpOrder = ['refund_due' => 0, 'waiting' => 1, 'refunded' => 2, 'replaced' => 3];
if ($status === 'rejected') {
    $rank = fn($d) => $followUpOrder[$d['follow_up'] ?? 'waiting'] ?? 1;
    usort($designs, fn($a, $b) => $rank($a) <=> $rank($b));
}
$followUpLabels = [
    'waiting' => ['Waiting for the customer', 'pending'],
    'refund_due' => ['Refund to send', 'rejected'],
    'refunded' => ['Refunded', 'cancelled'],
    'replaced' => ['New design approved', 'approved'],
];
?>

<div class="container page">
    <h1 class="display-md">Custom designs</h1>
    <?php include __DIR__ . '/admin_nav.php'; ?>
    <p class="muted">Designs from paid orders. Check each one for copyrighted characters, logos, offensive content and print quality before printing.</p>

    <nav class="chip-row" aria-label="Filter designs">
        <?php foreach (['pending' => 'Waiting', 'approved' => 'Approved', 'rejected' => 'Rejected'] as $key => $label): ?>
            <a href="designs.php?status=<?php echo $key; ?>" class="chip <?php echo $status === $key ? 'is-on' : ''; ?>"><?php echo $label; ?><?php if ($key === 'rejected' && $followUps): ?> · <?php echo $followUps; ?> to follow up<?php endif; ?></a>
        <?php endforeach; ?>
    </nav>

    <?php if (!$designs): ?>
        <p class="muted section"><?php echo [
            'pending' => 'No designs waiting. New ones appear here once a customer pays for a custom case.',
            'approved' => 'No approved designs yet.',
            'rejected' => 'No rejected designs.',
        ][$status] ?? 'No designs here.'; ?></p>
    <?php else: ?>
        <div class="review-grid section">
            <?php foreach ($designs as $d):
                $img = $ROOT_DIR . '/actions/design_image_action.php?id=' . (int) $d['design_id'];
                $sources = CustomDesignController::sourceList($d);
            ?>
                <article class="review-card" id="design-<?php echo (int) $d['design_id']; ?>">
                    <div class="design-files<?php echo $sources ? '' : ' is-single'; ?>">
                        <figure class="design-file">
                            <img src="<?php echo $ROOT_DIR; ?>/actions/design_image_action.php?id=<?php echo (int) $d['design_id']; ?>" alt="Custom design #<?php echo (int) $d['design_id']; ?>, as printed on the case" loading="lazy">
                            <figcaption>On the case<a href="<?php echo $ROOT_DIR; ?>/actions/design_image_action.php?id=<?php echo (int) $d['design_id']; ?>&amp;download=1" class="btn btn-outline btn-xs">Download<span class="visually-hidden"> print file for design <?php echo (int) $d['design_id']; ?></span></a></figcaption>
                        </figure>
                        <?php if ($sources): ?>
                            <figure class="design-file">
                                <img src="<?php echo $ROOT_DIR; ?>/actions/design_image_action.php?id=<?php echo (int) $d['design_id']; ?>&amp;source=1" alt="Customer's original photo for design #<?php echo (int) $d['design_id']; ?>" loading="lazy" class="is-original">
                                <figcaption><?php echo count($sources) > 1 ? 'Photo 1 of ' . count($sources) : 'Original photo'; ?><a href="<?php echo $ROOT_DIR; ?>/actions/design_image_action.php?id=<?php echo (int) $d['design_id']; ?>&amp;source=1&amp;download=1" class="btn btn-outline btn-xs">Download<span class="visually-hidden"> original photo for design <?php echo (int) $d['design_id']; ?></span></a></figcaption>
                            </figure>
                        <?php endif; ?>
                    </div>
                    <?php if (count($sources) > 1): ?>
                        <div class="design-originals">
                            <p class="small strong">All <?php echo count($sources); ?> original photos <span class="muted">· select one to download it</span></p>
                            <ul>
                                <?php foreach ($sources as $i => $unused): ?>
                                    <li><a href="<?php echo e($img); ?>&amp;source=1&amp;n=<?php echo $i; ?>&amp;download=1">
                                        <img src="<?php echo e($img); ?>&amp;source=1&amp;n=<?php echo $i; ?>" alt="Download original photo <?php echo $i + 1; ?> of design <?php echo (int) $d['design_id']; ?>" loading="lazy">
                                    </a></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>
                    <div>
                        <p class="strong"><?php echo e($d['model_name']); ?> · <?php echo e($d['case_type']); ?></p>
                        <p class="muted small">Order <?php echo e($d['invoice_no']); ?> · <?php echo e($d['customer_name'] ?? 'Guest'); ?></p>
                        <?php if ($d['design_text']): ?><p class="small">Text: “<?php echo e($d['design_text']); ?>”</p><?php endif; ?>
                        <?php if ($d['review_note']): ?><p class="small">Reason: <?php echo e($d['review_note']); ?></p><?php endif; ?>
                    </div>
                    <?php if ($status === 'pending'): ?>
                        <form action="<?php echo $ROOT_DIR; ?>/actions/review_design_action.php" method="POST" data-keep-place class="stack">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="design_id" value="<?php echo (int) $d['design_id']; ?>">
                            <label class="field" style="margin:0">
                                <span>Reason for rejecting (we email this to the customer)</span>
                                <input type="text" name="note" class="input" maxlength="255" placeholder="e.g. It shows a cartoon character we can't print">
                            </label>
                            <div class="inline-form">
                                <button type="submit" name="decision" value="approved" class="btn btn-dark btn-sm">Approve for printing</button>
                                <button type="submit" name="decision" value="rejected" class="btn btn-outline btn-sm">Reject</button>
                            </div>
                        </form>
                    <?php elseif ($status === 'rejected'):
                        $fu = $d['follow_up'] ?? 'waiting';
                        [$fuLabel, $fuClass] = $followUpLabels[$fu] ?? $followUpLabels['waiting'];
                        $first = strtok($d['customer_name'] ?? 'there', ' ');
                        $phone = $d['delivery_phone'] ?: ($d['customer_contact'] ?? '');
                        $wa = CustomDesignController::whatsappNumber($phone);
                        $message = "Hi $first, this is Casely about your order {$d['invoice_no']}. We can't print your design"
                            . ($d['review_note'] ? ' because: ' . $d['review_note'] : '') . '. Could you send us a new photo or design? If you\'d rather not, we can refund this case.';
                    ?>
                        <div class="follow-up stack">
                            <p><span class="status status-<?php echo $fuClass; ?>"><?php echo $fuLabel; ?></span></p>
                            <p class="small">Contact <?php echo e($d['customer_name'] ?? 'the customer'); ?>:
                                <?php echo $phone ? e($phone) : ''; ?><?php echo $phone && !empty($d['customer_email']) ? ' · ' : ''; ?><?php echo e($d['customer_email'] ?? ''); ?></p>
                            <div class="inline-form">
                                <?php if ($wa): ?>
                                    <a href="https://wa.me/<?php echo $wa; ?>?text=<?php echo rawurlencode($message); ?>" class="btn btn-outline btn-sm" target="_blank" rel="noopener">WhatsApp<span class="visually-hidden"> <?php echo e($d['customer_name'] ?? 'the customer'); ?> (opens WhatsApp)</span></a>
                                <?php endif; ?>
                                <?php if (!empty($d['customer_email'])): ?>
                                    <a href="mailto:<?php echo e($d['customer_email']); ?>?subject=<?php echo rawurlencode('Your Casely design for order ' . $d['invoice_no']); ?>&amp;body=<?php echo rawurlencode($message); ?>" class="btn btn-outline btn-sm">Email<span class="visually-hidden"> <?php echo e($d['customer_name'] ?? 'the customer'); ?></span></a>
                                <?php endif; ?>
                            </div>

                            <?php if ($fu === 'waiting' || $fu === 'refund_due'): ?>
                                <form action="<?php echo $ROOT_DIR; ?>/actions/design_follow_up_action.php" method="POST" enctype="multipart/form-data" class="stack" data-pending="Uploading…">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="design_id" value="<?php echo (int) $d['design_id']; ?>">
                                    <input type="hidden" name="step" value="replace">
                                    <label class="field" style="margin:0">
                                        <span>Got a new design from them?</span>
                                        <input type="file" name="new_design" class="input" accept="image/png,image/jpeg" required data-msg-missing="Choose the new design file first.">
                                    </label>
                                    <p class="field-note">PNG or JPG. It replaces the print file and is approved for printing.</p>
                                    <div><button type="submit" class="btn btn-dark btn-sm">Upload and approve</button></div>
                                </form>
                                <div class="inline-form">
                                    <?php
                                    $steps = $fu === 'waiting'
                                        ? ['refund_due' => ['Customer wants a refund', '']]
                                        : ['refunded' => ['Refund sent', ' data-confirm-title="Mark order ' . e($d['invoice_no']) . ' as refunded?" data-confirm-body="Only do this once the money has been sent to the customer." data-confirm-yes="Mark refunded" data-confirm-no="Not yet"'],
                                           'waiting' => ['Back to waiting', '']];
                                    foreach ($steps as $step => [$label, $confirm]): ?>
                                        <form action="<?php echo $ROOT_DIR; ?>/actions/design_follow_up_action.php" method="POST"<?php echo $confirm; ?>>
                                            <?php echo csrf_field(); ?>
                                            <input type="hidden" name="design_id" value="<?php echo (int) $d['design_id']; ?>">
                                            <input type="hidden" name="step" value="<?php echo $step; ?>">
                                            <button type="submit" class="btn btn-outline btn-sm"><?php echo $label; ?></button>
                                        </form>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
