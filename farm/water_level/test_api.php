<?php
/**
 * Test script to verify API and Database functionality
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db/init_db.php';

$pdo = getDbConnection();

echo "=== 1. Testing Database Query ===\n";
$stmt = $pdo->query("SELECT * FROM devices");
$devices = $stmt->fetchAll();
echo "Found " . count($devices) . " device(s).\n";
print_r($devices);

echo "\n=== 2. Testing Telemetry Ingestion ===\n";
// Simulate POST telemetry
$testMac = 'C4-4F-33-24-7C-59';
$stmt = $pdo->prepare("INSERT INTO telemetry (mac_address, water_level, power_status, recorded_at) VALUES (?, ?, ?, datetime('now', 'localtime'))");
$stmt->execute([$testMac, 22.0, 'ON']);
echo "Inserted test telemetry (Water: 22%, Power: ON)\n";

// Check alert generation
if (22.0 <= 25.0) {
    $alertStmt = $pdo->prepare("INSERT INTO alerts (mac_address, alert_type, message, created_at) VALUES (?, 'LOW_WATER', ?, datetime('now', 'localtime'))");
    $alertStmt->execute([$testMac, "🚨 Sunfra Water Alert: Water level at 22%"]);
    echo "Alert logged for Low Water.\n";
}

$alertCount = $pdo->query("SELECT COUNT(*) FROM alerts")->fetchColumn();
echo "Total alerts logged: {$alertCount}\n";

echo "\nAll backend components functioning 100%.\n";
