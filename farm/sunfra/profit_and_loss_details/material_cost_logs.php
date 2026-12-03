<?php
date_default_timezone_set('Asia/Kolkata');

$mysqli = new mysqli("localhost", "sunfra_farms", "sunfra_farms", "sunfra_farms");

if ($mysqli->connect_error) {
    die("Connection failed: " . $mysqli->connect_error);
}

$today = date('Y-m-d');

$selectSql = "SELECT name, price, client_id FROM feed_rawmaterial_price";
$selectResult = $mysqli->query($selectSql);

if (!$selectResult) {
    die("Select failed: " . $mysqli->error);
}

$insertSql = "INSERT INTO feed_rawmaterial_price_logs (name, price, client_id, `date`) VALUES (?, ?, ?, ?)";
$insertStmt = $mysqli->prepare($insertSql);

if (!$insertStmt) {
    die("Insert prepare failed: " . $mysqli->error);
}

$insertStmt->bind_param("ssis", $name, $price, $client_id, $today);

$count = 0;

while ($row = $selectResult->fetch_assoc()) {
    $name = $row['name'];
    $price = $row['price'];
    $client_id = $row['client_id'];

    if ($insertStmt->execute()) {
        $count++;
    } else {
        echo "Insert failed for name: " . $name . " - " . $insertStmt->error . "<br>";
    }
}

echo "Total rows inserted: " . $count;

$insertStmt->close();
$mysqli->close();
?>