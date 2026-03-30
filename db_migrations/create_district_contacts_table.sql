-- Migration: create table for district contacts
-- Run in MySQL: SOURCE db_migrations/create_district_contacts_table.sql; or mysql <file>

CREATE TABLE IF NOT EXISTS `district_contacts` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `district` VARCHAR(191) NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `contact` VARCHAR(50) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
