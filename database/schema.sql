-- Smart Recipe Generator & Analyzer (SRG)
-- MySQL Schema for XAMPP / phpMyAdmin import
-- Note: You can import this file directly in phpMyAdmin, or let the PHP auto-initializer seed via database/init.php.

CREATE DATABASE IF NOT EXISTS `srg_db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `srg_db`;

CREATE TABLE IF NOT EXISTS `ingredients` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL UNIQUE,
    `category` VARCHAR(60) NOT NULL,
    `calories_per_100g` DECIMAL(6,2) NOT NULL DEFAULT 0,
    `protein_per_100g` DECIMAL(6,2) NOT NULL DEFAULT 0,
    `carbs_per_100g` DECIMAL(6,2) NOT NULL DEFAULT 0,
    `fat_per_100g` DECIMAL(6,2) NOT NULL DEFAULT 0,
    `allergen` VARCHAR(60) DEFAULT NULL,
    `dietary_flag` VARCHAR(30) NOT NULL DEFAULT 'vegan',
    `substitutes_json` TEXT DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `recipes` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `title` VARCHAR(150) NOT NULL,
    `slug` VARCHAR(160) NOT NULL UNIQUE,
    `description` TEXT NOT NULL,
    `cuisine` VARCHAR(60) NOT NULL,
    `category` VARCHAR(60) NOT NULL,
    `prep_time_min` INT NOT NULL DEFAULT 10,
    `cook_time_min` INT NOT NULL DEFAULT 15,
    `servings` INT NOT NULL DEFAULT 2,
    `difficulty` VARCHAR(30) NOT NULL DEFAULT 'Easy',
    `dietary_tags` VARCHAR(200) NOT NULL DEFAULT '',
    `instructions_json` TEXT NOT NULL,
    `image_emoji` VARCHAR(16) NOT NULL DEFAULT '🍽️',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `recipe_ingredients` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `recipe_id` INT NOT NULL,
    `ingredient_id` INT NOT NULL,
    `quantity` DECIMAL(8,2) NOT NULL DEFAULT 1,
    `unit` VARCHAR(30) NOT NULL DEFAULT 'unit',
    `grams_approx` DECIMAL(8,2) NOT NULL DEFAULT 100,
    `is_optional` TINYINT(1) NOT NULL DEFAULT 0,
    CONSTRAINT `fk_ri_recipe` FOREIGN KEY (`recipe_id`) REFERENCES `recipes`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_ri_ingredient` FOREIGN KEY (`ingredient_id`) REFERENCES `ingredients`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(150) NOT NULL UNIQUE,
    `password_hash` VARCHAR(255) NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `favorites` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `recipe_id` INT NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `uq_user_recipe` (`user_id`, `recipe_id`),
    CONSTRAINT `fk_fav_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_fav_recipe` FOREIGN KEY (`recipe_id`) REFERENCES `recipes`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

