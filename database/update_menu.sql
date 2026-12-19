-- Update the existing project schema without replacing tables or seed data.
USE `balsiu_kebabai`;
SET NAMES utf8mb4;

-- Repair only the exact damaged demo text found in the existing database.
-- Custom names, descriptions, prices and other data are not replaced.
UPDATE categories SET name = 'Užkandžiai' WHERE name = 'U??kand??iai';
UPDATE categories SET name = 'Gėrimai' WHERE name = 'G??rimai';
UPDATE products SET name = 'Čili kebabas' WHERE name = '??ili kebabas';
UPDATE products SET name = 'Frikadelės' WHERE name = 'Frikadel??s';
UPDATE products SET name = 'Krosnių bulvės' WHERE name = 'Krosni?? bulv??s';
UPDATE products SET description = 'Įvairūs kebabo ingredientai, padažas ir traški duona.'
WHERE description = '??vair??s kebabo ingredientai, pada??as ir tra??ki duona.';
UPDATE products SET description = 'Kebabas su čili padažu ir papildomu padažu.'
WHERE description = 'Kebabas su ??ili pada??u ir papildomu pada??u.';
UPDATE products SET description = 'Karštos ir traškios frikadelės su padažu.'
WHERE description = 'Kar??tos ir tra??kios frikadel??s su pada??u.';
UPDATE products SET description = 'Aštrios arba klasikinės keptos bulvės.'
WHERE description = 'A??trios arba klasikin??s keptos bulv??s.';
UPDATE products SET description = 'Šaltas gaivusis gėrimas.'
WHERE description IN ('??alta gaivioji g??rimas.', 'Šalta gaivioji gėrimas.');

-- Preserve historical names/prices even if an old product no longer exists.
UPDATE `order_items` oi
LEFT JOIN `products` p ON p.id = oi.product_id
SET oi.product_id = NULL
WHERE oi.product_id IS NOT NULL AND p.id IS NULL;

-- Safe to run again; also works after a fresh installation.
SET @has_product_fk = (
    SELECT COUNT(*) FROM information_schema.KEY_COLUMN_USAGE
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'order_items'
      AND COLUMN_NAME = 'product_id' AND REFERENCED_TABLE_NAME = 'products'
);
SET @menu_migration = IF(@has_product_fk = 0,
    'ALTER TABLE `order_items` ADD CONSTRAINT `fk_order_items_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL',
    'SELECT ''Product foreign key already exists'' AS result'
);
PREPARE menu_update FROM @menu_migration;
EXECUTE menu_update;
DEALLOCATE PREPARE menu_update;
