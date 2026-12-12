/*
 * What this file does: Lets the team follow up on rejected designs (new design or refund).
 *
 * AI Contribution: 80%
 * Independent Contribution: 20%
 *
 * AI-assisted sections:
 * - Writing the SQL from my instructions.
 *
 * Independently developed:
 * - Deciding what it should do and how it should behave.
 * - Reviewing, testing it, and getting problems fixed.
 */
-- 12 Dec 2026: after a design is rejected, the team tracks what happens next:
--   waiting     = we've asked the customer for a new design or whether they want a refund
--   refund_due  = the customer wants their money back
--   refunded    = the money has been sent
--   replaced    = the customer sent a new design and we approved it
-- Run once in phpMyAdmin. Designs already rejected start as "waiting".

ALTER TABLE finals_custom_designs
  ADD COLUMN follow_up ENUM('waiting','refund_due','refunded','replaced') DEFAULT NULL AFTER review_note;

UPDATE finals_custom_designs SET follow_up = 'waiting' WHERE status = 'rejected';
