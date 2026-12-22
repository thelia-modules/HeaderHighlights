-- The category of a block is only its fallback link: deleting it keeps the block.
-- Safe to run again, and on the shops where 1.1.0.sql created the table without the constraint.
UPDATE `header_highlights` SET `category_id` = NULL WHERE `category_id` IS NOT NULL AND `category_id` NOT IN (SELECT `id` FROM `category`);
SET @drop_category_constraint := (SELECT IF(COUNT(*) > 0, 'ALTER TABLE `header_highlights` DROP FOREIGN KEY `fk_header_highlights_category`', 'DO 0') FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'header_highlights' AND CONSTRAINT_NAME = 'fk_header_highlights_category');
PREPARE drop_category_constraint FROM @drop_category_constraint;
EXECUTE drop_category_constraint;
DEALLOCATE PREPARE drop_category_constraint;
ALTER TABLE `header_highlights` ADD CONSTRAINT `fk_header_highlights_category` FOREIGN KEY (`category_id`) REFERENCES `category` (`id`) ON UPDATE RESTRICT ON DELETE SET NULL;
