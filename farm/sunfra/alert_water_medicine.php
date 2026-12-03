<?php
session_start();
$session_lifetime = 172800; // 2 days in seconds

if (
    isset($_SESSION['login_time']) &&
    (time() - $_SESSION['login_time']) > $session_lifetime
) {
    session_unset();
    session_destroy();
    header("Location: login/login.php");
    exit;
}
date_default_timezone_set('Asia/Kolkata');

$DB_HOST = "localhost";
$DB_USER = "sunfra_farms";
$DB_PASS = "sunfra_farms";
$DB_NAME = "sunfra_farms";

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("Location: login/login.php");
    exit;
}

$client_id = (int)($_SESSION['client_id'] ?? 0);
$today = date('Y-m-d');

if ($client_id <= 0) {
    die("Invalid client ID.");
}

$mysqli = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
if ($mysqli->connect_error) {
    die("Database connection failed: " . $mysqli->connect_error);
}

function normalize_key($value) {
    $value = strtolower(trim((string)$value));
    $value = preg_replace('/[^a-z0-9]+/', '', $value);
    return $value ?? '';
}

function safe_value($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function get_table_columns($mysqli, $table) {
    $columns = [];
    $stmt = $mysqli->prepare("
        SELECT COLUMN_NAME
        FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = ?
        ORDER BY ORDINAL_POSITION
    ");
    if (!$stmt) return $columns;
    $stmt->bind_param('s', $table);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $columns[] = $row['COLUMN_NAME'];
    }
    $stmt->close();
    return $columns;
}

function pick_column(array $availableColumns, array $candidates) {
    foreach ($candidates as $candidate) {
        if (in_array($candidate, $availableColumns, true)) return $candidate;
    }
    return null;
}

function fetch_table_rows($mysqli, $table, $clientId = null, $fromDate = null, $toDate = null) {
    $availableColumns = get_table_columns($mysqli, $table);
    $placeCol = pick_column($availableColumns, ['place', 'location', 'shed', 'shed_name', 'shedname', 'site', 'area']);
    $nameCol = pick_column($availableColumns, ['name', 'medicine_name', 'item_name', 'product_name', 'medicine']);
    $qtyCol = pick_column($availableColumns, ['quantity', 'qty', 'amount', 'medicine_quantity']);
    $tsCol = pick_column($availableColumns, ['timestamp', 'created_at', 'datetime', 'date_time', 'entry_time']);
    $descCol = pick_column($availableColumns, ['description', 'remarks', 'note']);
    $clientCol = pick_column($availableColumns, ['client_id', 'clientid']);

    if ($placeCol === null || $qtyCol === null || $tsCol === null) return [];

    $sql = "SELECT id, `{$placeCol}` AS place, " .
        ($nameCol ? "`{$nameCol}` AS name" : "'' AS name") . ", " .
        "`{$qtyCol}` AS quantity, `{$tsCol}` AS timestamp, " .
        ($descCol ? "`{$descCol}` AS description" : "NULL AS description") . ", " .
        ($clientCol ? "`{$clientCol}` AS client_id" : "NULL AS client_id") .
        " FROM `$table` WHERE 1=1";
    $types = '';
    $params = [];

    if ($clientId !== null && $clientId !== '' && $clientCol !== null) {
        $sql .= " AND client_id = ?";
        $types .= 'i';
        $params[] = (int)$clientId;
    }

    if ($fromDate !== null && $fromDate !== '') {
        $sql .= " AND `{$tsCol}` >= ?";
        $types .= 's';
        $params[] = $fromDate . " 00:00:00";
    }

    if ($toDate !== null && $toDate !== '') {
        $sql .= " AND `{$tsCol}` < DATE_ADD(?, INTERVAL 1 DAY)";
        $types .= 's';
        $params[] = $toDate . " 00:00:00";
    }

    $sql .= " ORDER BY `{$tsCol}` ASC, id ASC";
    $stmt = $mysqli->prepare($sql);
    if (!$stmt) return [];
    if ($types !== '') $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
    $rows = [];
    while ($row = $result->fetch_assoc()) {
        $rows[] = $row;
    }
    $stmt->close();
    return $rows;
}

function add_rows_to_aggregate(&$agg, $rows, $side) {
    foreach ($rows as $row) {
        $place = trim((string)($row['place'] ?? ''));
        $name = trim((string)($row['name'] ?? ''));
        $clientId = (string)($row['client_id'] ?? '');
        $quantity = (float)($row['quantity'] ?? 0);
        $key = normalize_key($clientId) . '|' . normalize_key($place) . '|' . normalize_key($name);

        if (!isset($agg[$key])) {
            $agg[$key] = [
                'client_id' => $clientId,
                'place_raw' => $place,
                'name_raw' => $name,
                'place_norm' => normalize_key($place),
                'name_norm' => normalize_key($name),
                'supervisor_qty' => 0.0,
                'godown_qty' => 0.0,
                'supervisor_rows' => 0,
                'godown_rows' => 0,
            ];
        }

        if ($side === 'supervisor') {
            $agg[$key]['supervisor_qty'] += $quantity;
            $agg[$key]['supervisor_rows']++;
        } else {
            $agg[$key]['godown_qty'] += $quantity;
            $agg[$key]['godown_rows']++;
        }
    }
}

function build_place_totals($agg) {
    $places = [];
    foreach ($agg as $row) {
        $placeKey = $row['client_id'] . '|' . $row['place_norm'];
        if (!isset($places[$placeKey])) {
            $places[$placeKey] = [
                'place_raw' => $row['place_raw'],
                'place_norm' => $row['place_norm'],
                'supervisor_qty' => 0.0,
                'godown_qty' => 0.0,
            ];
        }
        $places[$placeKey]['supervisor_qty'] += $row['supervisor_qty'];
        $places[$placeKey]['godown_qty'] += $row['godown_qty'];
    }
    return $places;
}

$selectedDate = $_GET['date'] ?? $today;

$supervisorRows = fetch_table_rows($mysqli, 'supervisor_water_medicine', $client_id, $selectedDate, $selectedDate);
$godownRows = fetch_table_rows($mysqli, 'water_medicine', $client_id, $selectedDate, $selectedDate);

$aggregate = [];
add_rows_to_aggregate($aggregate, $supervisorRows, 'supervisor');
add_rows_to_aggregate($aggregate, $godownRows, 'godown');

$comparisonRows = [];
$matchedCount = 0;
$mismatchCount = 0;
$onlySupervisorCount = 0;
$onlyGodownCount = 0;
$supervisorTotal = 0.0;
$godownTotal = 0.0;

foreach ($aggregate as $row) {
    $diff = round($row['supervisor_qty'] - $row['godown_qty'], 2);
    $status = 'MATCH';

    if ($row['supervisor_rows'] > 0 && $row['godown_rows'] > 0) {
        if (abs($diff) < 0.00001) {
            $matchedCount++;
        } else {
            $status = 'QUANTITY MISMATCH';
            $mismatchCount++;
        }
    } elseif ($row['supervisor_rows'] > 0) {
        $status = 'ONLY SUPERVISOR';
        $onlySupervisorCount++;
    } else {
        $status = 'ONLY GODOWN';
        $onlyGodownCount++;
    }

    $supervisorTotal += $row['supervisor_qty'];
    $godownTotal += $row['godown_qty'];
    $comparisonRows[] = [
        'place' => $row['place_raw'] ?: '-',
        'name' => $row['name_raw'] ?: '-',
        'supervisor_qty' => $row['supervisor_qty'],
        'godown_qty' => $row['godown_qty'],
        'difference' => $diff,
        'status' => $status,
        'supervisor_rows' => $row['supervisor_rows'],
        'godown_rows' => $row['godown_rows'],
        'normalized_place' => $row['place_norm'],
        'normalized_name' => $row['name_norm'],
    ];
}

usort($comparisonRows, function ($a, $b) {
    return ($a['normalized_place'] . '|' . $a['normalized_name']) <=> ($b['normalized_place'] . '|' . $b['normalized_name']);
});

$placeTotals = build_place_totals($aggregate);
usort($placeTotals, fn($a, $b) => $a['place_norm'] <=> $b['place_norm']);

$mysqli->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Water Medicine Comparison</title>
  <style>
    :root {
      --bg1: #f5f8ff;
      --bg2: #eefbf7;
      --surface: rgba(255,255,255,0.95);
      --surface-2: rgba(250,252,255,0.98);
      --line: rgba(15,23,42,0.08);
      --text: #152033;
      --muted: #64748b;
      --primary: #0f766e;
      --secondary: #2563eb;
      --good: #16a34a;
      --warn: #d97706;
      --bad: #dc2626;
      --shadow: 0 16px 40px rgba(15,23,42,0.10);
    }

    * { box-sizing: border-box; }

    body {
      margin: 0;
      min-height: 100vh;
      font-family: "Segoe UI", Tahoma, Arial, sans-serif;
      color: var(--text);
      background:
        radial-gradient(circle at top left, rgba(15,118,110,0.10), transparent 32%),
        radial-gradient(circle at top right, rgba(37,99,235,0.10), transparent 34%),
        linear-gradient(135deg, var(--bg1), var(--bg2));
    }

    .page {
      width: min(1520px, calc(100% - 24px));
      margin: 12px auto 24px;
    }

    .topbar {
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 12px;
      flex-wrap: wrap;
      margin-bottom: 14px;
    }

    .brand h1 {
      margin: 0;
      font-size: clamp(24px, 3vw, 36px);
      letter-spacing: -0.04em;
    }

    .brand p {
      margin: 4px 0 0;
      color: var(--muted);
      font-size: 14px;
    }

    .topbar-right {
      display: flex;
      align-items: end;
      gap: 10px;
      flex-wrap: wrap;
    }

    .date-mini {
      display: grid;
      gap: 6px;
    }

    .date-mini label {
      color: #334155;
      font-size: 12px;
      font-weight: 800;
      letter-spacing: 0.08em;
      text-transform: uppercase;
    }

    .date-mini input {
      min-width: 180px;
      padding: 12px 14px;
      border-radius: 14px;
      border: 1px solid rgba(15,23,42,0.12);
      background: #fff;
      color: var(--text);
      outline: none;
    }

    .date-mini input:focus {
      border-color: rgba(15,118,110,0.45);
      box-shadow: 0 0 0 4px rgba(15,118,110,0.10);
    }

    .hero, .section {
      background: var(--surface);
      border: 1px solid var(--line);
      border-radius: 24px;
      box-shadow: var(--shadow);
    }

    .hero {
      padding: 18px;
      margin-bottom: 14px;
    }

    .hero-copy h2 {
      margin: 0;
      font-size: 18px;
      letter-spacing: -0.03em;
    }

    .hero-copy p {
      margin: 6px 0 0;
      color: var(--muted);
      line-height: 1.55;
      font-size: 14px;
      max-width: 960px;
    }

    .hero-grid {
      display: grid;
      grid-template-columns: repeat(4, minmax(0, 1fr));
      gap: 12px;
      margin-top: 14px;
    }

    .metric {
      background: var(--surface-2);
      border: 1px solid rgba(15,23,42,0.06);
      border-radius: 18px;
      padding: 14px;
      min-height: 112px;
    }

    .metric .k {
      color: var(--muted);
      font-size: 12px;
      letter-spacing: 0.08em;
      text-transform: uppercase;
      margin-bottom: 8px;
      font-weight: 700;
    }

    .metric .v {
      font-size: 24px;
      font-weight: 900;
      letter-spacing: -0.03em;
    }

    .metric .note {
      margin-top: 8px;
      color: var(--muted);
      font-size: 12px;
      line-height: 1.5;
    }

    .metric.good .v { color: var(--good); }
    .metric.bad .v { color: var(--bad); }
    .metric.warn .v { color: var(--warn); }


    .content {
      display: grid;
      grid-template-columns: 1.55fr 0.95fr;
      gap: 14px;
      align-items: start;
    }

    .stack {
      display: grid;
      gap: 14px;
    }

    .section {
      overflow: hidden;
    }

    .section-head {
      padding: 16px 18px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 12px;
      border-bottom: 1px solid var(--line);
      background: rgba(247,250,255,0.72);
    }

    .section-head h2 {
      margin: 0;
      font-size: 18px;
      letter-spacing: -0.03em;
    }

    .section-head span {
      color: var(--muted);
      font-size: 13px;
    }

    .table-wrap {
      overflow: auto;
    }

    table {
      width: 100%;
      border-collapse: collapse;
      min-width: 1000px;
    }

    th, td {
      padding: 12px 14px;
      border-bottom: 1px solid rgba(15,23,42,0.06);
      text-align: left;
      vertical-align: top;
      font-size: 14px;
    }

    th {
      color: #1f2937;
      text-transform: uppercase;
      letter-spacing: 0.08em;
      font-size: 12px;
      background: rgba(240,248,255,0.95);
      position: sticky;
      top: 0;
      z-index: 1;
    }

    tbody tr:hover td {
      background: rgba(15,118,110,0.03);
    }

    .pill {
      display: inline-flex;
      align-items: center;
      padding: 6px 10px;
      border-radius: 999px;
      font-size: 12px;
      font-weight: 800;
      border: 1px solid transparent;
      white-space: nowrap;
    }

    .pill.match { background: rgba(22,163,74,0.10); color: #166534; border-color: rgba(22,163,74,0.18); }
    .pill.mismatch { background: rgba(217,119,6,0.10); color: #92400e; border-color: rgba(217,119,6,0.18); }
    .pill.only-s { background: rgba(37,99,235,0.10); color: #1d4ed8; border-color: rgba(37,99,235,0.18); }
    .pill.only-g { background: rgba(220,38,38,0.10); color: #b91c1c; border-color: rgba(220,38,38,0.18); }

    .muted { color: var(--muted); }
    .small { font-size: 12px; }

    .summary-list {
      display: grid;
      gap: 12px;
      padding: 18px;
    }

    .summary-item {
      padding: 14px;
      border-radius: 18px;
      background: var(--surface-2);
      border: 1px solid rgba(15,23,42,0.06);
    }

    .summary-item .title {
      color: #1f2937;
      font-size: 12px;
      text-transform: uppercase;
      letter-spacing: 0.08em;
      font-weight: 800;
      margin-bottom: 6px;
    }

    .summary-item .value {
      font-size: 24px;
      font-weight: 900;
      letter-spacing: -0.03em;
      margin-bottom: 6px;
    }

    .summary-item .desc {
      color: var(--muted);
      font-size: 12px;
      line-height: 1.5;
    }

    @media (max-width: 1100px) {
      .hero-grid,
      .content {
        grid-template-columns: 1fr;
      }
    }

    @media (max-width: 720px) {
      .page {
        width: min(100% - 12px, 1520px);
      }

      .hero-grid {
        grid-template-columns: 1fr;
      }

      .topbar {
        align-items: flex-start;
      }
      .topbar-right {
        width: 100%;
      }
      .date-mini {
        width: 100%;
      }
      .date-mini input {
        width: 100%;
        min-width: 0;
      }
    }
  </style>
</head>
<body>
  <div class="page">
    <div class="topbar">
      <div class="brand">
        <h1>Water Medicine Comparison</h1>
        <p>Friendly comparison dashboard for supervisor and godown records.</p>
      </div>
      <form class="topbar-right" method="get" id="dateForm">
        <div class="date-mini">
          <label for="date">Date</label>
          <input id="date" type="date" name="date" value="<?= safe_value($selectedDate) ?>">
        </div>
      </form>
    </div>

    <div class="hero">
      <div class="hero-copy">
        <h2>Simple view of matches, mismatches, and missing entries</h2>
      </div>
      <div class="hero-grid">
        <div class="metric">
          <div class="k">Supervisor Total</div>
          <div class="v"><?= number_format($supervisorTotal, 2) ?></div>
          <div class="note">Total quantity recorded on the supervisor side.</div>
        </div>
        <div class="metric">
          <div class="k">Godown Total</div>
          <div class="v"><?= number_format($godownTotal, 2) ?></div>
          <div class="note">Total quantity recorded on the godown side.</div>
        </div>
        <div class="metric good">
          <div class="k">Matched Items</div>
          <div class="v"><?= number_format($matchedCount) ?></div>
          <div class="note">Rows where quantity matches on both sides.</div>
        </div>
        <div class="metric bad">
          <div class="k">Issues Found</div>
          <div class="v"><?= number_format($mismatchCount + $onlySupervisorCount + $onlyGodownCount) ?></div>
          <div class="note">Mismatch and missing rows combined.</div>
        </div>
      </div>
    </div>

    <div class="content">
      <section class="section">
        <div class="section-head">
          <div>
            <h2>Medicine Comparison</h2>
          </div>
          <span class="muted small"><?= number_format(count($comparisonRows)) ?> rows</span>
        </div>
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Place</th>
                <th>Name</th>
                <th>Supervisor Qty</th>
                <th>Godown Qty</th>
                <th>Difference</th>
                <th>Status</th>
                <th>Supervisor Rows</th>
                <th>Godown Rows</th>
              </tr>
            </thead>
            <tbody>
              <?php if (!$comparisonRows): ?>
                <tr>
                  <td colspan="8" class="muted">No data found for the selected filters.</td>
                </tr>
              <?php else: ?>
                <?php foreach ($comparisonRows as $row): ?>
                  <?php
                    $statusClass = 'match';
                    if ($row['status'] === 'QUANTITY MISMATCH') $statusClass = 'mismatch';
                    if ($row['status'] === 'ONLY SUPERVISOR') $statusClass = 'only-s';
                    if ($row['status'] === 'ONLY GODOWN') $statusClass = 'only-g';
                  ?>
                  <tr>
                    <td>
                      <div><?= safe_value($row['place']) ?></div>
                      <div class="muted small">Norm: <?= safe_value($row['normalized_place']) ?></div>
                    </td>
                    <td>
                      <div><?= safe_value($row['name']) ?></div>
                      <div class="muted small">Norm: <?= safe_value($row['normalized_name']) ?></div>
                    </td>
                    <td><?= number_format((float)$row['supervisor_qty'], 2) ?></td>
                    <td><?= number_format((float)$row['godown_qty'], 2) ?></td>
                    <td><?= number_format((float)$row['difference'], 2) ?></td>
                    <td><span class="pill <?= $statusClass ?>"><?= safe_value($row['status']) ?></span></td>
                    <td><?= number_format((int)$row['supervisor_rows']) ?></td>
                    <td><?= number_format((int)$row['godown_rows']) ?></td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </section>

      <div class="stack">
        <section class="section">
          <div class="section-head">
            <div>
              <h2>Quick Summary</h2>
            </div>
            <span class="muted small">At a glance</span>
          </div>
          <div class="summary-list">
            <div class="summary-item">
              <div class="title">Match Rate</div>
              <div class="value">
                <?= number_format((($matchedCount + $mismatchCount + $onlySupervisorCount + $onlyGodownCount) > 0 ? ($matchedCount / max(1, ($matchedCount + $mismatchCount + $onlySupervisorCount + $onlyGodownCount)) * 100) : 0), 1) ?>%
              </div>
              <div class="desc">How much of the comparison is fully matched.</div>
            </div>
            <div class="summary-item">
              <div class="title">Mismatch Total</div>
              <div class="value"><?= number_format($mismatchCount) ?></div>
              <div class="desc">Rows where both sides exist but the quantity is different.</div>
            </div>
            <div class="summary-item">
              <div class="title">Missing On Supervisor</div>
              <div class="value"><?= number_format($onlySupervisorCount) ?></div>
              <div class="desc">Rows present only in supervisor records.</div>
            </div>
            <div class="summary-item">
              <div class="title">Missing On Godown</div>
              <div class="value"><?= number_format($onlyGodownCount) ?></div>
              <div class="desc">Rows present only in godown records.</div>
            </div>
          </div>
        </section>

        <section class="section">
          <div class="section-head">
            <div>
              <h2>Place Summary</h2>
            </div>
            <span class="muted small"><?= number_format(count($placeTotals)) ?> places</span>
          </div>
          <div class="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>Place</th>
                  <th>Supervisor Total</th>
                  <th>Godown Total</th>
                  <th>Difference</th>
                  <th>Status</th>
                </tr>
              </thead>
              <tbody>
                <?php if (!$placeTotals): ?>
                  <tr>
                    <td colspan="5" class="muted">No place summary available.</td>
                  </tr>
                <?php else: ?>
                  <?php foreach ($placeTotals as $place): ?>
                    <?php
                      $diff = round($place['supervisor_qty'] - $place['godown_qty'], 2);
                      $status = abs($diff) < 0.00001 ? 'MATCH' : 'MISMATCH';
                      $statusClass = abs($diff) < 0.00001 ? 'match' : 'mismatch';
                    ?>
                    <tr>
                      <td>
                        <div><?= safe_value($place['place_raw']) ?></div>
                        <div class="muted small">Norm: <?= safe_value($place['place_norm']) ?></div>
                      </td>
                      <td><?= number_format((float)$place['supervisor_qty'], 2) ?></td>
                      <td><?= number_format((float)$place['godown_qty'], 2) ?></td>
                      <td><?= number_format((float)$diff, 2) ?></td>
                      <td><span class="pill <?= $statusClass ?>"><?= safe_value($status) ?></span></td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </section>
      </div>
    </div>
  </div>
  <script>
    const dateInput = document.getElementById("date");
    const dateForm = document.getElementById("dateForm");

    dateInput.addEventListener("change", () => {
      if (dateInput.value) {
        dateForm.submit();
      }
    });
  </script>
</body>
</html>
