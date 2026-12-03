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
$macAddress = "";
$clientId = "";

if (is_array($jsonInput)) {
    $id = isset($jsonInput["id"]) && $jsonInput["id"] !== "" ? (int) $jsonInput["id"] : null;
    $macAddress = trim((string) ($jsonInput["mac_address"] ?? ""));
    $clientId = trim((string) ($jsonInput["client_id"] ?? ""));
} else {
    $id = isset($_POST["id"]) && $_POST["id"] !== "" ? (int) $_POST["id"] : null;
    $macAddress = trim((string) ($_POST["mac_address"] ?? ""));
    $clientId = trim((string) ($_POST["client_id"] ?? ""));
}

if ($id === null && $macAddress === "" && $clientId === "") {
    echo json_encode(["status" => "error", "message" => "ID, MAC Address, or Client ID is required"]);
    $mysqli->close();
    exit;
}

try {
    if ($id !== null) {
        $stmt = $mysqli->prepare("DELETE FROM auto_batch_mac_address WHERE id = ?");
        if (!$stmt) {
            throw new Exception($mysqli->error);
        }
        $stmt->bind_param("i", $id);
    } elseif ($macAddress !== "") {
        $stmt = $mysqli->prepare("DELETE FROM auto_batch_mac_address WHERE mac_address = ?");
        if (!$stmt) {
            throw new Exception($mysqli->error);
        }
        $stmt->bind_param("s", $macAddress);
    } else {
        if (!is_numeric($clientId)) {
            throw new Exception("Client ID must be a number");
        }
        $clientIdInt = (int) $clientId;
        $stmt = $mysqli->prepare("DELETE FROM auto_batch_mac_address WHERE client_id = ?");
        if (!$stmt) {
            throw new Exception($mysqli->error);
        }
        $stmt->bind_param("i", $clientIdInt);
    }

    if (!$stmt->execute()) {
        throw new Exception($stmt->error);
    }

    if ($stmt->affected_rows <= 0) {
        throw new Exception("No matching record found to delete");
    }

    $stmt->close();

    echo json_encode([
        "status" => "success",
        "message" => "Record deleted successfully"
    ], JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    echo json_encode([
        "status" => "error",
        "message" => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}

$mysqli->close();
?>
