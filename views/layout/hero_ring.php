<?php
/*
 * What this file does: Old home hero (ring of cases), kept but unused.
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
// The old home hero: the cases from hero_cases.php in a slowly turning ring. Not used right now;
// swap it back into home.php in place of hero_strip.php to restore it.
require_once __DIR__ . '/hero_cases.php';
?>
<div class="hero-ring" role="img" aria-label="Ring of pastel cases for different phones, each personalised with a name or initials">
    <div class="hero-ring-spin" data-hero-ring>
        <?php foreach ($heroCases as $i => $case): ?>
            <div class="hero-slot" style="--i: <?php echo $i; ?>; --n: <?php echo count($heroCases); ?>;">
                <div class="hero-case"><?php echo casely_case_svg($case, $i); ?></div>
            </div>
        <?php endforeach; ?>
    </div>
    <div class="hero-ring-logo" aria-hidden="true"><?php include __DIR__ . '/logo_mark.php'; ?></div>
    <!-- Larger screens: the Casely C wraps around the headline, between it and the cases. -->
    <svg class="hero-ring-c" viewBox="0 0 200 200" aria-hidden="true" focusable="false"><path d="M181.77 45.26A98.4 98.4 0 1 0 181.77 154.74M176.95 48.49A92.6 92.6 0 1 0 176.95 151.51M172.13 51.71A86.8 86.8 0 1 0 172.13 148.29M167.31 54.94A81.0 81.0 0 1 0 167.31 145.06" fill="none" stroke="currentColor" stroke-width="3.2"/></svg>
</div>
