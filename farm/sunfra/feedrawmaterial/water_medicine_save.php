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

$data = $_SERVER['REQUEST_METHOD'] === 'POST'
    ? $_POST
    : ($_SERVER['REQUEST_METHOD'] === 'GET' ? $_GET : json_decode(file_get_contents("php://input"), true));

if (empty($data['place']) || empty($data['name']) || !isset($data['quantity'])) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Missing required fields"]);
    exit;
}

$id = isset($data['id']) ? (int)$data['id'] : 0;
$place = trim($data['place']);
$name = trim($data['name']);
$quantity = (float)$data['quantity'];
$description = trim($data['description'] ?? '');
$entryDate = !empty($data['date']) ? $data['date'] : date('Y-m-d');
$timestamp = $entryDate . ' ' . date('H:i:s');

if ($id > 0) {
    $fetch_old = $mysqli->prepare("SELECT quantity FROM water_medicine WHERE id = ? AND client_id = ?");
    $fetch_old->bind_param("ii", $id, $client_id);
    $fetch_old->execute();
    $fetch_old->bind_result($old_quantity);

    if ($fetch_old->fetch()) {
        $fetch_old->close();

        $difference = $quantity - (float)$old_quantity;
        $update_stock = true;

        if ($difference != 0) {
            $stock_query = "UPDATE feed_rawmaterial SET stock = stock - ? WHERE name = ? AND client_id = ?";
            $stock_stmt = $mysqli->prepare($stock_query);
            $stock_stmt->bind_param("dsi", $difference, $name, $client_id);
            $update_stock = $stock_stmt->execute();
            $stock_stmt->close();
        }

        $update_query = "UPDATE water_medicine SET place=?, name=?, quantity=?, description=?, timestamp=?, client_id=? WHERE id=? AND client_id=?";
        $update_stmt = $mysqli->prepare($update_query);
        $update_stmt->bind_param("ssdssiii", $place, $name, $quantity, $description, $timestamp, $client_id, $id, $client_id);

        if ($update_stmt->execute() && $update_stock) {
            echo json_encode(["status" => "success", "message" => "Entry updated"]);
        } else {
            http_response_code(500);
            echo json_encode(["status" => "error", "message" => "Failed to update entry"]);
        }
    } else {
        http_response_code(404);
        echo json_encode(["status" => "error", "message" => "Entry not found"]);
    }
} else {
    $insert_query = "INSERT INTO water_medicine (place, name, quantity, description, timestamp, client_id) VALUES (?, ?, ?, ?, ?, ?)";
    $insert_stmt = $mysqli->prepare($insert_query);
    $insert_stmt->bind_param("ssdssi", $place, $name, $quantity, $description, $timestamp, $client_id);

    $stock_query = "UPDATE feed_rawmaterial SET stock = stock - ? WHERE name = ? AND client_id = ?";
    $stock_stmt = $mysqli->prepare($stock_query);
    $stock_stmt->bind_param("dsi", $quantity, $name, $client_id);

    if ($insert_stmt->execute() && $stock_stmt->execute()) {
        echo json_encode(["status" => "success", "message" => "Entry saved"]);
    } else {
        http_response_code(500);
        echo json_encode(["status" => "error", "message" => "Failed to save entry"]);
    }
}
