/*
 * What this file does: Adds discount codes.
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
-- Owner request, 2 Dec 2026: discount codes (Admin > Discounts), entered by customers at checkout.
-- A code takes a percentage or a fixed amount off the cases (never off delivery).
-- Run once. Running it again gives a "Duplicate column name" error on the ALTER and changes nothing.

CREATE TABLE IF NOT EXISTS `finals_discount_codes` (
  `code_id` int(11) NOT NULL AUTO_INCREMENT,
  `code` varchar(30) NOT NULL,
  `kind` enum('percent','amount') NOT NULL DEFAULT 'percent',
  `value` decimal(10,2) NOT NULL,
  `min_subtotal` decimal(10,2) DEFAULT NULL,
  `starts_on` date DEFAULT NULL,
  `ends_on` date DEFAULT NULL,
  `max_uses` int(11) DEFAULT NULL,
  `used_count` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`code_id`),
  UNIQUE KEY `code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE finals_orders
  ADD COLUMN `discount_code` varchar(30) DEFAULT NULL AFTER `subtotal`,
  ADD COLUMN `discount` decimal(10,2) NOT NULL DEFAULT 0.00 AFTER `discount_code`;
