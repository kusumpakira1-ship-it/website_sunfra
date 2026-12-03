<?php
$conn = mysqli_connect("localhost", "sunfra_farms", "sunfra_farms", "sunfra_farms");

if (!$conn) {
    die("ERROR: Could not connect. " . mysqli_connect_error());
}

date_default_timezone_set('Asia/Kolkata');

$client_id = intval($_POST['client_id'] ?? 0);
$attendance_date = $_POST['attendance_date'] ?? date('Y-m-d');
$names = $_POST['names'] ?? [];
$statuses = $_POST['statuses'] ?? [];
$working_places = $_POST['working_places'] ?? [];
$row_ids = $_POST['row_ids'] ?? [];

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $attendance_date)) {
    $attendance_date = date('Y-m-d');
}

mysqli_begin_transaction($conn);

try {
    for ($i = 0; $i < count($names); $i++) {
        $name = trim((string)($names[$i] ?? ''));
        $status = trim((string)($statuses[$i] ?? ''));
        $working_place = trim((string)($working_places[$i] ?? ''));
        $row_id = intval($row_ids[$i] ?? 0);

        if ($name === '' || $status === '' || $working_place === '') {
            continue;
        }

        $nameEsc = mysqli_real_escape_string($conn, $name);
        $statusEsc = mysqli_real_escape_string($conn, $status);
        $placeEsc = mysqli_real_escape_string($conn, $working_place);
        $dateEsc = mysqli_real_escape_string($conn, $attendance_date);

        if ($row_id > 0) {
            $sql = "UPDATE attendance SET
                        name='$nameEsc',
                        status='$statusEsc',
                        date='$dateEsc',
                        working_place='$placeEsc',
                        client_id='$client_id'
                    WHERE id=$row_id";
        } else {
            $checkSql = "SELECT id FROM attendance
                         WHERE client_id='$client_id'
                           AND date='$dateEsc'
                           AND name='$nameEsc'
                         LIMIT 1";
            $checkResult = mysqli_query($conn, $checkSql);

            if ($checkResult && mysqli_num_rows($checkResult) > 0) {
                $existing = mysqli_fetch_assoc($checkResult);
                $existingId = intval($existing['id']);
                $sql = "UPDATE attendance SET
                            status='$statusEsc',
                            working_place='$placeEsc',
                            client_id='$client_id'
                        WHERE id=$existingId";
            } else {
                $timestamp = date('Y-m-d H:i:s');
                $sql = "INSERT INTO attendance (name, status, date, working_place, timestamp, client_id)
                        VALUES ('$nameEsc', '$statusEsc', '$dateEsc', '$placeEsc', '$timestamp', '$client_id')";
            }
        }

        if (!mysqli_query($conn, $sql)) {
            throw new Exception(mysqli_error($conn));
        }
    }

    mysqli_commit($conn);
    mysqli_close($conn);
    header("Location: /farm/sunfra/attendance/labour_attendance_json_to_web.php?date=" . urlencode($attendance_date));
    exit;
} catch (Throwable $e) {
    mysqli_rollback($conn);
    mysqli_close($conn);
    die("Save failed: " . htmlspecialchars($e->getMessage()));
}
?>
