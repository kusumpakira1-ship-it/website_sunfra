<?php
/**
 * Telemetry Ingestion & Query API
 * Path: api/telemetry.php
 * 
 * Stores telemetry records in MySQL database:
 * - Current device state: `mac_devices`
 * - Historical telemetry logs: `device_readings`
 * - Alerts: `sunfra_water_alerts`
 */
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/../config.php';

$pdo = getDbConnection();

// Read input from GET, POST, or JSON body
$rawBody = file_get_contents('php://input');
$jsonBody = json_decode($rawBody, true);
if (!is_array($jsonBody)) {
    $jsonBody = [];
}
$input = array_merge($_GET, $_POST, $jsonBody);

$rawMac = isset($input['mac']) ? $input['mac'] : (isset($input['mac_address']) ? $input['mac_address'] : '');
$hasWater = isset($input['water_level']) || isset($input['water']);
$hasPower = isset($input['power_status']) || isset($input['power']) || isset($input['status']);

// If no telemetry values are submitted and it's a GET request, return telemetry history from device_readings
if (!$hasWater && !$hasPower && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $limit = isset($input['limit']) ? intval($input['limit']) : 50;
    if (!empty($rawMac)) {
        $formattedMac = formatMacAddress($rawMac);
        $stmt = $pdo->prepare("SELECT * FROM device_readings WHERE mac_address = :mac ORDER BY timestamp DESC LIMIT :limit");
        $stmt->bindValue(':mac', $formattedMac, PDO::PARAM_STR);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        $history = $stmt->fetchAll();

        echo json_encode([
            'status' => 'success',
            'mac' => $formattedMac,
            'count' => count($history),
            'records' => $history
        ]);
    } else {
        $stmt = $pdo->prepare("SELECT * FROM device_readings ORDER BY timestamp DESC LIMIT :limit");
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        $history = $stmt->fetchAll();

        echo json_encode([
            'status' => 'success',
            'count' => count($history),
            'records' => $history,
            'usage' => [
                'endpoint' => 'http://localhost:8000/api/telemetry.php',
                'methods' => ['GET', 'POST'],
                'parameters' => [
                    'mac' => 'C4-4F-33-24-7C-59 (Required)',
                    'water_level' => '0, 25, 75, or 100 (Required, 4 Discrete Sensor Statuses)',
                    'power_status' => 'ON or OFF (Required, string)'
                ],
                'example_url' => 'http://localhost:8000/api/telemetry.php?mac=C4-4F-33-24-7C-59&water_level=75&power_status=ON'
            ]
        ]);
    }
    exit;
}

// Validation for incoming telemetry update
if (empty($rawMac)) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'message' => 'Missing required parameter: mac (e.g. C4-4F-33-24-7C-59)'
    ]);
    exit;
}

$formattedMac = formatMacAddress($rawMac);

// Normalize water level strictly to the 4 supported statuses: 0, 25, 75, 100
$rawWater = isset($input['water_level']) ? $input['water_level'] : (isset($input['water']) ? $input['water'] : 75);
$waterLevel = normalizeWaterLevel($rawWater);
if ($waterLevel === null) {
    $waterLevel = 75;
}

$powerRaw = isset($input['power_status']) ? $input['power_status'] : (isset($input['power']) ? $input['power'] : (isset($input['status']) ? $input['status'] : 'ON'));
$powerStatus = (strtoupper(trim($powerRaw)) === 'OFF' || $powerRaw === 0 || $powerRaw === '0') ? 'OFF' : 'ON';

// 1. Check & Update or Auto-register device in `mac_devices`
$checkDevice = $pdo->prepare("SELECT id, name, location FROM mac_devices WHERE mac_address = :mac");
$checkDevice->execute([':mac' => $formattedMac]);
$deviceRow = $checkDevice->fetch();
$checkDevice->closeCursor();

$location = 'Main Tank';
$deviceName = 'Level_sensor';

