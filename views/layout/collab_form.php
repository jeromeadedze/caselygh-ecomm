<?php
/*
 * What this file does: The 'Let's collab' request form.
 *
 * AI Contribution: 80%
 * Independent Contribution: 20%
 *
 * AI-assisted sections:
 * - Writing the form from my instructions.
 *
 * Independently developed:
 * - Deciding what it should do and how it should behave.
 * - Reviewing, testing in the browser and on my phone, and getting problems fixed.
 */
// "Let's collab" request form. Expects $ROOT_DIR, $igUrl, $collabOld, $collabError and $collabSent
// (the contact a request was just sent with, which swaps the form for a thank-you).
// When the owner sends the final questions, change them here and in CollabController::submit().
$old = fn($key) => e($collabOld[$key] ?? '');
// Marks the field the server rejected, links it to its message and puts the cursor there.
$invalid = fn($key) => ($collabError['field'] ?? null) === $key ? 'aria-invalid="true" autofocus' : '';
$described = fn($key, $hint = '') => trim((($collabError['field'] ?? null) === $key ? 'collab-error ' : '') . $hint);
$errorText = fn($key) => ($collabError['field'] ?? null) === $key ? '<span class="field-error" id="collab-error">' . e($collabError['message']) . '</span>' : '';
?>
<div class="form-card collab-form" id="lets-collab">
    <h3 class="section-title">Let's collab</h3>
    <?php if ($collabSent !== null): ?>
    <div class="collab-done" role="status" tabindex="-1" data-focus-after>
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
        <div>
            <p class="section-title-sm">Thanks, we got your idea</p>
            <p class="muted">The Casely team reads every request and will reply<?php if ($collabSent !== ''): ?> on <strong class="collab-done-contact"><?php echo e($collabSent); ?></strong><?php endif; ?>.</p>
            <a href="<?php echo $ROOT_DIR; ?>/views/community.php?collab=new#lets-collab" class="text-link">Send another idea</a>
        </div>
    </div>
    <?php else: ?>
    <p class="muted">Have a brand, an artwork or an idea for a case? Tell us about it and the Casely team will get back to you.</p>

    <form action="<?php echo $ROOT_DIR; ?>/actions/collab_request_action.php" method="POST" class="stack" data-pending="Sending…" data-inline="#lets-collab">
        <?php echo csrf_field(); ?>
        <div class="two-col">
            <label class="field">
                <span>Your name or brand</span>
                <input type="text" name="name" class="input" maxlength="80" autocomplete="name" required value="<?php echo $old('name'); ?>"
                       aria-describedby="<?php echo $described('name'); ?>" <?php echo $invalid('name'); ?>>
                <?php echo $errorText('name'); ?>
            </label>
            <label class="field">
                <span>Instagram handle (optional)</span>
                <input type="text" name="instagram" class="input" maxlength="60" autocomplete="off" autocapitalize="none" spellcheck="false" placeholder="@yourbrand" value="<?php echo $old('instagram'); ?>"
                       aria-describedby="<?php echo $described('instagram'); ?>" <?php echo $invalid('instagram'); ?>>
                <?php echo $errorText('instagram'); ?>
            </label>
        </div>
        <label class="field">
            <span>Email or phone number</span>
            <input type="text" name="contact" class="input" maxlength="120" autocomplete="email" autocapitalize="none" spellcheck="false" required
                   value="<?php echo $old('contact'); ?>"
                   aria-describedby="<?php echo $described('contact', 'collab-contact-hint'); ?>" <?php echo $invalid('contact'); ?>>
            <?php echo $errorText('contact'); ?>
        </label>
        <p class="field-note" id="collab-contact-hint">We'll reply here. An email address or a WhatsApp number like 024 123 4567 both work.</p>
        <label class="field">
            <span>Your collab idea</span>
            <textarea name="idea" class="input" rows="5" minlength="<?php echo CollabController::IDEA_MIN; ?>" maxlength="<?php echo CollabController::IDEA_MAX; ?>" required
                      aria-describedby="<?php echo $described('idea', 'collab-idea-hint'); ?>" <?php echo $invalid('idea'); ?>><?php echo $old('idea'); ?></textarea>
            <?php echo $errorText('idea'); ?>
        </label>
        <p class="field-note" id="collab-idea-hint">Who you are, what you'd like to make together, and when. At least <?php echo CollabController::IDEA_MIN; ?> characters.</p>
        <div class="spam-trap" aria-hidden="true">
            <label>Leave this empty <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
        </div>
        <div class="collab-invite-actions">
            <button type="submit" class="btn btn-primary">Send collab request</button>
            <a href="<?php echo $igUrl; ?>" class="btn btn-outline" target="_blank" rel="noopener">Message us on Instagram<span class="visually-hidden"> (opens in a new tab)</span></a>
        </div>
    </form>
    <?php endif; ?>
</div>
