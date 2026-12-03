<?php
header('Content-Type: application/json');

$mysqli = new mysqli("localhost", "sunfra_farms", "sunfra_farms", "sunfra_farms");

if ($mysqli->connect_error) {
    echo json_encode([
        "status" => "error",
        "message" => "Connection failed: " . $mysqli->connect_error
    ]);
    exit;
}

function normalizeSheadName($name) {
    return strtolower(str_replace(' ', '_', trim($name)));
}

function quoteList(array $items, mysqli $mysqli) {
    $quoted = [];

    foreach ($items as $item) {
        $quoted[] = "'" . $mysqli->real_escape_string($item) . "'";
    }

    return implode(',', $quoted);
}

$results = [];

/*
 * Get all client IDs from sunfra_clients table
 */
$clientQuery = "SELECT client_id FROM sunfra_clients ORDER BY client_id ASC";
$clientResult = $mysqli->query($clientQuery);

if (!$clientResult) {
    echo json_encode([
        "status" => "error",
        "message" => "Failed to fetch client IDs: " . $mysqli->error
    ]);
    $mysqli->close();
    exit;
}

while ($clientRow = $clientResult->fetch_assoc()) {
    $client_id = (int)$clientRow['client_id'];

    if (!$client_id) {
        $results[] = [
            "client_id" => 0,
            "status" => "skipped",
            "message" => "Invalid client ID"
        ];
        continue;
    }

    /*
     * Fetch shead data for this client_id
     */
    $shead_url = "http://localhost/farm/sunfra/configuration/shead_chick_grower_json.php?client_id=" . $client_id;
    $shead_response = @file_get_contents($shead_url);

    if ($shead_response === false) {
        $results[] = [
            "client_id" => $client_id,
            "status" => "error",
            "message" => "Unable to fetch shead data"
        ];
        continue;
    }

    $shead_data = json_decode($shead_response, true);

    if (!is_array($shead_data)) {
        $results[] = [
            "client_id" => $client_id,
            "status" => "error",
            "message" => "Invalid JSON received from shead API"
        ];
        continue;
    }

    /*
     * Build shead list
     */
    $shead_list = [];
    foreach ($shead_data as $item) {
        if (isset($item['shead_name']) && $item['shead_name'] !== '') {
            $shead_list[] = normalizeSheadName($item['shead_name']);
        }
    }

    if (empty($shead_list)) {
        $results[] = [
            "client_id" => $client_id,
            "status" => "skipped",
            "message" => "No shead names found"
        ];
        continue;
    }

    $shead_list_str = quoteList($shead_list, $mysqli);

    /*
     * Delete zero-quantity rows for this client
     */
    $delete_null_value_query = "
        DELETE fd
        FROM feed_formula_detail fd
        JOIN (
            SELECT feed_rawMaterial_name
            FROM feed_formula_detail
            WHERE feed_formulaType IN ($shead_list_str)
              AND client_id = $client_id
            GROUP BY feed_rawMaterial_name
            HAVING SUM(quantity) = 0
        ) AS materials_to_delete
          ON fd.feed_rawMaterial_name = materials_to_delete.feed_rawMaterial_name
        WHERE fd.feed_formulaType IN ($shead_list_str)
          AND fd.client_id = $client_id
    ";

    if ($mysqli->query($delete_null_value_query)) {
        $results[] = [
            "client_id" => $client_id,
            "status" => "success",
            "message" => "Null value rows deleted successfully",
            "affected_rows" => $mysqli->affected_rows
        ];
    } else {
        $results[] = [
            "client_id" => $client_id,
            "status" => "error",
            "message" => "SQL error: " . $mysqli->error
        ];
    }
}

$clientResult->free();
$mysqli->close();

echo json_encode([
    "status" => "done",
    "results" => $results
], JSON_PRETTY_PRINT);
?>