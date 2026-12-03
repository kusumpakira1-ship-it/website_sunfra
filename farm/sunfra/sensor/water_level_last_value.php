<?php

header("Content-Type: application/json");
date_default_timezone_set('Asia/Kolkata');

$mysqli = new mysqli(
    "localhost",
    "sunfra_farms",
    "sunfra_farms",
    "sunfra_farms"
);

if ($mysqli->connect_error) {
    http_response_code(500);
    echo json_encode([
        "status" => "error",
        "message" => "DB_CONNECTION_FAILED"
    ]);
    exit;
}

if (!isset($_GET['client_id']) || empty($_GET['client_id'])) {
    http_response_code(400);
    echo json_encode([
        "status" => "error",
        "message" => "client_id is required"
    ]);
    exit;
}

$client_id = intval($_GET['client_id']);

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

$macQuery = "
    SELECT mac_address, mac_address_name, location, type
    FROM sensor_macaddress_data
    WHERE client_id = ? AND type = 'Water Level Monitoring'
";

$macStmt = $mysqli->prepare($macQuery);
$macStmt->bind_param("i", $client_id);
$macStmt->execute();
$macResult = $macStmt->get_result();

$response = [];

while ($macRow = $macResult->fetch_assoc()) {

    $macAddress = $macRow['mac_address'];
    $macClean   = str_replace(':', '-', trim($macAddress));

    $lastDataQuery = "
        SELECT id, mac_address, status, `condition`, voltage, timestamp AS datetime
        FROM water_level
        WHERE REPLACE(mac_address, ':', '-') = ? $date_filter
        ORDER BY timestamp DESC
        LIMIT 1
    ";

    $lastStmt = $mysqli->prepare($lastDataQuery);
    $lastStmt->bind_param("s", $macClean);
    $lastStmt->execute();
    $lastResult = $lastStmt->get_result();

    $lastData = $lastResult->fetch_assoc();

    // Fetch location registered for this client
    $loc = trim($macRow['location'] ?? '');
    if ($loc === '') {
        // Fallback: check config_location for this client matching mac_address_name
        $cLocStmt = $mysqli->prepare("
            SELECT location 
            FROM config_location 
            WHERE client_id = ? AND (? LIKE CONCAT('%', location, '%') OR location LIKE CONCAT('%', ?, '%')) 
            LIMIT 1
        ");
        if ($cLocStmt) {
            $cLocStmt->bind_param("iss", $client_id, $macRow['mac_address_name'], $macRow['mac_address_name']);
            $cLocStmt->execute();
            $cRes = $cLocStmt->get_result();
            if ($cRow = $cRes->fetch_assoc()) {
                $loc = $cRow['location'];
            }
            $cLocStmt->close();
        }
    }

    $response[] = [
        "mac_address"      => $macRow['mac_address'],
        "mac_address_name" => $macRow['mac_address_name'],
        "location"         => $loc,
        "type"             => $macRow['type'],
        "last_data"        => $lastData ? $lastData : null
    ];

    $lastStmt->close();
}

$macStmt->close();

if (empty($response)) {
    $latestQuery = "
        SELECT id, mac_address, status, `condition`, voltage, timestamp AS datetime
        FROM water_level
        WHERE 1=1 $date_filter
        ORDER BY timestamp DESC
        LIMIT 1
    ";
    $latestRes = $mysqli->query($latestQuery);
    if ($latestRes && $row = $latestRes->fetch_assoc()) {
        $mClean = str_replace(':', '-', trim($row['mac_address']));
        $chkStmt = $mysqli->prepare("
            SELECT mac_address_name, location 
            FROM sensor_macaddress_data 
            WHERE REPLACE(mac_address, ':', '-') = ? AND client_id = ? 
            LIMIT 1
        ");
        $chkLoc = "";
        $chkName = "Water Tank Level";
        if ($chkStmt) {
            $chkStmt->bind_param("si", $mClean, $client_id);
            $chkStmt->execute();
            $chkRes = $chkStmt->get_result();
            if ($chkRow = $chkRes->fetch_assoc()) {
                $chkName = $chkRow['mac_address_name'] ?: $chkName;
                $chkLoc  = trim($chkRow['location'] ?? '');
            }
            $chkStmt->close();
        }

        // If location not in sensor_macaddress_data, check config_location for this client
        if ($chkLoc === '') {
            $cLocStmt = $mysqli->prepare("
                SELECT location 
                FROM config_location 
                WHERE client_id = ? AND (? LIKE CONCAT('%', location, '%') OR location LIKE CONCAT('%', ?, '%')) 
                LIMIT 1
            ");
            if ($cLocStmt) {
                $cLocStmt->bind_param("iss", $client_id, $chkName, $chkName);
                $cLocStmt->execute();
                $cRes = $cLocStmt->get_result();
                if ($cRow = $cRes->fetch_assoc()) {
                    $chkLoc = $cRow['location'];
                }
                $cLocStmt->close();
            }
        }

        $response[] = [
            "mac_address"      => $row['mac_address'],
            "mac_address_name" => $chkName,
            "location"         => $chkLoc,
            "type"             => "Water Level Monitoring",
            "last_data"        => $row
        ];
    }
}

$mysqli->close();

echo json_encode([
    "status"    => "success",
    "client_id" => $client_id,
    "from_date" => $from_param ?: ($single_date ?: null),
    "to_date"   => $to_param ?: ($single_date ?: null),
    "data"      => $response
], JSON_PRETTY_PRINT);

?>
