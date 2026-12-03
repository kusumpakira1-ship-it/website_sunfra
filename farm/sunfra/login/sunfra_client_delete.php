<?php
header("Content-Type: application/json");

$input = json_decode(file_get_contents("php://input"), true);

if (!$input) {
    echo json_encode(["status" => "error", "message" => "Invalid input"]);
    exit;
}

$mysqli = new mysqli("localhost", "sunfra_farms", "sunfra_farms", "sunfra_farms");
if ($mysqli->connect_error) {
    echo json_encode(["status" => "error", "message" => "DB connection failed"]);
    exit;
}

$client_id = trim($input["client_id"] ?? "");
$username = trim($input["username"] ?? "");

if ($client_id === "" && $username === "") {
    echo json_encode(["status" => "error", "message" => "Client ID or username is required"]);
    exit;
}

$identifierField = $client_id !== "" ? "client_id" : "username";
$identifierValue = $client_id !== "" ? $client_id : $username;
$identifierValue = $mysqli->real_escape_string($identifierValue);

$mysqli->begin_transaction();

try {
    if ($identifierField === "client_id") {
        $deleteClients = "DELETE FROM sunfra_clients WHERE client_id = '$identifierValue'";
        $deleteUsers = "DELETE FROM farm_users WHERE client_id = '$identifierValue'";
    } else {
        $deleteClients = "DELETE FROM sunfra_clients WHERE username = '$identifierValue'";
        $deleteUsers = "DELETE FROM farm_users WHERE username = '$identifierValue'";
    }

    if (!$mysqli->query($deleteClients)) {
        throw new Exception("Failed to delete from sunfra_clients");
    }

    if (!$mysqli->query($deleteUsers)) {
        throw new Exception("Failed to delete from farm_users");
    }

    if ($mysqli->affected_rows < 0) {
        throw new Exception("Deletion failed");
    }

    $mysqli->commit();
    echo json_encode(["status" => "success", "message" => "Client deleted successfully"]);
} catch (Exception $e) {
    $mysqli->rollback();
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}

$mysqli->close();
?>
