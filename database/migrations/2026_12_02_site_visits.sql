/*
 * What this file does: Adds the site visits table.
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
-- Owner request, 2 Dec 2026: count site visits (Admin > Dashboard, today / yesterday / any range).
-- One row per visitor per day. The visitor is a one-way hash (IP + browser + day), so no cookie
-- is set and no one is tracked across days. Counting starts the moment this table exists.
-- Safe to run more than once.

CREATE TABLE IF NOT EXISTS `finals_site_visits` (
  `visit_date` date NOT NULL,
  `visitor_hash` char(64) NOT NULL,
  `page_views` int(11) NOT NULL DEFAULT 1,
  PRIMARY KEY (`visit_date`, `visitor_hash`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
