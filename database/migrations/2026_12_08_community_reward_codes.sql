/*
 * What this file does: Adds already-given community reward codes to the discount list.
 *
 * AI Contribution: 80%
 * Independent Contribution: 20%
 *
 * AI-assisted sections:
 * - Writing the SQL from my instructions.
 *
 * Independently developed:
 * - Deciding what it should do and how it should behave.
 * - I found the bug and ran the fix.
 */
-- 8 Dec 2026: approved community photos earned a code (shown in the customer's account),
-- but the code was never added to the discount codes list, so checkout rejected it.
-- New approvals now add it automatically. This adds the codes already given out:
-- 10% off the cases, one use, for 90 days from today.
-- Safe to run more than once: codes already in the list are skipped.

INSERT IGNORE INTO finals_discount_codes (code, kind, value, ends_on, max_uses)
SELECT reward_code, 'percent', 10, DATE_ADD(CURDATE(), INTERVAL 90 DAY), 1
FROM finals_community_posts
WHERE reward_code IS NOT NULL AND status = 'approved';
