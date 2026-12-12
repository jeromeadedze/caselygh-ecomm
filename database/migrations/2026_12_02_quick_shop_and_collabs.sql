/*
 * What this file does: Renames Grab n Go to Quick shop and adds the Collabs collection.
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
-- Owner requests, 2 Dec 2026:
--  1. Rename the "Grab n Go" collection to "Quick shop". The slug stays grab-n-go so old links keep working.
--  2. Add a "Collabs" collection to the shop filters and move the collab cases into it
--     (the three ModusArtem "Just-In-Case" Animo cases and the four hidden Truth cases).
-- Safe to run more than once.

UPDATE finals_collections SET collection_name = 'Quick shop' WHERE collection_slug = 'grab-n-go';

INSERT INTO finals_collections (collection_name, collection_slug, collection_tone, sort_order)
SELECT 'Collabs', 'collabs', 'lilac', 5 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM finals_collections WHERE collection_slug = 'collabs');

UPDATE finals_products
SET collection_id = (SELECT collection_id FROM finals_collections WHERE collection_slug = 'collabs')
WHERE product_slug IN ('animo-bronze', 'animo-scarlet', 'animo-titanium', 'truth-white', 'truth-red', 'truth-gold', 'truth-black');
