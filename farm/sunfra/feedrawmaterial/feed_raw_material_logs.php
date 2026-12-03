<?php
date_default_timezone_set('Asia/Kolkata');

$mysqli = new mysqli("localhost", "sunfra_farms", "sunfra_farms", "sunfra_farms");

if ($mysqli->connect_error) {
    die("Connection failed: " . $mysqli->connect_error);
}

$today = date('Y-m-d');

$sql = "SELECT id, name, stock, metric, type, days, client_id FROM feed_rawmaterial";
$result = $mysqli->query($sql);

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {

        $insert = $mysqli->prepare("
            INSERT INTO feed_raw_material_logs
            (name, stock, metric, type, days, client_id, date)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");

        if (!$insert) {
            die("Prepare failed: " . $mysqli->error);
        }

        $insert->bind_param(
            "sdsssis",
            $row['name'],
            $row['stock'],
            $row['metric'],
            $row['type'],
            $row['days'],
            $row['client_id'],
            $today
        );

        if (!$insert->execute()) {
            echo "Failed for ID " . $row['id'] . ": " . $insert->error . "<br>";
        } else {
            echo "Inserted ID " . $row['id'] . "<br>";
        }

        $insert->close();
    }
} else {
    echo "No rows found in feed_rawmaterial.";
}

$mysqli->close();
?>