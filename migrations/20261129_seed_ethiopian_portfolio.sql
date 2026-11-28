-- ============================================================
-- Migration: 20261129_seed_ethiopian_portfolio.sql
-- Purges US/Foreign placeholders and establishes Ethiopian Prime Luxury Portfolio
-- ============================================================

-- 1. Sync Categories
INSERT INTO `categories` (`id`, `name`, `slug`, `description`) 
VALUES 
(1, 'Hawassa', 'hawassa', 'Lake Hawassa waterfront villas, Millennium sub-city residences, and premier luxury estates in the Sidama capital.'),
(2, 'Addis Ababa', 'addis-ababa', 'Diplomatic residences, Bole luxury penthouses, Old Airport estates, and modern metropolitan compounds.'),
(3, 'Bishoftu', 'bishoftu', 'Lake Babogaya cliffside villas, Lake Kuriftu resort residences, and scenic crater lake retreats.'),
(4, 'Bahir Dar', 'bahir-dar', 'Lake Tana shoreline estates, Blue Nile promenade mansions, and lush tropical waterfront villas.'),
(5, 'Langano', 'langano', 'Great Rift Valley beachside eco-villas, golden sand retreats, and exclusive recreational lakeshore homes.'),
(6, 'Arba Minch', 'arba-minch', 'Nech Sar panoramic view estates, twin lakes cliffside villas overlooking Lake Chamo and Lake Abaya.')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `slug` = VALUES(`slug`), `description` = VALUES(`description`);

-- 2. Cleanup leftover dummy properties > 25
DELETE FROM `properties` WHERE `id` > 25;
