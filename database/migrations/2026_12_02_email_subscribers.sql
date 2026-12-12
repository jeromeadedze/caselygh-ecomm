/*
 * What this file does: Adds the email list table.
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
-- Email list sign-ups from the site footer. Only adds a table; safe to run twice.
-- Unsubscribed people stay as rows (status) so they are never added back by mistake.
CREATE TABLE IF NOT EXISTS `email_subscribers` (
  `subscriber_id` int(11) NOT NULL AUTO_INCREMENT,
  `email` varchar(150) NOT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `status` enum('subscribed','unsubscribed') NOT NULL DEFAULT 'subscribed',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`subscriber_id`),
  UNIQUE KEY `email` (`email`),
  KEY `status` (`status`),
  KEY `customer_id` (`customer_id`),
  CONSTRAINT `email_subscribers_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customer` (`customer_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
