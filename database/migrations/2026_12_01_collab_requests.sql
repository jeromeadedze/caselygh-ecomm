/*
 * What this file does: Adds the collab requests table.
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
-- "Let's collab" requests from the Community page. Only adds a table; safe to run twice.
-- Anyone can send one (brands and creators are often not customers yet).
CREATE TABLE IF NOT EXISTS `collab_requests` (
  `request_id` int(11) NOT NULL AUTO_INCREMENT,
  `customer_id` int(11) DEFAULT NULL,
  `name` varchar(80) NOT NULL,
  `instagram` varchar(30) DEFAULT NULL,
  `contact` varchar(120) NOT NULL,
  `idea` varchar(1000) NOT NULL,
  `status` enum('new','replied','archived') NOT NULL DEFAULT 'new',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`request_id`),
  KEY `status` (`status`),
  KEY `customer_id` (`customer_id`),
  CONSTRAINT `collab_requests_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customer` (`customer_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
