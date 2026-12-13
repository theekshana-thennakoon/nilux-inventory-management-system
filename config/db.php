<?php
/**
 * Database Connection & Auto-Initialization
 * Nilux Inventory Management System
 */

$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'nilux_inventory';

try {
    // First connect to MySQL server without selecting database
    $pdo = new PDO("mysql:host={$db_host};charset=utf8mb4", $db_user, $db_pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    // Ensure database exists
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$db_name}` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `{$db_name}`");

    // Auto-create items table
    $pdo->exec("CREATE TABLE IF NOT EXISTS `items` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `item_name` VARCHAR(150) NOT NULL,
        `brand` VARCHAR(100) NOT NULL,
        `barcode` VARCHAR(64) NOT NULL UNIQUE,
        `quantity` INT NOT NULL DEFAULT 0,
        `description` TEXT NULL,
        `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
        `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX `idx_barcode` (`barcode`),
        INDEX `idx_item_name` (`item_name`),
        INDEX `idx_brand` (`brand`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // Auto-create stock_transactions table
    $pdo->exec("CREATE TABLE IF NOT EXISTS `stock_transactions` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `item_id` INT NOT NULL,
        `type` ENUM('INITIAL', 'RESTOCK', 'ADJUSTMENT') DEFAULT 'RESTOCK',
        `quantity` INT NOT NULL,
        `previous_stock` INT NOT NULL DEFAULT 0,
        `new_stock` INT NOT NULL DEFAULT 0,
        `reference_note` VARCHAR(255) NULL,
        `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
        CONSTRAINT `fk_stock_item` FOREIGN KEY (`item_id`) REFERENCES `items` (`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // Auto-create issued_items table
    $pdo->exec("CREATE TABLE IF NOT EXISTS `issued_items` (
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
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // Migration check: Ensure status columns exist in issued_items
    try {
        $checkCol = $pdo->query("SHOW COLUMNS FROM `issued_items` LIKE 'status'")->fetch();
        if (!$checkCol) {
            $pdo->exec("ALTER TABLE `issued_items` 
                ADD COLUMN `status` ENUM('ISSUED', 'RETURNED') DEFAULT 'ISSUED' AFTER `notes`,
                ADD COLUMN `returned_at` DATETIME NULL AFTER `status`,
                ADD COLUMN `return_note` VARCHAR(255) NULL AFTER `returned_at`
            ");
        }
    } catch (Exception $ex) {
        // Ignore if already present
    }

} catch (PDOException $e) {
    if (php_sapi_name() === 'cli' || strpos($_SERVER['REQUEST_URI'] ?? '', '/api/') !== false) {
        header('Content-Type: application/json; charset=utf-8');
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Database connection failed: ' . $e->getMessage()
        ]);
        exit;
    } else {
        die('<div style="font-family:sans-serif;padding:20px;background:#fee2e2;border:1px solid #ef4444;border-radius:8px;color:#991b1b;max-width:600px;margin:40px auto;">
            <h3 style="margin-top:0">Database Connection Error</h3>
            <p>' . htmlspecialchars($e->getMessage()) . '</p>
            <p>Please check that MySQL is running in XAMPP and credentials in <code>config/db.php</code> are correct.</p>
        </div>');
    }
}
