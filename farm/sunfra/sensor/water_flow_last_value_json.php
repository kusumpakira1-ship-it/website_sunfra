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

// Auto-create columns in water_flow_meter_expo if they don't exist (Runs automatically on deployment)
$requiredColumns = [
    'total_liters' => "DECIMAL(10,2) DEFAULT 0.00",
    'min_liters'   => "DECIMAL(10,2) DEFAULT 10.00",
    'max_liters'   => "DECIMAL(10,2) DEFAULT 30.00"
];

foreach ($requiredColumns as $colName => $colDef) {
    $checkCol = $mysqli->query("SHOW COLUMNS FROM `water_flow_meter_expo` LIKE '$colName'");
    if ($checkCol && $checkCol->num_rows === 0) {
        $mysqli->query("ALTER TABLE `water_flow_meter_expo` ADD COLUMN `$colName` $colDef");
    }
}

// Optional API action: save customized limits directly to the database
if (isset($_GET['action']) && $_GET['action'] === 'save_limits') {
    $mac = trim($_GET['mac'] ?? '');
    $min = isset($_GET['min']) ? floatval($_GET['min']) : 10.00;
    $max = isset($_GET['max']) ? floatval($_GET['max']) : 30.00;
    if (!empty($mac)) {
        $stmtLimit = $mysqli->prepare("UPDATE `water_flow_meter_expo` SET `min_liters` = ?, `max_liters` = ? WHERE `mac_address` = ?");
        if ($stmtLimit) {
            $stmtLimit->bind_param("dds", $min, $max, $mac);
            $stmtLimit->execute();
            $stmtLimit->close();
        }
        echo json_encode(["status" => "success", "message" => "Limits saved", "min" => $min, "max" => $max]);
        exit;
    }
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

define('PULSES_PER_LITER', 65);

$selectedDate = (!empty($_GET['date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['date'])) ? $_GET['date'] : date('Y-m-d');
$todayStart = $selectedDate . ' 00:00:00';
$todayEnd   = $selectedDate . ' 23:59:59';

$macQuery = "
    SELECT mac_address, mac_address_name
    FROM sensor_macaddress_data
    WHERE client_id = ? AND type = 'Water Flow Monitoring'
";

$macStmt = $mysqli->prepare($macQuery);
$macStmt->bind_param("i", $client_id);
$macStmt->execute();
$macResult = $macStmt->get_result();

$macAddresses = [];
$macNames     = [];

while ($row = $macResult->fetch_assoc()) {
    $macAddresses[] = $row['mac_address'];
    $macNames[$row['mac_address']] = $row['mac_address_name'];
}

$macStmt->close();

if (empty($macAddresses)) {
    echo json_encode([
        "status" => "success",
        "date" => date('Y-m-d'),
        "count" => 0,
        "grand_total_liters" => 0,
        "data" => []
    ]);
    exit;
}

$placeholders = implode(',', array_fill(0, count($macAddresses), '?'));
$types = str_repeat('s', count($macAddresses)) . 'ss';

$flowQuery = "
    SELECT mac_address, 
           SUM(pulsecount) AS total_pulses,
           COALESCE(MAX(min_liters), 10.00) AS min_liters,
           COALESCE(MAX(max_liters), 30.00) AS max_liters
    FROM water_flow_meter_expo
    WHERE mac_address IN ($placeholders)
      AND timestamp BETWEEN ? AND ?
      AND status = 'flowing'
    GROUP BY mac_address
";

$flowStmt = $mysqli->prepare($flowQuery);

$params = array_merge($macAddresses, [$todayStart, $todayEnd]);

$flowStmt->bind_param($types, ...$params);
$flowStmt->execute();

$flowResult = $flowStmt->get_result();

$data = [];
$grandTotalLiters = 0;

while ($row = $flowResult->fetch_assoc()) {
    $mac = $row['mac_address'];
    $flowName = $macNames[$mac] ?? 'Unknown';

    $liters = $row['total_pulses'] / PULSES_PER_LITER;

    $data[$flowName] = [
        "mac_address"       => $mac,
        "today_pulses"      => (int)$row['total_pulses'],
        "water_used_liters" => round($liters, 2),
        "total_liters"      => round($liters, 2),
        "min_liters"        => (float)$row['min_liters'],
        "max_liters"        => (float)$row['max_liters']
    ];

    $grandTotalLiters += $liters;
}

uksort($data, function ($a, $b) {
    preg_match('/\d+/', $a, $numA);
    preg_match('/\d+/', $b, $numB);
    return intval($numA[0] ?? 0) <=> intval($numB[0] ?? 0);
});

$flowStmt->close();
$mysqli->close();

echo json_encode([
    "date" => $selectedDate,
    "grand_total_liters" => round($grandTotalLiters, 2),
    "data" => $data
]);

?>
