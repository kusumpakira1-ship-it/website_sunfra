<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

date_default_timezone_set('Asia/Kolkata');

$current_feature = "Shead Supervisor";

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    http_response_code(401);
    echo json_encode([
        "status" => "error",
        "success" => false,
        "message" => "Unauthorized"
    ]);
    exit;
}

$sessionClientId = (int)($_SESSION['client_id'] ?? 0);
$client_id = isset($_GET['client_id']) ? (int)$_GET['client_id'] : $sessionClientId;

if ($client_id <= 0) {
    http_response_code(400);
    echo json_encode([
        "status" => "error",
        "success" => false,
        "message" => "Missing or invalid client_id parameter"
    ]);
    exit;
}

$mysqli = new mysqli("localhost", "sunfra_farms", "sunfra_farms", "sunfra_farms");

if ($mysqli->connect_error) {
    http_response_code(500);
    echo json_encode([
        "status" => "error",
        "success" => false,
        "message" => "Database connection failed"
    ]);
    exit;
}

$mysqli->set_charset('utf8');

$date = $_GET['date'] ?? '';

$sql = "SELECT id, shead_name, quantity, `timestamp`, client_id, medicine_name
        FROM supervisor_water_medicine";

$types = '';
$params = [];
$where = [];

if ($date !== '') {
    $where[] = "DATE(`timestamp`) = ?";
    $types .= 's';
    $params[] = $date;
}

$where[] = "client_id = ?";
$types .= 'i';
$params[] = $client_id;

if ($where) {
    $sql .= " WHERE " . implode(" AND ", $where);
}

$sql .= " ORDER BY `timestamp` DESC, id DESC";

$stmt = $mysqli->prepare($sql);

if (!$stmt) {
    http_response_code(500);
    echo json_encode([
        "status" => "error",
        "success" => false,
        "message" => "Failed to prepare query"
    ]);
    exit;
}

if ($params) {
    $stmt->bind_param($types, ...$params);
}

if (!$stmt->execute()) {
    http_response_code(500);
    echo json_encode([
        "status" => "error",
        "success" => false,
        "message" => "Failed to fetch data"
    ]);
    exit;
}

$result = $stmt->get_result();
$rows = [];
while ($row = $result->fetch_assoc()) {
    $rows[] = $row;
}

echo json_encode([
    "status" => "success",
    "success" => true,
    "data" => $rows
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

$stmt->close();
$mysqli->close();
?>