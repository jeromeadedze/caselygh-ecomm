/*
 * What this file does: Lets a collage design keep all its original photos.
 *
 * AI Contribution: 80%
 * Independent Contribution: 20%
 *
 * AI-assisted sections:
 * - Writing the SQL from my instructions.
 *
 * Independently developed:
 * - Deciding what it should do and how it should behave.
 * - I ran it on the database.
 */
-- 8 Dec 2026: keep every original photo in a collage, not just the first.
-- source_image now holds a comma-separated list of file names (one name for a single photo,
-- as before), so it needs more room than 255 characters. Existing designs are unchanged.
-- Safe to run more than once.

ALTER TABLE finals_custom_designs MODIFY `source_image` TEXT DEFAULT NULL;
