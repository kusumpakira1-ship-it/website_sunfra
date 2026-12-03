<?php
header('Content-Type: application/json');

$mysqli = new mysqli("localhost", "sunfra_farms", "sunfra_farms", "sunfra_farms");

if ($mysqli->connect_error) {
    http_response_code(500);
    echo json_encode([
        "status" => "error",
        "message" => "Database connection failed"
    ]);
    exit;
}

$date = $_GET['date'] ?? date('Y-m-d');
$client_id = isset($_GET['client_id']) ? (int)$_GET['client_id'] : 0;

if ($client_id <= 0) {
    http_response_code(400);
    echo json_encode([
        "status" => "error",
        "message" => "Missing or invalid client_id parameter"
    ]);
    exit;
}

function safeInt($value): int
{
    return is_numeric($value) ? (int)$value : 0;
}

function normalizeLocation($value): string
{
    $value = trim((string)$value);
    return $value === '' ? 'Unknown' : $value;
}

function locationKey($value): string
{
    $value = mb_strtolower(trim((string)$value));
    $value = str_replace(['_', '-', '.', '/'], ' ', $value);
    $value = preg_replace('/[^a-z0-9]+/', '', $value);
    return $value ?: 'unknown';
}

function trayToEggs(int $trays, int $looseEggs = 0, int $damagedEggs = 0): int
{
    return ($trays * 30) + $looseEggs + $damagedEggs;
}

$productionSql = "
    SELECT
        COALESCE(NULLIF(TRIM(sheadNo), ''), 'Unknown') AS location_name,
        SUM(COALESCE(no_of_trays, 0)) AS total_trays,
        SUM(COALESCE(no_of_loose_eggs, 0)) AS total_loose_eggs,
        SUM(COALESCE(no_of_damaged_eggs, 0)) AS total_damaged_eggs,
        SUM(COALESCE(NULLIF(production, ''), 0)) AS recorded_total_production
    FROM supervisor_production_shead
    WHERE client_id = ? AND DATE(`timestamp`) = ?
    GROUP BY location_name
    ORDER BY location_name ASC
";

$productionStmt = $mysqli->prepare($productionSql);
if (!$productionStmt) {
    http_response_code(500);
    echo json_encode([
        "status" => "error",
        "message" => "Failed to prepare production query"
    ]);
    exit;
}

$productionStmt->bind_param("is", $client_id, $date);
$productionStmt->execute();
$productionResult = $productionStmt->get_result();

$productionMap = [];

while ($row = $productionResult->fetch_assoc()) {
    $locationName = normalizeLocation($row['location_name']);
    $key = locationKey($locationName);

    $trays = safeInt($row['total_trays']);
    $looseEggs = safeInt($row['total_loose_eggs']);
    $damagedEggs = safeInt($row['total_damaged_eggs']);
    $recordedTotal = safeInt($row['recorded_total_production']);
    $calculatedTotal = trayToEggs($trays, $looseEggs, $damagedEggs);

    $productionMap[$key] = [
        "location_name" => $locationName,
        "production_trays" => $trays,
        "production_loose_eggs" => $looseEggs,
        "production_damaged_eggs" => $damagedEggs,
        "production_total_eggs" => $recordedTotal > 0 ? $recordedTotal : $calculatedTotal,
        "production_calculated_total_eggs" => $calculatedTotal
    ];
}

$productionStmt->close();

$godownSql = "
    SELECT
        COALESCE(NULLIF(TRIM(shead_name), ''), 'Unknown') AS location_name,
        SUM(COALESCE(no_of_eggs, 0)) AS total_eggs,
        SUM(CASE WHEN LOWER(COALESCE(type_of_eggs, '')) = 'good' THEN COALESCE(no_of_eggs, 0) ELSE 0 END) AS good_eggs,
        SUM(CASE WHEN LOWER(COALESCE(type_of_eggs, '')) = 'small' THEN COALESCE(no_of_eggs, 0) ELSE 0 END) AS small_eggs,
        SUM(CASE WHEN LOWER(COALESCE(type_of_eggs, '')) = 'big' THEN COALESCE(no_of_eggs, 0) ELSE 0 END) AS big_eggs,
        SUM(CASE WHEN LOWER(COALESCE(type_of_eggs, '')) = 'damaged' THEN COALESCE(no_of_eggs, 0) ELSE 0 END) AS damaged_eggs
    FROM egg_godown_stock
    WHERE client_id = ? AND DATE(`timestamp`) = ? AND sale IS NULL
    GROUP BY location_name
    ORDER BY location_name ASC
