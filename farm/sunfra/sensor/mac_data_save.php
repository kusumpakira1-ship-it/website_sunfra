<?php
date_default_timezone_set('Asia/Kolkata');

$mysqli = new mysqli(
    "localhost",
    "sunfra_farms",
    "sunfra_farms",
    "sunfra_farms"
);

if ($mysqli->connect_error) {
    die("DB_CONNECTION_FAILED");
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    die("INVALID_REQUEST_METHOD");
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$client_id = trim($_GET['client_id'] ?? '');
$mac_address = trim($_GET['mac_address'] ?? '');
$location = trim($_GET['location'] ?? '');
$type = trim($_GET['type'] ?? '');
$mac_address_name = trim($_GET['mac_address_name'] ?? '');

if ($client_id === '' || $mac_address === '' || $location === '' || $type === '' || $mac_address_name === '') {
    die("MISSING_PARAMETERS");
}

$current_date = date("Y-m-d");

if ($id > 0) {
    $stmt = $mysqli->prepare(
        "UPDATE sensor_macaddress_data
         SET client_id = ?, mac_address = ?, location = ?, type = ?, mac_address_name = ?, date = ?
         WHERE id = ?"
    );

    $stmt->bind_param(
        "isssssi",
        $client_id,
        $mac_address,
        $location,
        $type,
        $mac_address_name,
        $current_date,
        $id
    );
} else {
    $stmt = $mysqli->prepare(
        "INSERT INTO sensor_macaddress_data
         (client_id, mac_address, location, type, mac_address_name, date)
         VALUES (?, ?, ?, ?, ?, ?)"
    );

    $stmt->bind_param(
        "isssss",
        $client_id,
        $mac_address,
        $location,
        $type,
        $mac_address_name,
        $current_date
    );
}

if ($stmt->execute()) {
    echo "SUCCESS";
} else {
    echo "FAILED";
}

$stmt->close();
$mysqli->close();
?>