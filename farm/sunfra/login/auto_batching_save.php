<?php
date_default_timezone_set("Asia/Kolkata");
header("Content-Type: application/json; charset=utf-8");

$mysqli = new mysqli("localhost", "sunfra_farms", "sunfra_farms", "sunfra_farms");
if ($mysqli->connect_error) {
    echo json_encode(["status" => "error", "message" => $mysqli->connect_error]);
    exit;
}

$rawInput = file_get_contents("php://input");
$jsonInput = json_decode($rawInput, true);

$id = null;
$macAddress = null;
$clientId = null;

if (is_array($jsonInput)) {
    $id = isset($jsonInput["id"]) && $jsonInput["id"] !== "" ? (int) $jsonInput["id"] : null;
    $macAddress = isset($jsonInput["mac_address"]) ? trim((string) $jsonInput["mac_address"]) : "";
    $clientId = isset($jsonInput["client_id"]) ? trim((string) $jsonInput["client_id"]) : "";
} else {
    $id = isset($_POST["id"]) && $_POST["id"] !== "" ? (int) $_POST["id"] : null;
    $macAddress = isset($_POST["mac_address"]) ? trim((string) $_POST["mac_address"]) : "";
    $clientId = isset($_POST["client_id"]) ? trim((string) $_POST["client_id"]) : "";
}

if ($macAddress === "") {
    echo json_encode(["status" => "error", "message" => "MAC Address is required"]);
    exit;
}

$macAddress = strtolower($macAddress);

if ($clientId !== "" && !is_numeric($clientId)) {
    echo json_encode(["status" => "error", "message" => "Client ID must be a number"]);
    exit;
}

if ($id === null) {
    if ($clientId === "") {
        $stmt = $mysqli->prepare("INSERT INTO auto_batch_mac_address (mac_address, client_id) VALUES (?, NULL)");
        if (!$stmt) {
            echo json_encode(["status" => "error", "message" => $mysqli->error]);
            exit;
        }
        $stmt->bind_param("s", $macAddress);
    } else {
        $clientIdInt = (int) $clientId;
        $stmt = $mysqli->prepare("INSERT INTO auto_batch_mac_address (mac_address, client_id) VALUES (?, ?)");
        if (!$stmt) {
            echo json_encode(["status" => "error", "message" => $mysqli->error]);
            exit;
        }
        $stmt->bind_param("si", $macAddress, $clientIdInt);
    }
} else {
    if ($clientId === "") {
        $stmt = $mysqli->prepare("UPDATE auto_batch_mac_address SET mac_address = ?, client_id = NULL WHERE id = ?");
        if (!$stmt) {
            echo json_encode(["status" => "error", "message" => $mysqli->error]);
            exit;
        }
        $stmt->bind_param("si", $macAddress, $id);
    } else {
        $clientIdInt = (int) $clientId;
        $stmt = $mysqli->prepare("UPDATE auto_batch_mac_address SET mac_address = ?, client_id = ? WHERE id = ?");
        if (!$stmt) {
            echo json_encode(["status" => "error", "message" => $mysqli->error]);
            exit;
        }
        $stmt->bind_param("sii", $macAddress, $clientIdInt, $id);
    }
}

if (!$stmt->execute()) {
    echo json_encode(["status" => "error", "message" => $stmt->error]);
    exit;
}

$savedId = $id;
if ($savedId === null) {
    $savedId = $mysqli->insert_id;
}

echo json_encode([
    "status" => "success",
    "message" => $id === null ? "Record saved successfully" : "Record updated successfully",
    "id" => $savedId
], JSON_UNESCAPED_UNICODE);
?>