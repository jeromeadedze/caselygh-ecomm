/*
 * What this file does: Adds the Truth collab cases.
 *
 * AI Contribution: 50%
 * Independent Contribution: 50%
 *
 * AI-assisted sections:
 * - Writing the SQL from my instructions.
 *
 * Independently developed:
 * - Deciding what it should do and how it should behave.
 * - I supplied the products and prices and ran it.
 */
-- Adds the Truth collab cases, so they can be bought in this shop. Safe to run twice.
-- Price, phones and sold out states come from caselygh.store on 2026-11-04.
-- Stock counts aren't public: available = 20, sold out = 0. Correct them in admin.
-- Truth Black stays hidden until it has a photo.
START TRANSACTION;

INSERT IGNORE INTO products (collection_id, product_title, product_slug, product_price, product_desc, product_image, product_keywords, is_active) SELECT collection_id, 'Truth White', 'truth-white', 100.00, 'Casely collab case with bold TRUTH lettering in White.', 'truth-white.webp', 'truth collab white phone case', 1 FROM collections WHERE collection_slug = 'designed';
INSERT IGNORE INTO products (collection_id, product_title, product_slug, product_price, product_desc, product_image, product_keywords, is_active) SELECT collection_id, 'Truth Red', 'truth-red', 100.00, 'Casely collab case with bold TRUTH lettering in Red.', 'truth-red.webp', 'truth collab red phone case', 1 FROM collections WHERE collection_slug = 'designed';
INSERT IGNORE INTO products (collection_id, product_title, product_slug, product_price, product_desc, product_image, product_keywords, is_active) SELECT collection_id, 'Truth Gold', 'truth-gold', 100.00, 'Casely collab case with bold TRUTH lettering in Gold.', 'truth-gold.webp', 'truth collab gold phone case', 1 FROM collections WHERE collection_slug = 'designed';
INSERT IGNORE INTO products (collection_id, product_title, product_slug, product_price, product_desc, product_image, product_keywords, is_active) SELECT collection_id, 'Truth Black', 'truth-black', 100.00, 'Casely collab case with bold TRUTH lettering in Black.', NULL, 'truth collab black phone case', 0 FROM collections WHERE collection_slug = 'designed';

