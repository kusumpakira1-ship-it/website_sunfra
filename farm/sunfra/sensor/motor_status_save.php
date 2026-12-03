<?php
header("Content-Type: application/json");
date_default_timezone_set('Asia/Kolkata');

$conn = new mysqli("localhost", "root", "", "sunfra_farms");
if ($conn->connect_error) {
    echo json_encode(["status" => "error", "message" => "DB connection failed"]);
    exit;
}

$mac_raw    = $_GET['mac_address'] ?? $_GET['mac'] ?? '';
$status_raw = $_GET['status'] ?? $_GET['motor'] ?? $_GET['motor1'] ?? '';

if (empty($status_raw)) {
    echo json_encode(["status" => "error", "message" => "Motor status required (ON/OFF)"]);
    exit;
}

$status    = strtoupper(trim($status_raw));
$timestamp = date('Y-m-d H:i:s');

// 1. Update/insert in water_level if MAC is provided
if (!empty($mac_raw)) {
    $mac_address = $conn->real_escape_string(str_replace(":", "-", $mac_raw));
    $stmt = $conn->prepare("INSERT INTO `water_level` (mac_address, `condition`, `status`, timestamp) VALUES (?, ?, '100', ?)");
    $stmt->bind_param("sss", $mac_address, $status, $timestamp);
    $stmt->execute();
    $stmt->close();
}

// 2. Also log into motor_activity_logs
$logStmt = $conn->prepare("INSERT INTO `motor_activity_logs` (motor1, motor2, motor3, motor4, motor5, timestamp) VALUES (?, 'OFF', 'OFF', 'OFF', 'OFF', ?)");
$logStmt->bind_param("ss", $status, $timestamp);
$logStmt->execute();
$logStmt->close();

$conn->close();

echo json_encode([
    "status"       => "success",
    "motor_status" => $status,
    "timestamp"    => $timestamp
]);
?>
