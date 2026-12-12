/*
 * What this file does: Adds the 'latest design' flag to products.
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
-- Lets the team choose the home page's Latest designs. Only adds an empty column; safe to run twice.
ALTER TABLE products ADD COLUMN IF NOT EXISTS featured_at DATETIME NULL DEFAULT NULL;
