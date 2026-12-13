-- Inventory Management System Database Schema
-- Database: nilux_inventory

CREATE DATABASE IF NOT EXISTS `nilux_inventory` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `nilux_inventory`;

-- 1. Items Table
CREATE TABLE IF NOT EXISTS `items` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `item_name` VARCHAR(150) NOT NULL,
    `brand` VARCHAR(100) NOT NULL,
    `barcode` VARCHAR(64) NOT NULL UNIQUE,
    `quantity` INT NOT NULL DEFAULT 1,
    `description` TEXT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_barcode` (`barcode`),
    INDEX `idx_item_name` (`item_name`),
    INDEX `idx_brand` (`brand`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. Stock Transactions Table (Restock / Return history)
CREATE TABLE IF NOT EXISTS `stock_transactions` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `item_id` INT NOT NULL,
    `type` ENUM('INITIAL', 'RESTOCK', 'ADJUSTMENT') DEFAULT 'RESTOCK',
    `quantity` INT NOT NULL DEFAULT 1,
    `previous_stock` INT NOT NULL DEFAULT 0,
    `new_stock` INT NOT NULL DEFAULT 1,
    `reference_note` VARCHAR(255) NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_stock_item` FOREIGN KEY (`item_id`) REFERENCES `items` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. Issued Items Table (Issue items: Event, Date, Item)
CREATE TABLE IF NOT EXISTS `issued_items` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `item_id` INT NOT NULL,
    `event_name` VARCHAR(150) NOT NULL,
    `issue_date` DATE NOT NULL,
    `quantity` INT NOT NULL DEFAULT 1,
    `issued_to` VARCHAR(100) NULL,
    `notes` TEXT NULL,
    `status` ENUM('ISSUED', 'RETURNED') DEFAULT 'ISSUED',
    `returned_at` DATETIME NULL,
    `return_note` VARCHAR(255) NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_issue_item` FOREIGN KEY (`item_id`) REFERENCES `items` (`id`) ON DELETE CASCADE,
    INDEX `idx_event` (`event_name`),
    INDEX `idx_issue_date` (`issue_date`),
    INDEX `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
