<?php
header("Content-Type: application/json");
date_default_timezone_set('Asia/Kolkata');

$mysqli = new mysqli("localhost", "root", "", "sunfra_farms");

if ($mysqli->connect_error) {
    http_response_code(500);
    echo json_encode([
        "status" => "error",
        "message" => "DB_CONNECTION_FAILED"
    ]);
    exit;
}

$client_id = isset($_GET['client_id']) ? intval($_GET['client_id']) : 1;

// Date & Time Customization Filter
$date_filter = "";
$from_param  = $_GET['from_datetime'] ?? ($_GET['from_date'] ?? '');
$to_param    = $_GET['to_datetime'] ?? ($_GET['to_date'] ?? '');
$single_date = $_GET['date'] ?? '';

if (!empty($single_date)) {
    $sDate = $mysqli->real_escape_string($single_date);
    $date_filter = " AND timestamp BETWEEN '$sDate 00:00:00' AND '$sDate 23:59:59' ";
} elseif (!empty($from_param) && !empty($to_param)) {
    $from_clean = str_replace('T', ' ', trim($from_param));
    $to_clean   = str_replace('T', ' ', trim($to_param));

    if (strlen($from_clean) === 10) $from_clean .= ' 00:00:00';
    elseif (strlen($from_clean) === 16) $from_clean .= ':00';

    if (strlen($to_clean) === 10) $to_clean .= ' 23:59:59';
    elseif (strlen($to_clean) === 16) $to_clean .= ':59';

    $fDate = $mysqli->real_escape_string($from_clean);
    $tDate = $mysqli->real_escape_string($to_clean);
    $date_filter = " AND timestamp BETWEEN '$fDate' AND '$tDate' ";
}

$response = [];

