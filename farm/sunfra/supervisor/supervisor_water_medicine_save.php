<?php
header('Content-Type: application/json; charset=utf-8');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

date_default_timezone_set('Asia/Kolkata');

$current_feature = "Shead Supervisor";

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    http_response_code(401);
    echo json_encode([
        'status' => 'error',
        'success' => false,
        'message' => 'Unauthorized',
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$sessionClientId = (int)($_SESSION['client_id'] ?? 0);

if ($sessionClientId <= 0) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'success' => false,
        'message' => 'Missing or invalid session client_id',
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'status' => 'error',
        'success' => false,
        'message' => 'Only POST requests are allowed.',
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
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

$sheadName = trim((string)($_POST['shead_name'] ?? ''));
$quantity = trim((string)($_POST['quantity'] ?? ''));
$medicineName = trim((string)($_POST['medicine_name'] ?? ''));

if ($sheadName === '' || $quantity === '' || $medicineName === '') {
    http_response_code(422);
    echo json_encode([
        'status' => 'error',
        'success' => false,
        'message' => 'All fields are required.',
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if (!is_numeric($quantity)) {
    http_response_code(422);
    echo json_encode([
        'status' => 'error',
        'success' => false,
        'message' => 'Quantity must be a valid number.',
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$stmt = $mysqli->prepare(
    "INSERT INTO supervisor_water_medicine (shead_name, quantity, client_id, medicine_name)
     VALUES (?, ?, ?, ?)"
);

if (!$stmt) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'success' => false,
        'message' => 'Failed to prepare insert query.',
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$quantityNum = (float)$quantity;
$stmt->bind_param('sdis', $sheadName, $quantityNum, $sessionClientId, $medicineName);

if (!$stmt->execute()) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'success' => false,
        'message' => 'Failed to save record.',
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

echo json_encode([
    'status' => 'success',
    'success' => true,
    'message' => 'Record saved successfully.',
    'id' => $mysqli->insert_id
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

$stmt->close();
$mysqli->close();
?>