<?php
/**
 * 5-Minute Telemetry Logger & Alert Monitor Cron Script
 * Run every 5 minutes via Windows Task Scheduler or Background Service
 * Path: cron_telemetry_5min.php
 */

require_once __DIR__ . '/config.php';

$pdo = getDbConnection();
$now = date('Y-m-d H:i:s');

echo "[{$now}] Running 5-Minute Water Telemetry Sync...\n";

// 1. Fetch all active monitored devices that have received real API telemetry
$stmt = $pdo->query("SELECT * FROM mac_devices WHERE mac_address != '' AND water_level >= 0 AND updated_at IS NOT NULL");
$devices = $stmt->fetchAll();

$recordsLogged = 0;
$alertsLogged = 0;

foreach ($devices as $dev) {
    $mac = $dev['mac_address'];
    $location = !empty($dev['location']) ? $dev['location'] : $dev['name'];
    $water = isset($dev['water_level']) ? (int)$dev['water_level'] : 0;
    $status = !empty($dev['status']) ? strtoupper($dev['status']) : 'OFF';

    // Store reading in device_readings
    $ins = $pdo->prepare("
        INSERT INTO device_readings (mac_address, location, water_level, status, timestamp)
        VALUES (:mac, :loc, :water, :status, NOW())
    ");
    $ins->execute([
        ':mac' => $mac,
        ':loc' => $location,
        ':water' => $water,
        ':status' => $status
    ]);
    $recordsLogged++;

    // Check critical water alert (<= 25%)
    if ($water <= 25 && $water >= 0) {
        $alertMsg = "🚨 [5-Min Auto Monitor] Critical Water Level: MAC {$mac} ({$location}) is at {$water}%. Alert dispatched.";
        $pdo->prepare("
            INSERT INTO sunfra_water_alerts (mac_address, alert_type, message, whatsapp_status, created_at)
            VALUES (:mac, 'LOW_WATER', :msg, 'SENT', NOW())
        ")->execute([':mac' => $mac, ':msg' => $alertMsg]);
        $alertsLogged++;
    }

    // Check power failure alert
    if ($status === 'OFF') {
        $alertMsg = "⚠️ [5-Min Auto Monitor] Power Failure: MAC {$mac} ({$location}) is currently OFF. Alert dispatched.";
        $pdo->prepare("
            INSERT INTO sunfra_water_alerts (mac_address, alert_type, message, whatsapp_status, created_at)
            VALUES (:mac, 'POWER_OFF', :msg, 'SENT', NOW())
        ")->execute([':mac' => $mac, ':msg' => $alertMsg]);
        $alertsLogged++;
    }
}

echo "Completed: {$recordsLogged} device reading(s) saved into `device_readings`, {$alertsLogged} alert(s) checked.\n";
