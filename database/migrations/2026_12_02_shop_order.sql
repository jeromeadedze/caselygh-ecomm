/*
 * What this file does: Adds the owner-chosen shop order column.
 *
 * AI Contribution: 80%
 * Independent Contribution: 20%
 *
 * AI-assisted sections:
 * - Writing the SQL from my instructions.
 *
 * Independently developed:
 * - Deciding what it should do and how it should behave.
 * - The owner asked for this on 2 Dec 2026; I agreed it with him, reviewed the code and ran it on the
 *   database.
 */
-- Owner request, 2 Dec 2026: choose the order cases appear in the shop (Admin > Products > Arrange shop order).
-- NULL means "not arranged yet"; those cases (new drops) show first, newest first.
-- Run once. Running it again only gives a "Duplicate column name" error and changes nothing.

ALTER TABLE finals_products ADD COLUMN sort_order INT(11) DEFAULT NULL AFTER featured_at;
