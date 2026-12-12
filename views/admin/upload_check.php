<?php
/*
 * What this file does: Admin tool: tests whether each upload folder on the server can save photos.
 *
 * AI Contribution: 80%
 * Independent Contribution: 20%
 *
 * AI-assisted sections:
 * - Writing the check from my instructions.
 *
 * Independently developed:
 * - Deciding what it should do and how it should behave.
 * - I used it to fix folder permissions on the school server.
 */
// Photo folder check: tests whether the web server can save photos in each upload folder,
// so a "Unable to save your photo" error can be traced to the exact folder and cause.
// Admin only. It writes one tiny test file per folder and deletes it straight away.
define('ROOT_DIR', '../..');
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../functions/upload_functions.php';
require_admin();

$page_title = 'Photo folder check';
$admin_page = 'upload_check';

$base = realpath(__DIR__ . '/../..');
$folders = [
    'uploads/private/designs' => 'Custom cases added to the cart',
    'uploads/private/sources' => "Customers' original photos",
    'uploads/private/drafts' => 'Saved drafts',
    'uploads/public/community' => 'Community photos',
    'images/products' => 'Product photos added in admin',
];

// Who PHP runs as on this server, when the server says.
$phpUser = 'unknown';
if (function_exists('posix_geteuid') && function_exists('posix_getpwuid')) {
    $pw = posix_getpwuid(posix_geteuid());
    $phpUser = $pw['name'] ?? (string) posix_geteuid();
}
$ownerName = function ($path) {
    $uid = @fileowner($path);
    if ($uid === false) return '?';
    if (function_exists('posix_getpwuid')) {
        $pw = posix_getpwuid($uid);
        if ($pw) return $pw['name'];
    }
    return (string) $uid;
};

$rows = [];
foreach ($folders as $rel => $use) {
    $path = $base . '/' . $rel;
    $row = ['folder' => $rel, 'use' => $use, 'exists' => is_dir($path), 'perms' => '', 'owner' => '', 'write' => false, 'detail' => ''];
    if ($row['exists']) {
        $row['perms'] = substr(sprintf('%o', fileperms($path)), -3);
        $row['owner'] = $ownerName($path);
        // A real write, not just is_writable(): permissions, SELinux and disk quotas all show up here.
        $test = $path . '/.casely-check-' . bin2hex(random_bytes(4));
        error_clear_last();
        $ok = @file_put_contents($test, 'ok') === 2;
        if ($ok) {
            @unlink($test);
        } else {
            $row['detail'] = error_get_last()['message'] ?? '';
        }
        $row['write'] = $ok;
    }
    $rows[] = $row;
}

// A real photo upload, end to end, if the admin sends one.
$uploadResult = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $saved = save_uploaded_image($_FILES['photo'] ?? null, PRIVATE_UPLOAD_DIR . '/designs');
    if ($saved['success']) {
        @unlink(PRIVATE_UPLOAD_DIR . '/designs/' . $saved['filename']);
        $uploadResult = ['ok' => true, 'text' => 'The photo uploaded and saved. Photo saving works.'];
    } else {
        $uploadResult = ['ok' => false, 'text' => $saved['error']];
    }
}

$tmpDir = ini_get('upload_tmp_dir') ?: sys_get_temp_dir();
$freeBytes = @disk_free_space($base . '/uploads');
$settings = [
    'PHP runs as' => $phpUser,
    'Uploads allowed' => ini_get('file_uploads') ? 'Yes' : 'No',
    'Largest file PHP accepts' => ini_get('upload_max_filesize') . ' (form total ' . ini_get('post_max_size') . ')',
    'Temporary upload folder' => $tmpDir . (is_writable($tmpDir) ? ' (writable)' : ' (NOT writable)'),
    'Free disk space' => $freeBytes === false ? 'unknown' : round($freeBytes / 1048576) . ' MB',
    'open_basedir' => ini_get('open_basedir') ?: 'not set',
];
$allOk = !in_array(false, array_column($rows, 'write'), true);

require_once __DIR__ . '/../layout/header.php';
?>
<div class="container page">
    <h1 class="display-md">Photo folder check</h1>
    <?php include __DIR__ . '/admin_nav.php'; ?>
    <p class="muted">Tests whether the website can save photos. Each test writes a tiny file and deletes it straight away.</p>

    <p class="notice" role="status"><?php echo $allOk
        ? 'All folders can be written to. Photo saving should work. If it still fails, use the photo test below.'
        : 'Some folders can’t be written to. Customers can’t save designs until these are fixed. See “How to fix” below.'; ?></p>

    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Folder</th><th>Used for</th><th>Exists</th><th>Permissions</th><th>Owner</th><th>Can save</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><code><?php echo e($r['folder']); ?></code></td>
                    <td><?php echo e($r['use']); ?></td>
                    <td><?php echo $r['exists'] ? 'Yes' : '<strong>Missing</strong>'; ?></td>
                    <td><?php echo e($r['perms'] ?: '–'); ?></td>
                    <td><?php echo e($r['owner'] ?: '–'); ?></td>
                    <td><?php echo $r['write'] ? 'Yes' : '<strong>No</strong>' . ($r['detail'] ? '<br><span class="muted small">' . e($r['detail']) . '</span>' : ''); ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <h2 class="section-title-sm" style="margin-top: 2rem;">Server settings</h2>
    <div class="table-wrap">
        <table class="table">
            <tbody>
            <?php foreach ($settings as $k => $v): ?>
                <tr><th scope="row"><?php echo e($k); ?></th><td><code><?php echo e($v); ?></code></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if (!$allOk): ?>
        <h2 class="section-title-sm" style="margin-top: 2rem;">How to fix</h2>
        <ul class="muted">
            <li><strong>Missing:</strong> create the folder on the server.</li>
            <li><strong>Can save: No, Owner is not “<?php echo e($phpUser); ?>”:</strong> set the folder’s permissions to 777 (read, write and open for everyone).</li>
            <li><strong>Permissions already 777 but still No:</strong> the server has an extra lock (SELinux) or your disk space is full. Ask the server admin to let the web server write to this folder.</li>
        </ul>
    <?php endif; ?>

    <h2 class="section-title-sm" style="margin-top: 2rem;">Test a real photo</h2>
    <p class="muted">Uploads a photo the same way the studio does, then deletes it.</p>
    <?php if ($uploadResult): ?>
        <p class="notice" role="status"><strong><?php echo $uploadResult['ok'] ? 'Worked.' : 'Failed.'; ?></strong> <?php echo e($uploadResult['text']); ?></p>
    <?php endif; ?>
    <form method="POST" enctype="multipart/form-data" class="form-card" style="max-width: 32rem;">
        <?php echo csrf_field(); ?>
        <label class="field">Photo (JPG, PNG or WebP)
            <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" class="input" required>
        </label>
        <button type="submit" class="btn btn-dark" style="margin-top: 1rem;">Test upload</button>
    </form>
</div>
<?php require_once __DIR__ . '/../layout/footer.php'; ?>
