<?php
// "Let's collab" request form. Expects $ROOT_DIR, $igUrl, $collabOld and $collabError.
// When the owner sends the final questions, change them here and in CollabController::submit().
$old = fn($key) => e($collabOld[$key] ?? '');
// Marks the field the server rejected, links it to its message and puts the cursor there.
$invalid = fn($key) => ($collabError['field'] ?? null) === $key ? 'aria-invalid="true" autofocus' : '';
$described = fn($key, $hint = '') => trim((($collabError['field'] ?? null) === $key ? 'collab-error ' : '') . $hint);
$errorText = fn($key) => ($collabError['field'] ?? null) === $key ? '<span class="field-error" id="collab-error">' . e($collabError['message']) . '</span>' : '';
?>
<div class="form-card collab-form" id="lets-collab">
    <h3 class="section-title">Let's collab</h3>
    <p class="muted">Have a brand, an artwork or an idea for a case? Tell us about it and the Casely team will get back to you.</p>

    <form action="<?php echo $ROOT_DIR; ?>/actions/collab_request_action.php" method="POST" class="stack" data-pending="Sending…">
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
</div>
