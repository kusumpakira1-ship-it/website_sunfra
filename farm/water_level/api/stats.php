<?php
/**
 * Dashboard Statistics API
 * Path: api/stats.php
 * Powered by MySQL database: u632391467_kusumpakira
 */
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/../config.php';

$pdo = getDbConnection();

// Fetch devices from MySQL mac_devices
$stmt = $pdo->query("
    SELECT 
        mac_address,
        name AS device_name,
        location,
        water_level,
        status AS power_status,
        updated_at AS last_telemetry_time
    FROM mac_devices
    ORDER BY (updated_at IS NOT NULL) DESC, updated_at DESC, id DESC
");
$devices = $stmt->fetchAll();

$totalMonitored = count($devices);
$powerOnCount = 0;
$powerOffAlerts = 0;
$lowWaterAlerts = 0;
$macList = [];

foreach ($devices as $dev) {
    $displayName = !empty($dev['location']) && $dev['location'] !== 'Main Tank' 
        ? $dev['location'] 
        : (!empty($dev['device_name']) ? $dev['device_name'] : 'Sensor ' . substr($dev['mac_address'], -8));

    $macList[] = [
        'mac_address' => $dev['mac_address'],
        'device_name' => $displayName
    ];

    $hasLiveData = ($dev['last_telemetry_time'] !== null && $dev['water_level'] !== null && (int)$dev['water_level'] >= 0);

    // Only count devices that have actually hit the API with live data (NO DUMMY DATA)
    if ($hasLiveData) {
        $power = strtoupper(trim($dev['power_status'] ?? 'OFF'));
        $water = floatval($dev['water_level']);

        if ($power === 'ON' || $power === 'ACTIVE') {
            $powerOnCount++;
        } else {
            $powerOffAlerts++;
        }

        if ($water <= 25.0 && $water >= 0) {
            $lowWaterAlerts++;
        }
    }
}

// Fetch recent active alerts count
$recentAlertsCount = 0;
try {
    $alertStmt = $pdo->query("
        SELECT COUNT(*) as alert_count 
        FROM sunfra_water_alerts 
        WHERE created_at >= NOW() - INTERVAL 24 HOUR
    ");
    $recentAlertsCount = $alertStmt->fetch()['alert_count'] ?? 0;
} catch (Exception $e) {
    $recentAlertsCount = 0;
}

echo json_encode([
    'status' => 'success',
    'stats' => [
        'total_devices' => $totalMonitored,
        'devices_power_on' => $powerOnCount,
        'devices_off_alerts' => $powerOffAlerts,
        'water_level_low_alerts' => $lowWaterAlerts,
        'recent_alerts_24h' => $recentAlertsCount
    ],
    'mac_list' => $macList,
    'server_time' => date('d/m/Y, H:i:s')
]);