INSERT IGNORE INTO product_variants (product_id, model_id, case_type, variant_price, stock) SELECT p.product_id, m.model_id, t.case_type, IF(t.case_type = 'Tough', 125.00, 100.00), 20 FROM products p JOIN phone_models m ON m.model_name IN ('iPhone 11','iPhone 11 Pro','iPhone 11 Pro Max','iPhone 12','iPhone 12 Pro','iPhone 12 Pro Max','iPhone 13','iPhone 13 Pro','iPhone 13 Pro Max','iPhone 14','iPhone 14 Plus','iPhone 14 Pro','iPhone 14 Pro Max','iPhone 15','iPhone 15 Plus','iPhone 15 Pro','iPhone 15 Pro Max','iPhone 16','iPhone 16 Plus','iPhone 16 Pro','iPhone 16 Pro Max') JOIN (SELECT 'Standard' AS case_type UNION ALL SELECT 'Tough') t WHERE p.product_slug = 'truth-white';
INSERT IGNORE INTO product_variants (product_id, model_id, case_type, variant_price, stock) SELECT p.product_id, m.model_id, t.case_type, IF(t.case_type = 'Tough', 125.00, 100.00), 0 FROM products p JOIN phone_models m ON m.model_name IN ('iPhone 17','iPhone 17 Pro','iPhone 17 Pro Max','iPhone 18','iPhone 18 Pro','iPhone 18 Pro Max') JOIN (SELECT 'Standard' AS case_type UNION ALL SELECT 'Tough') t WHERE p.product_slug = 'truth-white';
INSERT IGNORE INTO product_variants (product_id, model_id, case_type, variant_price, stock) SELECT p.product_id, m.model_id, t.case_type, IF(t.case_type = 'Tough', 125.00, 100.00), 20 FROM products p JOIN phone_models m ON m.model_name IN ('iPhone 11','iPhone 11 Pro','iPhone 11 Pro Max','iPhone 12','iPhone 12 Pro','iPhone 12 Pro Max','iPhone 13','iPhone 13 Pro','iPhone 13 Pro Max','iPhone 14','iPhone 14 Plus','iPhone 14 Pro','iPhone 14 Pro Max','iPhone 15','iPhone 15 Plus','iPhone 15 Pro','iPhone 15 Pro Max','iPhone 16','iPhone 16 Plus','iPhone 16 Pro','iPhone 16 Pro Max') JOIN (SELECT 'Standard' AS case_type UNION ALL SELECT 'Tough') t WHERE p.product_slug = 'truth-red';
INSERT IGNORE INTO product_variants (product_id, model_id, case_type, variant_price, stock) SELECT p.product_id, m.model_id, t.case_type, IF(t.case_type = 'Tough', 125.00, 100.00), 0 FROM products p JOIN phone_models m ON m.model_name IN ('iPhone 17','iPhone 17 Pro','iPhone 17 Pro Max','iPhone 18','iPhone 18 Pro','iPhone 18 Pro Max') JOIN (SELECT 'Standard' AS case_type UNION ALL SELECT 'Tough') t WHERE p.product_slug = 'truth-red';
INSERT IGNORE INTO product_variants (product_id, model_id, case_type, variant_price, stock) SELECT p.product_id, m.model_id, t.case_type, IF(t.case_type = 'Tough', 125.00, 100.00), 20 FROM products p JOIN phone_models m ON m.model_name IN ('iPhone 11','iPhone 11 Pro','iPhone 11 Pro Max','iPhone 12','iPhone 12 Pro','iPhone 12 Pro Max','iPhone 13','iPhone 13 Pro','iPhone 13 Pro Max','iPhone 14','iPhone 14 Plus','iPhone 14 Pro','iPhone 14 Pro Max','iPhone 15','iPhone 15 Plus','iPhone 15 Pro','iPhone 15 Pro Max','iPhone 16','iPhone 16 Plus','iPhone 16 Pro','iPhone 16 Pro Max') JOIN (SELECT 'Standard' AS case_type UNION ALL SELECT 'Tough') t WHERE p.product_slug = 'truth-gold';
INSERT IGNORE INTO product_variants (product_id, model_id, case_type, variant_price, stock) SELECT p.product_id, m.model_id, t.case_type, IF(t.case_type = 'Tough', 125.00, 100.00), 0 FROM products p JOIN phone_models m ON m.model_name IN ('iPhone 17','iPhone 17 Pro','iPhone 17 Pro Max','iPhone 18','iPhone 18 Pro','iPhone 18 Pro Max') JOIN (SELECT 'Standard' AS case_type UNION ALL SELECT 'Tough') t WHERE p.product_slug = 'truth-gold';
INSERT IGNORE INTO product_variants (product_id, model_id, case_type, variant_price, stock) SELECT p.product_id, m.model_id, t.case_type, IF(t.case_type = 'Tough', 125.00, 100.00), 20 FROM products p JOIN phone_models m ON m.model_name IN ('iPhone 11 Pro','iPhone 11 Pro Max','iPhone 12','iPhone 12 Pro','iPhone 12 Pro Max','iPhone 13','iPhone 13 Pro','iPhone 13 Pro Max','iPhone 14','iPhone 14 Plus','iPhone 14 Pro','iPhone 14 Pro Max','iPhone 15','iPhone 15 Plus','iPhone 15 Pro','iPhone 15 Pro Max','iPhone 16','iPhone 16 Plus','iPhone 16 Pro','iPhone 16 Pro Max') JOIN (SELECT 'Standard' AS case_type UNION ALL SELECT 'Tough') t WHERE p.product_slug = 'truth-black';
INSERT IGNORE INTO product_variants (product_id, model_id, case_type, variant_price, stock) SELECT p.product_id, m.model_id, t.case_type, IF(t.case_type = 'Tough', 125.00, 100.00), 0 FROM products p JOIN phone_models m ON m.model_name IN ('iPhone 17','iPhone 17 Pro','iPhone 17 Pro Max','iPhone 18','iPhone 18 Pro','iPhone 18 Pro Max','iPhone 11') JOIN (SELECT 'Standard' AS case_type UNION ALL SELECT 'Tough') t WHERE p.product_slug = 'truth-black';

COMMIT;
