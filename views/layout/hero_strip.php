<?php
/*
 * What this file does: Home hero: a slowly drifting row of cases.
 *
 * AI Contribution: 80%
 * Independent Contribution: 20%
 *
 * AI-assisted sections:
 * - Writing the markup from my instructions.
 *
 * Independently developed:
 * - Deciding what it should do and how it should behave.
 * - Reviewing, testing in the browser and on my phone, and getting problems fixed.
 */
// Home hero: a row of personalised cases under the headline, drifting slowly sideways.
// The row is printed twice so the drift can loop without a gap. Ids start at 200 so they
// don't clash with the ring's (phones still get the ring, see home.php).
require_once __DIR__ . '/hero_cases.php';
?>
<div class="hero-strip" role="img" aria-label="A row of pastel phone cases, each personalised with a name or initials">
    <div class="hero-strip-track">
        <?php for ($copy = 0; $copy < 2; $copy++): ?>
            <?php foreach ($heroCases as $i => $case): ?>
                <div class="hero-strip-case"><?php echo casely_case_svg($case, 200 + $copy * 100 + $i); ?></div>
            <?php endforeach; ?>
        <?php endfor; ?>
    </div>
</div>
