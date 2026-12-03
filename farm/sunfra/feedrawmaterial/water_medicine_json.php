<?php
session_start();
date_default_timezone_set('Asia/Kolkata');

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    http_response_code(401);
    echo json_encode(["status" => "error", "message" => "Unauthorized"]);
    exit;
}

$client_id = (int)($_SESSION['client_id'] ?? 0);
if ($client_id <= 0) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Invalid client ID"]);
    exit;
}

$mysqli = new mysqli("localhost", "sunfra_farms", "sunfra_farms", "sunfra_farms");
if ($mysqli->connect_error) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "DB connection failed"]);
    exit;
}

$date = isset($_GET['date']) ? trim($_GET['date']) : '';

$query = "SELECT id, place, name, quantity, description, timestamp, client_id 
          FROM water_medicine 
          WHERE client_id = ?";

if ($date !== '') {
    $query .= " AND DATE(timestamp) = ?";
}

$query .= " ORDER BY timestamp DESC";

$stmt = $mysqli->prepare($query);

if ($date !== '') {
    $stmt->bind_param("is", $client_id, $date);
} else {
    $stmt->bind_param("i", $client_id);
}

$stmt->execute();
$result = $stmt->get_result();

$data = [];
while ($row = $result->fetch_assoc()) {
    $data[] = [
        "id" => (int)$row["id"],
        "place" => $row["place"],
        "name" => $row["name"],
        "quantity" => (float)$row["quantity"],
        "description" => $row["description"],
        "timestamp" => $row["timestamp"],
        "date" => substr((string)$row["timestamp"], 0, 10),
        "client_id" => (int)$row["client_id"]
    ];
}

echo json_encode([
    "status" => "success",
    "client_id" => $client_id,
    "date" => $date,
    "data" => $data
], JSON_UNESCAPED_UNICODE);
