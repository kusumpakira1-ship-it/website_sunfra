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

$rawInput = file_get_contents("php://input");
$input = json_decode($rawInput, true);

$id = 0;
if (is_array($input) && isset($input["id"])) {
    $id = (int)$input["id"];
} elseif (isset($_POST["id"])) {
    $id = (int)$_POST["id"];
} elseif (isset($_GET["id"])) {
    $id = (int)$_GET["id"];
}

if ($id <= 0) {
    http_response_code(400);
    echo json_encode([
        "status" => "error",
        "message" => "MISSING_OR_INVALID_ID"
    ]);
    exit;
}

$stmt = $mysqli->prepare("DELETE FROM sensor_macaddress_data WHERE id = ?");
if (!$stmt) {
    http_response_code(500);
    echo json_encode([
        "status" => "error",
        "message" => "PREPARE_FAILED"
    ]);
    $mysqli->close();
    exit;
}

$stmt->bind_param("i", $id);

if ($stmt->execute()) {
    if ($stmt->affected_rows > 0) {
        echo json_encode([
            "status" => "success",
            "message" => "Record deleted successfully"
        ]);
    } else {
        http_response_code(404);
        echo json_encode([
            "status" => "error",
            "message" => "RECORD_NOT_FOUND"
        ]);
    }
} else {
    http_response_code(500);
    echo json_encode([
        "status" => "error",
        "message" => "DELETE_FAILED"
    ]);
}

$stmt->close();
$mysqli->close();
?>
