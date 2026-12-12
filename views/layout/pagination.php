<?php
/*
 * What this file does: Previous and next page links.
 *
 * AI Contribution: 80%
 * Independent Contribution: 20%
 *
 * AI-assisted sections:
 * - Writing the snippet from my instructions.
 *
 * Independently developed:
 * - Deciding what it should do and how it should behave.
 * - Reviewing, testing in the browser and on my phone, and getting problems fixed.
 */
// Previous and next links. Expects $page, $pages and $pageUrl (a function from page number to URL).
// Optional $pageAnchor: the id of the list, so the new page opens on it instead of at the top.
if ($pages > 1):
    $anchor = !empty($pageAnchor) ? '#' . $pageAnchor : '';
?>
<nav class="pagination" aria-label="Pages">
    <?php if ($page > 1): ?>
        <a href="<?php echo e($pageUrl($page - 1) . $anchor); ?>" class="btn btn-outline btn-sm" rel="prev">&larr; Previous</a>
    <?php endif; ?>
    <span class="muted small">Page <?php echo $page; ?> of <?php echo $pages; ?></span>
    <?php if ($page < $pages): ?>
        <a href="<?php echo e($pageUrl($page + 1) . $anchor); ?>" class="btn btn-outline btn-sm" rel="next">Next &rarr;</a>
    <?php endif; ?>
</nav>
<?php endif; ?>
