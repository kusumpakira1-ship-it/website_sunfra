<?php
header("Content-Type: application/json");
date_default_timezone_set('Asia/Kolkata');

$mysqli = new mysqli("localhost", "root", "", "sunfra_farms");
if ($mysqli->connect_error) {
    echo json_encode(["status" => "error", "message" => "DB_CONNECTION_FAILED"]);
    exit;
}

$mac_raw  = $_GET['mac_address'] ?? ($_GET['mac'] ?? ($_POST['mac_address'] ?? ($_POST['mac'] ?? '')));
$location = $_GET['location'] ?? ($_POST['location'] ?? '');
$name     = $_GET['name'] ?? ($_GET['mac_address_name'] ?? ($_POST['name'] ?? ($_POST['mac_address_name'] ?? '')));
$client_id = isset($_REQUEST['client_id']) ? intval($_REQUEST['client_id']) : 0;

if (empty($mac_raw)) {
    echo json_encode(["status" => "error", "message" => "mac_address is required"]);
    exit;
}

$mac = str_replace(':', '-', trim($mac_raw));

$updates = [];
$params = [];
$types = "";

if ($location !== '') {
    $updates[] = "location = ?";
    $params[] = $location;
    $types .= "s";
}

if ($name !== '') {
    $updates[] = "mac_address_name = ?";
    $params[] = $name;
    $types .= "s";
}

if (empty($updates)) {
    echo json_encode(["status" => "error", "message" => "No location or name provided to update"]);
    exit;
}

$params[] = $mac;
$types .= "s";

if ($client_id > 0) {
    $sql = "UPDATE sensor_macaddress_data SET " . implode(", ", $updates) . " WHERE REPLACE(mac_address, ':', '-') = ? AND client_id = ?";
    $params[] = $client_id;
    $types .= "i";
} else {
    $sql = "UPDATE sensor_macaddress_data SET " . implode(", ", $updates) . " WHERE REPLACE(mac_address, ':', '-') = ?";
}

$stmt = $mysqli->prepare($sql);
$stmt->bind_param($types, ...$params);

$voltage_param = $_GET['voltage'] ?? ($_POST['voltage'] ?? null);
if ($voltage_param !== null && $voltage_param !== '') {
    $vVal = floatval($voltage_param);
    $uVolt = $mysqli->prepare("UPDATE water_level SET voltage = ? WHERE REPLACE(mac_address, ':', '-') = ? ORDER BY id DESC LIMIT 1");
    if ($uVolt) {
        $uVolt->bind_param("ds", $vVal, $mac);
        $uVolt->execute();
        $uVolt->close();
    }
}

if ($stmt->execute()) {
    echo json_encode([
        "status"      => "success",
        "message"     => "Sensor location/voltage updated successfully",
        "mac_address" => $mac,
        "name"        => $name,
        "location"    => $location,
        "voltage"     => ($voltage_param !== null && $voltage_param !== '') ? floatval($voltage_param) : null
    ], JSON_PRETTY_PRINT);
} else {
    echo json_encode(["status" => "error", "message" => "UPDATE_FAILED: " . $stmt->error]);
}

$stmt->close();
$mysqli->close();
?>
