/*
 * What this file does: Adds delivery areas, weekend prices and arrival estimates.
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
-- Owner requests, 2 Dec 2026: Accra and Kumasi delivery with prices the owner edits in
-- Admin > Delivery, paid weekend delivery, a transit note, and an estimated arrival date per order.
-- The starting prices and days below are placeholders: change them in Admin > Delivery.
-- Run once. Running it again gives a "Duplicate column name" error on the ALTER and changes nothing.

CREATE TABLE IF NOT EXISTS `finals_delivery_options` (
  `option_id` int(11) NOT NULL AUTO_INCREMENT,
  `option_name` varchar(60) NOT NULL,
  `fee` decimal(10,2) NOT NULL,
  `weekend_fee` decimal(10,2) DEFAULT NULL,
  `days_min` tinyint(4) NOT NULL DEFAULT 1,
  `days_max` tinyint(4) NOT NULL DEFAULT 2,
  `transit_note` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`option_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO finals_delivery_options (option_name, fee, weekend_fee, days_min, days_max, transit_note, sort_order)
SELECT 'Kumasi', 30, 20, 1, 2, 'Your case is made and sent from our workshop in Kumasi.', 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM finals_delivery_options WHERE option_name = 'Kumasi');

INSERT INTO finals_delivery_options (option_name, fee, weekend_fee, days_min, days_max, transit_note, sort_order)
SELECT 'Accra', 50, 30, 2, 4, 'Your case is sent from our workshop in Kumasi down to you in Accra.', 2 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM finals_delivery_options WHERE option_name = 'Accra');

ALTER TABLE finals_orders
  ADD COLUMN `delivery_zone` varchar(60) DEFAULT NULL AFTER `delivery_city`,
  ADD COLUMN `weekend_delivery` tinyint(1) NOT NULL DEFAULT 0 AFTER `delivery_zone`,
  ADD COLUMN `delivery_note` varchar(255) DEFAULT NULL AFTER `weekend_delivery`,
  ADD COLUMN `eta_from` date DEFAULT NULL AFTER `delivery_note`,
  ADD COLUMN `eta_to` date DEFAULT NULL AFTER `eta_from`;