// 1. Fetch sensors registered for THIS client under Motor / Voltage Monitoring
$clientMacs = [];
$macDetails = [];
$macStmt = $mysqli->prepare("
    SELECT mac_address, mac_address_name, location, type
    FROM sensor_macaddress_data
    WHERE client_id = ? AND type IN ('Motor Monitoring', 'Voltage Monitoring')
");
if ($macStmt) {
    $macStmt->bind_param("i", $client_id);
    $macStmt->execute();
    $macRes = $macStmt->get_result();
    while ($mRow = $macRes->fetch_assoc()) {
        $clean = str_replace(':', '-', strtoupper(trim($mRow['mac_address'])));
        $clientMacs[] = $clean;
        $macDetails[$clean] = $mRow;
    }
    $macStmt->close();
}

// 2. If client has registered Motor / Voltage devices, query voltage_logs strictly for these MACs
$checkVL = $mysqli->query("SHOW TABLES LIKE 'voltage_logs'");
if (!empty($clientMacs) && $checkVL && $checkVL->num_rows > 0) {
    $escapedMacs = array_map(function($m) use ($mysqli) {
        return "'" . $mysqli->real_escape_string($m) . "'";
    }, $clientMacs);
    $macInClause = " AND REPLACE(macAddress, ':', '-') IN (" . implode(',', $escapedMacs) . ") ";

    $vlQuery = "
        SELECT vl.*
        FROM voltage_logs vl
        INNER JOIN (
            SELECT macAddress, motorId, MAX(timestamp) AS max_time
            FROM voltage_logs
            WHERE 1 $date_filter $macInClause
            GROUP BY macAddress, motorId
        ) latest ON vl.macAddress = latest.macAddress 
                AND vl.motorId = latest.motorId 
                AND vl.timestamp = latest.max_time
        ORDER BY vl.motorId ASC, vl.id DESC
    ";

    $vlRes = $mysqli->query($vlQuery);
    if ($vlRes && $vlRes->num_rows > 0) {
        $seenMotors = [];
        while ($row = $vlRes->fetch_assoc()) {
            $motorKey = $row['macAddress'] . '_' . $row['motorId'];
            if (isset($seenMotors[$motorKey])) {
                continue; // Skip duplicate records with identical timestamps
            }
            $seenMotors[$motorKey] = true;

            $motorId = intval($row['motorId']);
            $mClean  = str_replace(':', '-', strtoupper(trim($row['macAddress'])));
            $customName = $macDetails[$mClean]['mac_address_name'] ?? '';
            
            if (empty($customName) || strtolower($customName) === 'motor monitor' || strtolower($customName) === 'motor') {
                $motorName = "Motor $motorId";
            } else {
                $motorName = $customName . " (Motor $motorId)";
            }

            $loc = trim($row['location'] ?? '');
            if ($loc === '' && isset($macDetails[$mClean]['location'])) {
                $loc = trim($macDetails[$mClean]['location']);
            }
            if ($loc === '') {
                $loc = 'Farm Station';
            }

            $rawStatus = strtoupper(trim($row['status'] ?? ''));
            $isOn = (stripos($rawStatus, 'ON') !== false || $rawStatus === '1' || $rawStatus === 'RUNNING');
            $status = $isOn ? 'ON' : 'OFF';

            $volt = (isset($row['voltage']) && $row['voltage'] !== null && $row['voltage'] !== '') ? round(floatval($row['voltage']), 1) : null;
            $dt = $row['timestamp'];
            $ts = strtotime($dt);

            $response[] = [
                "id"          => $row['id'],
                "motor_id"    => $motorId,
                "name"        => $motorName,
                "location"    => $loc,
                "mac_address" => $row['macAddress'],
                "device_type" => $row['deviceType'] ?? 'ESP32 Voltage Sensor',
                "status"      => $status,
                "raw_status"  => $row['status'],
                "voltage"     => $volt,
                "water_level" => null,
                "date"        => date("Y-m-d", $ts),
                "time"        => date("h:i:s A", $ts),
                "datetime"    => $dt
            ];
        }
    }
}

// 3. FALLBACK: If no voltage_logs records, check if this client has Water Level devices with motor condition
if (empty($response)) {
    $macQuery = "
        SELECT mac_address, mac_address_name, location
        FROM sensor_macaddress_data
        WHERE client_id = ? AND type = 'Water Level Monitoring'
    ";

    $macStmt = $mysqli->prepare($macQuery);
    if ($macStmt) {
        $macStmt->bind_param("i", $client_id);
        $macStmt->execute();
        $macResult = $macStmt->get_result();

        while ($macRow = $macResult->fetch_assoc()) {
            $macAddress = $macRow['mac_address'];
            $macClean   = str_replace(':', '-', trim($macAddress));
            $mQ = "
                SELECT id, mac_address, `condition` AS motor_status, `status` AS water_level, voltage, timestamp AS datetime
                FROM water_level
                WHERE REPLACE(mac_address, ':', '-') = ? AND `condition` IS NOT NULL AND `condition` != '' $date_filter
                ORDER BY timestamp DESC
                LIMIT 1
            ";
            $mStmt = $mysqli->prepare($mQ);
            if ($mStmt) {
                $mStmt->bind_param("s", $macClean);
                $mStmt->execute();
                $mRes = $mStmt->get_result();
                if ($mRow = $mRes->fetch_assoc()) {
                    $rawStatus = strtoupper(trim($mRow['motor_status']));
                    $isOn = ($rawStatus === 'ON' || $rawStatus === '1' || $rawStatus === 'RUNNING' || $rawStatus === 'TRUE');
                    $timestamp = strtotime($mRow['datetime']);

                    $mName = !empty($macRow['mac_address_name']) ? ($macRow['mac_address_name'] . " Motor") : "Water Pump Motor";
                    $loc = trim($macRow['location'] ?? '');

                    $voltVal = null;
                    if (isset($mRow['voltage']) && $mRow['voltage'] !== null && $mRow['voltage'] !== '') {
                        $voltVal = round(floatval($mRow['voltage']), 1);
                    }

                    $response[] = [
                        "id"          => intval($mRow['id']),
                        "motor_id"    => 1,
                        "name"        => $mName,
                        "location"    => $loc,
                        "mac_address" => $mRow['mac_address'],
                        "device_type" => "Water Pump",
                        "status"      => $isOn ? "ON" : "OFF",
                        "raw_status"  => $mRow['motor_status'],
                        "voltage"     => $voltVal,
                        "water_level" => $mRow['water_level'],
                        "date"        => date("Y-m-d", $timestamp),
                        "time"        => date("h:i:s A", $timestamp),
                        "datetime"    => $mRow['datetime']
                    ];
                }
                $mStmt->close();
            }
        }
        $macStmt->close();
    }
}

$mysqli->close();

echo json_encode([
    "status"    => "success",
    "client_id" => $client_id,
    "from_date" => $from_param ?: ($single_date ?: null),
    "to_date"   => $to_param ?: ($single_date ?: null),
    "count"     => count($response),
    "data"      => $response
], JSON_PRETTY_PRINT);
?>
