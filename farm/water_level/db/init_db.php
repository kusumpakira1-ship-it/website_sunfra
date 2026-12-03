<?php
/**
 * Database Initializer & Migrations
 */
require_once __DIR__ . '/../config.php';

$pdo = getDbConnection();

// Create devices table
$pdo->exec("
    CREATE TABLE IF NOT EXISTS devices (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        mac_address TEXT UNIQUE NOT NULL,
        device_name TEXT NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    );
");

// Create telemetry table
$pdo->exec("
    CREATE TABLE IF NOT EXISTS telemetry (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        mac_address TEXT NOT NULL,
        water_level REAL NOT NULL,
        power_status TEXT NOT NULL,
        recorded_at DATETIME DEFAULT CURRENT_TIMESTAMP
    );
");

// Create alerts table
$pdo->exec("
    CREATE TABLE IF NOT EXISTS alerts (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        mac_address TEXT NOT NULL,
        alert_type TEXT NOT NULL,
        message TEXT NOT NULL,
        whatsapp_status TEXT DEFAULT 'SENT',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    );
");

// Check if seed device exists
$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM devices WHERE mac_address = :mac");
$stmt->execute([':mac' => 'C4-4F-33-24-7C-59']);
$row = $stmt->fetch();
$stmt->closeCursor();

if ($row['count'] == 0) {
    // Insert seed device matching screenshot
    $insertDevice = $pdo->prepare("
        INSERT INTO devices (mac_address, device_name, created_at)
        VALUES (:mac, :name, datetime('now', 'localtime'))
    ");
    $insertDevice->execute([
        ':mac' => 'C4-4F-33-24-7C-59',
        ':name' => 'Main Water Tank - Sensor 01'
    ]);

    // Insert initial telemetry record
    $insertTelemetry = $pdo->prepare("
        INSERT INTO telemetry (mac_address, water_level, power_status, recorded_at)
        VALUES (:mac, :water_level, :power_status, datetime('now', 'localtime'))
    ");
    $insertTelemetry->execute([
        ':mac' => 'C4-4F-33-24-7C-59',
        ':water_level' => 68.5,
        ':power_status' => 'ON'
    ]);
}

if (php_sapi_name() === 'cli' && basename(__FILE__) === basename($_SERVER['PHP_SELF'])) {
    echo "Database initialized successfully.\n";
}
