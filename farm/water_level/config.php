<?php
/**
 * Configuration for Sunfra Water & MAC Monitoring
 * Connected to Remote MySQL Database: u632391467_kusumpakira on 145.223.17.70
 */

// Timezone configuration (India Standard Time)
date_default_timezone_set('Asia/Kolkata');

// Database Credentials

define('DB_HOST', '216.172.184.173');
define('DB_USER', 'sunfra_farms');
define('DB_PASS', 'sunfra_farms');
define('DB_NAME', 'sunfra_farms');

/**
 * Returns PDO instance connected to MySQL database
 */
function getDbConnection() {
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    try {
         $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_TIMEOUT => 5
            ]);

        // Ensure alerts table exists for automatic alert logging
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS sunfra_water_alerts (
                id INT AUTO_INCREMENT PRIMARY KEY,
                mac_address VARCHAR(50) NOT NULL,
                alert_type VARCHAR(50) NOT NULL,
                message TEXT NOT NULL,
                whatsapp_status VARCHAR(50) DEFAULT 'SENT',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
            
            CREATE TABLE IF NOT EXISTS mac_devices (
                id INT(10) UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(100) NOT NULL DEFAULT 'Level_sensor',
                mac_address VARCHAR(50) NOT NULL UNIQUE,
                status VARCHAR(50) NOT NULL DEFAULT 'OFF',
                location VARCHAR(255) NOT NULL DEFAULT 'Main Tank',
                water_level INT(11) NOT NULL DEFAULT -1,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NULL DEFAULT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

            CREATE TABLE IF NOT EXISTS device_readings (
                id INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
                mac_address VARCHAR(50) NOT NULL,
                location VARCHAR(255) NOT NULL DEFAULT 'Main Tank',
                water_level INT(11) NOT NULL DEFAULT -1,
                status VARCHAR(50) NOT NULL DEFAULT 'OFF',
                timestamp DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_readings_mac_time (mac_address, timestamp)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
            
        ");

        return $pdo;
    } catch (PDOException $e) {
        http_response_code(500);
        header('Content-Type: application/json');
        echo json_encode([
            'status' => 'error',
            'message' => 'Remote Database connection failed: ' . $e->getMessage()
        ]);
        exit;
    }
}

/**
 * Helper to normalize MAC Address (converts to XX-XX-XX-XX-XX-XX)
 */
function formatMacAddress($mac) {
    $clean = preg_replace('/[^0-9A-Fa-f]/', '', $mac);
    if (strlen($clean) !== 12) {
        return strtoupper(trim($mac));
    }
    return strtoupper(implode('-', str_split($clean, 2)));
}

/**
 * Normalizes water level strictly to the 4 supported sensor statuses: 0, 25, 75, 100
 */
function normalizeWaterLevel($val) {
    if ($val === null || $val === '' || $val === -1 || $val === '-1') {
        return null;
    }
    $num = floatval($val);
    if ($num < 0) {
        return null;
    }
    if (in_array((int)$num, [0, 25, 75, 100], true)) {
        return (int)$num;
    }
    if ($num <= 12.5) {
        return 0;
    } elseif ($num <= 50.0) {
        return 25;
    } elseif ($num <= 87.5) {
        return 75;
    } else {
        return 100;
    }
}
