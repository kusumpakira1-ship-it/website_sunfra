<?php
/**
 * REST API for Monitored MAC Devices
 * Path: api/devices.php
 * Powered by MySQL database: u632391467_kusumpakira
 */
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/../config.php';

$pdo = getDbConnection();
$method = $_SERVER['REQUEST_METHOD'];

// Parse JSON input if sent
$inputJson = json_decode(file_get_contents('php://input'), true);
if (!is_array($inputJson)) {
    $inputJson = [];
}
$params = array_merge($_GET, $_POST, $inputJson);

switch ($method) {
    case 'GET':
        handleGetDevices($pdo, $params);
        break;

    case 'POST':
        handleAddDevice($pdo, $params);
        break;

    case 'PUT':
        handleUpdateDevice($pdo, $params);
        break;

    case 'DELETE':
        handleDeleteDevice($pdo, $params);
        break;

    default:
        http_response_code(405);
        echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
        break;
}

function handleGetDevices($pdo, $params) {
    $filterMac = isset($params['mac']) ? trim($params['mac']) : '';
    $filterFrom = isset($params['from']) ? trim($params['from']) : '';
    $filterTo = isset($params['to']) ? trim($params['to']) : '';

    $whereDevices = [];
    $deviceBind = [];

    if (!empty($filterMac) && $filterMac !== 'All MAC Addresses' && $filterMac !== 'all') {
        $whereDevices[] = "mac_address = :mac";
        $deviceBind[':mac'] = formatMacAddress($filterMac);
    }

    $whereClause = !empty($whereDevices) ? 'WHERE ' . implode(' AND ', $whereDevices) : '';

    // Query devices from mac_devices
    $sql = "
        SELECT 
            id,
            name AS device_name,
            mac_address,
            location,
            water_level,
            status AS power_status,
            updated_at AS last_telemetry_time,
            created_at
        FROM mac_devices
        {$whereClause}
        ORDER BY (updated_at IS NOT NULL) DESC, updated_at DESC, id DESC
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($deviceBind);
    $devices = $stmt->fetchAll();

    // If date filters are applied, query matching records from device_readings
    $history = [];
    if (!empty($filterFrom) || !empty($filterTo) || (!empty($filterMac) && $filterMac !== 'All MAC Addresses')) {
        $readingWhere = [];
        $readingBind = [];

        if (!empty($filterMac) && $filterMac !== 'All MAC Addresses' && $filterMac !== 'all') {
            $readingWhere[] = "mac_address = :r_mac";
            $readingBind[':r_mac'] = formatMacAddress($filterMac);
        }
        if (!empty($filterFrom)) {
            $readingWhere[] = "timestamp >= :r_from";
            $readingBind[':r_from'] = date('Y-m-d H:i:s', strtotime($filterFrom));
        }
        if (!empty($filterTo)) {
            $readingWhere[] = "timestamp <= :r_to";
            $readingBind[':r_to'] = date('Y-m-d H:i:s', strtotime($filterTo));
        }

        $rWhereClause = !empty($readingWhere) ? 'WHERE ' . implode(' AND ', $readingWhere) : '';
        $rStmt = $pdo->prepare("SELECT * FROM device_readings {$rWhereClause} ORDER BY timestamp DESC LIMIT 100");
        $rStmt->execute($readingBind);
        $history = $rStmt->fetchAll();
    }

    // Format device display name and live status
    foreach ($devices as &$dev) {
        if (empty($dev['device_name']) || $dev['device_name'] === 'Level_sensor') {
            $dev['device_name'] = !empty($dev['location']) ? $dev['location'] : 'Sensor ' . substr($dev['mac_address'], -8);
        }

        // Identify if device has never hit the API yet (NO DUMMY DATA)
        $hasApiData = ($dev['last_telemetry_time'] !== null && $dev['water_level'] !== null && (int)$dev['water_level'] >= 0);
        $dev['has_live_data'] = $hasApiData;

        if (!$hasApiData) {
            $dev['water_level'] = null;
            $dev['power_status'] = 'WAITING';
            $dev['last_telemetry_time'] = null;
        }
    }
    unset($dev);

    echo json_encode([
        'status' => 'success',
        'count' => count($devices),
        'devices' => $devices,
        'history' => $history
    ]);
}