";

$godownStmt = $mysqli->prepare($godownSql);
if (!$godownStmt) {
    http_response_code(500);
    echo json_encode([
        "status" => "error",
        "message" => "Failed to prepare godown query"
    ]);
    exit;
}

$godownStmt->bind_param("is", $client_id, $date);
$godownStmt->execute();
$godownResult = $godownStmt->get_result();

$godownMap = [];

while ($row = $godownResult->fetch_assoc()) {
    $locationName = normalizeLocation($row['location_name']);
    $key = locationKey($locationName);

    $godownMap[$key] = [
        "location_name" => $locationName,
        "godown_total_eggs" => safeInt($row['total_eggs']),
        "good_eggs" => safeInt($row['good_eggs']),
        "small_eggs" => safeInt($row['small_eggs']),
        "big_eggs" => safeInt($row['big_eggs']),
        "damaged_eggs" => safeInt($row['damaged_eggs'])
    ];
}

$godownStmt->close();

$allKeys = array_unique(array_merge(array_keys($productionMap), array_keys($godownMap)));
sort($allKeys);

$rows = [];
$matchedCount = 0;
$mismatchCount = 0;

foreach ($allKeys as $key) {
    $production = $productionMap[$key] ?? null;
    $godown = $godownMap[$key] ?? null;

    $locationName = $production['location_name'] ?? ($godown['location_name'] ?? 'Unknown');
    $productionTotal = $production['production_total_eggs'] ?? 0;
    $godownTotal = $godown['godown_total_eggs'] ?? 0;
    $difference = $godownTotal - $productionTotal;
    $isMatched = ($productionTotal === $godownTotal);

    if ($isMatched) {
        $matchedCount++;
    } else {
        $mismatchCount++;
    }

    $rows[] = [
        "location_name" => $locationName,
        "production_total_eggs" => $productionTotal,
        "production_calculated_total_eggs" => $production['production_calculated_total_eggs'] ?? 0,
        "production_trays" => $production['production_trays'] ?? 0,
        "production_loose_eggs" => $production['production_loose_eggs'] ?? 0,
        "production_damaged_eggs" => $production['production_damaged_eggs'] ?? 0,
        "godown_total_eggs" => $godownTotal,
        "good_eggs" => $godown['good_eggs'] ?? 0,
        "small_eggs" => $godown['small_eggs'] ?? 0,
        "big_eggs" => $godown['big_eggs'] ?? 0,
        "godown_damaged_eggs" => $godown['damaged_eggs'] ?? 0,
        "difference" => $difference,
        "status" => $isMatched ? "Matched" : "Not Matched",
        "alert_type" => $isMatched ? "success" : "danger",
        "message" => $isMatched
            ? "Stock matched for {$locationName}."
            : "This particular shed stock is not matching for {$locationName}. Production total is {$productionTotal} eggs, godown total is {$godownTotal} eggs, difference is {$difference} eggs."
    ];
}

$summary = [
    "total_locations" => count($rows),
    "matched_locations" => $matchedCount,
    "mismatched_locations" => $mismatchCount
];

$overallAlert = $mismatchCount > 0
    ? [
        "type" => "danger",
        "title" => "Stock mismatch found",
        "message" => "One or more shed locations are not matching. Please review the highlighted locations below."
    ]
    : [
        "type" => "success",
        "title" => "All stock matched",
        "message" => "Production stock and godown stock are matching for all locations."
    ];

echo json_encode([
    "status" => "success",
    "date" => $date,
    "client_id" => $client_id,
    "summary" => $summary,
    "alert" => $overallAlert,
    "data" => $rows
], JSON_PRETTY_PRINT);
?>