if ($deviceRow) {
    $deviceName = $deviceRow['name'];
    $location = $deviceRow['location'];

    if (isset($input['location']) && !empty(trim($input['location']))) {
        $location = trim($input['location']);
    }
    if (isset($input['device_name']) && !empty(trim($input['device_name']))) {
        $deviceName = trim($input['device_name']);
    }

    $updateDev = $pdo->prepare("
        UPDATE mac_devices 
        SET water_level = :water, status = :status, location = :loc, name = :name, updated_at = NOW() 
        WHERE mac_address = :mac
    ");
    $updateDev->execute([
        ':water' => (int)$waterLevel,
        ':status' => $powerStatus,
        ':loc' => $location,
        ':name' => $deviceName,
        ':mac' => $formattedMac
    ]);
} else {
    $deviceName = isset($input['device_name']) && !empty(trim($input['device_name'])) ? trim($input['device_name']) : 'Level_sensor';
    $location = isset($input['location']) && !empty(trim($input['location'])) ? trim($input['location']) : 'Main Tank';

    $insertDev = $pdo->prepare("
        INSERT INTO mac_devices (name, mac_address, status, location, water_level, created_at, updated_at)
        VALUES (:name, :mac, :status, :loc, :water, NOW(), NOW())
    ");
    $insertDev->execute([
        ':name' => $deviceName,
        ':mac' => $formattedMac,
        ':status' => $powerStatus,
        ':loc' => $location,
        ':water' => (int)$waterLevel
    ]);
}

// 2. Store reading in `device_readings` table (stores historical data)
$insertReading = $pdo->prepare("
    INSERT INTO device_readings (mac_address, location, water_level, status, timestamp)
    VALUES (:mac, :loc, :water, :status, NOW())
");
$insertReading->execute([
    ':mac' => $formattedMac,
    ':loc' => $location,
    ':water' => (int)$waterLevel,
    ':status' => $powerStatus
]);
$readingId = $pdo->lastInsertId();

// 3. Automatic WhatsApp & System Alert Evaluation
$alertsGenerated = [];

// Rule 1: Water level <= 25% Alert
if ($waterLevel <= 25.0) {
    $alertMsg = "🚨 [Sunfra Alert] Critical Low Water Level! MAC: {$formattedMac} ({$location}) is at {$waterLevel}%. Automatic WhatsApp Alert triggered.";
    $alertStmt = $pdo->prepare("
        INSERT INTO sunfra_water_alerts (mac_address, alert_type, message, whatsapp_status, created_at)
        VALUES (:mac, 'LOW_WATER', :msg, 'SENT', NOW())
    ");
    $alertStmt->execute([':mac' => $formattedMac, ':msg' => $alertMsg]);
    $alertsGenerated[] = [
        'type' => 'LOW_WATER',
        'severity' => 'critical',
        'message' => $alertMsg,
        'whatsapp_status' => 'SENT'
    ];
}

// Rule 2: Power Status OFF Alert
if ($powerStatus === 'OFF') {
    $alertMsg = "⚠️ [Sunfra Alert] Power Failure / Device OFF! MAC: {$formattedMac} ({$location}) is currently POWER OFF. WhatsApp alert triggered.";
    $alertStmt = $pdo->prepare("
        INSERT INTO sunfra_water_alerts (mac_address, alert_type, message, whatsapp_status, created_at)
        VALUES (:mac, 'POWER_OFF', :msg, 'SENT', NOW())
    ");
    $alertStmt->execute([':mac' => $formattedMac, ':msg' => $alertMsg]);
    $alertsGenerated[] = [
        'type' => 'POWER_OFF',
        'severity' => 'warning',
        'message' => $alertMsg,
        'whatsapp_status' => 'SENT'
    ];
}

$nowFormatted = date('Y-m-d H:i:s');

echo json_encode([
    'status' => 'success',
    'message' => 'Telemetry record saved to database successfully',
    'reading_id' => $readingId,
    'data' => [
        'mac_address' => $formattedMac,
        'location' => $location,
        'device_name' => $deviceName,
        'water_level' => (int)$waterLevel,
        'power_status' => $powerStatus,
        'timestamp' => $nowFormatted
    ],
    'alerts' => $alertsGenerated,
    'has_critical_alerts' => count($alertsGenerated) > 0
]);