function handleAddDevice($pdo, $params) {
    $rawMac = isset($params['mac_address']) ? $params['mac_address'] : (isset($params['mac']) ? $params['mac'] : '');
    $deviceName = isset($params['device_name']) ? trim($params['device_name']) : (isset($params['name']) ? trim($params['name']) : '');

    if (empty($rawMac)) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'MAC Address is required']);
        return;
    }

    $formattedMac = formatMacAddress($rawMac);

    if (empty($deviceName)) {
        $deviceName = 'Sensor ' . substr($formattedMac, -8);
    }

    // Check if device already exists in mac_devices
    $checkStmt = $pdo->prepare("SELECT id FROM mac_devices WHERE mac_address = :mac");
    $checkStmt->execute([':mac' => $formattedMac]);
    $existing = $checkStmt->fetch();
    $checkStmt->closeCursor();

    if ($existing) {
        http_response_code(409);
        echo json_encode([
            'status' => 'error',
            'message' => 'Device with MAC address ' . $formattedMac . ' is already registered.'
        ]);
        return;
    }

    // Insert new device into mac_devices with NO DUMMY DATA (waiting for live API hit)
    $insert = $pdo->prepare("
        INSERT INTO mac_devices (name, mac_address, status, location, water_level, created_at, updated_at)
        VALUES (:name, :mac, 'WAITING', :location, -1, NOW(), NULL)
    ");
    $insert->execute([
        ':name' => $deviceName,
        ':mac' => $formattedMac,
        ':location' => $deviceName
    ]);
    $newId = $pdo->lastInsertId();

    // NOTE: DO NOT insert fake readings into device_readings.
    // Live data will only be populated when the device actually hits api/telemetry.php!

    echo json_encode([
        'status' => 'success',
        'message' => 'Monitored MAC Device registered successfully. Waiting for API telemetry hit.',
        'device' => [
            'id' => $newId,
            'mac_address' => $formattedMac,
            'device_name' => $deviceName,
            'water_level' => null,
            'power_status' => 'WAITING',
            'has_live_data' => false
        ]
    ]);
}

function handleUpdateDevice($pdo, $params) {
    $rawOldMac = isset($params['old_mac_address']) ? $params['old_mac_address'] : (isset($params['mac_address']) ? $params['mac_address'] : '');
    $rawNewMac = isset($params['mac_address']) ? $params['mac_address'] : (isset($params['new_mac_address']) ? $params['new_mac_address'] : $rawOldMac);
    $deviceName = isset($params['device_name']) ? trim($params['device_name']) : '';

    if (empty($rawOldMac) || empty($deviceName)) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'MAC address and Device Name are required for update']);
        return;
    }

    $oldMac = formatMacAddress($rawOldMac);
    $newMac = formatMacAddress($rawNewMac);

    // If MAC is changing, verify new MAC doesn't already exist on another device
    if ($oldMac !== $newMac) {
        $check = $pdo->prepare("SELECT id FROM mac_devices WHERE mac_address = :new_mac AND mac_address != :old_mac");
        $check->execute([':new_mac' => $newMac, ':old_mac' => $oldMac]);
        $existing = $check->fetch();
        $check->closeCursor();

        if ($existing) {
            http_response_code(409);
            echo json_encode(['status' => 'error', 'message' => 'Another device with MAC ' . $newMac . ' already exists']);
            return;
        }

        $update = $pdo->prepare("
            UPDATE mac_devices 
            SET mac_address = :new_mac, name = :name, location = :location 
            WHERE mac_address = :old_mac
        ");
        $update->execute([
            ':new_mac' => $newMac,
            ':name' => $deviceName,
            ':location' => $deviceName,
            ':old_mac' => $oldMac
        ]);

        $pdo->prepare("UPDATE device_readings SET mac_address = :new_mac, location = :location WHERE mac_address = :old_mac")
            ->execute([':new_mac' => $newMac, ':location' => $deviceName, ':old_mac' => $oldMac]);
    } else {
        $update = $pdo->prepare("
            UPDATE mac_devices 
            SET name = :name, location = :location 
            WHERE mac_address = :mac
        ");
        $update->execute([
            ':name' => $deviceName,
            ':location' => $deviceName,
            ':mac' => $oldMac
        ]);
    }

    echo json_encode(['status' => 'success', 'message' => 'Device details updated successfully in database']);
}

function handleDeleteDevice($pdo, $params) {
    $rawMac = isset($params['mac_address']) ? $params['mac_address'] : (isset($params['mac']) ? $params['mac'] : '');
    if (empty($rawMac)) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'MAC address is required to delete']);
        return;
    }

    $formattedMac = formatMacAddress($rawMac);
    $pdo->prepare("DELETE FROM mac_devices WHERE mac_address = :mac")->execute([':mac' => $formattedMac]);
    $pdo->prepare("DELETE FROM device_readings WHERE mac_address = :mac")->execute([':mac' => $formattedMac]);
    $pdo->prepare("DELETE FROM sunfra_water_alerts WHERE mac_address = :mac")->execute([':mac' => $formattedMac]);

    echo json_encode(['status' => 'success', 'message' => 'Device and associated records deleted successfully']);
}
