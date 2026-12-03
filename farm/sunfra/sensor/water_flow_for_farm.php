<?php
date_default_timezone_set('Asia/Kolkata');

$mysqli = new mysqli("localhost", "sunfra_farms", "sunfra_farms", "sunfra_farms");
if ($mysqli->connect_error) {
    die("Database connection failed: " . $mysqli->connect_error);
}

$normalizeMac = function (?string $value): ?string {
    if ($value === null) {
        return null;
    }
    $value = strtoupper(trim($value));
    if ($value === '') {
        return null;
    }

    if (preg_match('/(?:[0-9A-F]{2}[-:]){5}[0-9A-F]{2}/', $value, $match)) {
        return str_replace(':', '-', $match[0]);
    }

    return null;
};

$indicatorMac = "08-3A-8D-D3-72-1F";
$indicatorLabel = "Indicator";

$flashMessage = null;
$flashType = "success";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['new_mac_address'])) {
    $newMacInput = (string)$_POST['new_mac_address'];
    $newMac = $normalizeMac($newMacInput);

    if ($newMac === null) {
        $flashMessage = "Please enter a valid MAC address.";
        $flashType = "error";
    } else {
        $checkStmt = $mysqli->prepare("
            SELECT id
            FROM mac_address_water_flow
            WHERE UPPER(REPLACE(REPLACE(mac_address, ':', '-'), ' ', '')) = ?
            LIMIT 1
        ");

        if ($checkStmt) {
            $normalizedForLookup = str_replace(' ', '', $newMac);
            $checkStmt->bind_param("s", $normalizedForLookup);
            $checkStmt->execute();
            $existing = $checkStmt->get_result()->fetch_assoc();
            $checkStmt->close();

            if ($existing) {
                $flashMessage = "That MAC address already exists in the device list.";
                $flashType = "error";
            } else {
                $insertStmt = $mysqli->prepare("
                    INSERT INTO mac_address_water_flow (mac_address)
                    VALUES (?)
                ");

                if ($insertStmt) {
                    $insertStmt->bind_param("s", $newMac);
                    if ($insertStmt->execute()) {
                        $insertStmt->close();
                        $redirectQuery = $_GET;
                        $redirectQuery['msg'] = 'mac_added';
                        $redirectQuery['mac_address'] = $_GET['mac_address'] ?? 'ALL';
                        $redirectQuery['date'] = $_GET['date'] ?? date('Y-m-d');
                        $redirectQuery['ppl'] = $_GET['ppl'] ?? '65';
                        header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?') . '?' . http_build_query($redirectQuery));
                        exit;
                    }
                    $flashMessage = "Database insert failed: " . $insertStmt->error;
                    $flashType = "error";
                    $insertStmt->close();
                } else {
                    $flashMessage = "Unable to prepare insert statement: " . $mysqli->error;
                    $flashType = "error";
                }
            }
        } else {
            $flashMessage = "Unable to check for existing MAC addresses: " . $mysqli->error;
            $flashType = "error";
        }
    }
}

$waterFlowDevices = [];
$deviceSql = "
SELECT DISTINCT mac_address
FROM mac_address_water_flow
WHERE mac_address IS NOT NULL
  AND TRIM(mac_address) <> ''
ORDER BY mac_address ASC
";

$deviceStmt = $mysqli->prepare($deviceSql);
if ($deviceStmt) {
    $deviceStmt->execute();
    $deviceResult = $deviceStmt->get_result();
    while ($deviceRow = $deviceResult->fetch_assoc()) {
        $mac = $normalizeMac((string)($deviceRow['mac_address'] ?? ''));
        if ($mac !== null && $mac !== $indicatorMac) {
            $waterFlowDevices[$mac] = $mac;
        }
    }
    $deviceStmt->close();
}

$macAddressList = array_keys($waterFlowDevices);

$today = date("Y-m-d");
$selectedDate = $_GET['date'] ?? $today;
$selectedMac = $_GET['mac_address'] ?? "ALL";
$pulsesPerLiter = isset($_GET['ppl']) ? (float)$_GET['ppl'] : 65.0;

if (isset($_GET['msg']) && $_GET['msg'] === 'mac_added') {
    $flashMessage = "New MAC address saved successfully.";
    $flashType = "success";
}

if ($selectedMac !== "ALL" && !in_array($selectedMac, $macAddressList, true)) {
    $selectedMac = "ALL";
}

$sql = "
SELECT timestamp, mac_address, COALESCE(pulsecount, 0) AS pulsecount
FROM water_flow_meter_expo
WHERE timestamp >= ?
  AND timestamp < DATE_ADD(?, INTERVAL 1 DAY)
  AND mac_address IS NOT NULL
  AND TRIM(mac_address) <> ''
";

$params = [$selectedDate, $selectedDate];
$types = "ss";

if ($selectedMac !== "ALL") {
    $sql .= " AND UPPER(mac_address) LIKE CONCAT('%', ?, '%') ";
    $params[] = $selectedMac;
    $types .= "s";
}

$sql .= "
ORDER BY timestamp ASC, id ASC
";

$stmt = $mysqli->prepare($sql);
if (!$stmt) {
    die("Query prepare failed: " . $mysqli->error);
}

$stmt->bind_param($types, ...$params);
$stmt->execute();
$res = $stmt->get_result();

$rowsMap = [];
$grandPulses = 0;
$grandLiters = 0.0;
$grandRows = 0;
$grandNonZero = 0;

while ($r = $res->fetch_assoc()) {
    $mac = $normalizeMac((string)($r['mac_address'] ?? ''));
    if ($mac === null || $mac === $indicatorMac) {
        continue;
    }

    if ($selectedMac !== "ALL" && $mac !== $selectedMac) {
        continue;
    }

    $timestamp = (string)($r['timestamp'] ?? '');
    $flowDate = $timestamp !== '' ? date('Y-m-d', strtotime($timestamp)) : $selectedDate;
    $pulsecount = (int)($r['pulsecount'] ?? 0);
    $key = $flowDate . '|' . $mac;

    if (!isset($rowsMap[$key])) {
        $rowsMap[$key] = [
            'flow_date' => $flowDate,
            'mac_address' => $mac,
            'last_timestamp' => $timestamp,
            'total_pulses' => 0,
            'total_rows' => 0,
            'non_zero_rows' => 0,
        ];
    }

    if ($timestamp !== '' && strtotime($timestamp) > strtotime((string)$rowsMap[$key]['last_timestamp'])) {
        $rowsMap[$key]['last_timestamp'] = $timestamp;
    }

    $rowsMap[$key]['total_pulses'] += $pulsecount;
    $rowsMap[$key]['total_rows'] += 1;
    $rowsMap[$key]['non_zero_rows'] += ($pulsecount > 0 ? 1 : 0);
}
$stmt->close();

$rows = [];
foreach ($rowsMap as $row) {
    $row['total_liters'] = round($row['total_pulses'] / $pulsesPerLiter, 3);
    $grandPulses += (int)$row['total_pulses'];
    $grandLiters += (float)$row['total_liters'];
    $grandRows += (int)$row['total_rows'];
    $grandNonZero += (int)$row['non_zero_rows'];
    $rows[] = $row;
}

usort($rows, function ($a, $b) {
    $dateCompare = strcmp((string)$a['flow_date'], (string)$b['flow_date']);
    if ($dateCompare !== 0) {
        return $dateCompare;
    }
    return strcmp((string)$a['mac_address'], (string)$b['mac_address']);
});

// Latest received row for the selected MAC or for all allowed MACs
$lastSql = "
SELECT id, timestamp, mac_address, pulsecount
FROM water_flow_meter_expo
WHERE mac_address IS NOT NULL
  AND TRIM(mac_address) <> ''
";
$lastParams = [];
$lastTypes = "";
if ($selectedMac !== "ALL") {
    $lastSql .= " AND UPPER(mac_address) LIKE CONCAT('%', ?, '%') ";
    $lastParams[] = $selectedMac;
    $lastTypes .= "s";
}

$lastSql .= " ORDER BY timestamp DESC LIMIT 1";

$lastTimestamp = null;
$lastId = null;
$lastMac = null;
$lastPulsecount = null;
$lastStmt = $mysqli->prepare($lastSql);
if ($lastStmt) {
    if ($lastTypes !== "") {
        $lastStmt->bind_param($lastTypes, ...$lastParams);
    }
    $lastStmt->execute();
    $lastResult = $lastStmt->get_result()->fetch_assoc();
    $lastId = $lastResult['id'] ?? null;
    $lastTimestamp = $lastResult['timestamp'] ?? null;
    $lastMac = $normalizeMac((string)($lastResult['mac_address'] ?? ''));
    $lastPulsecount = $lastResult['pulsecount'] ?? null;
    $lastStmt->close();
}

$indicatorSql = "
SELECT id, mac_address, value, timestamp
FROM indicator_reading
WHERE UPPER(mac_address) LIKE CONCAT('%', ?, '%')
ORDER BY id DESC
LIMIT 1
";

$indicatorLastId = null;
$indicatorLastMac = null;
$indicatorLastValue = null;
$indicatorLastTimestamp = null;

$indicatorStmt = $mysqli->prepare($indicatorSql);
if ($indicatorStmt) {
    $indicatorStmt->bind_param("s", $indicatorMac);
    $indicatorStmt->execute();
    $indicatorResult = $indicatorStmt->get_result()->fetch_assoc();
    $indicatorLastId = $indicatorResult['id'] ?? null;
    $indicatorLastMac = $normalizeMac((string)($indicatorResult['mac_address'] ?? ''));
    $indicatorLastValue = $indicatorResult['value'] ?? null;
    $indicatorLastTimestamp = $indicatorResult['timestamp'] ?? null;
    $indicatorStmt->close();
}

$mysqli->close();
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Water Flow Dashboard</title>
<style>
:root{
    --bg:#f2f6fb; --card:#ffffff; --text:#0f172a; --muted:#64748b;
    --line:#e2e8f0; --brand:#0ea5e9; --brand2:#0284c7; --ok:#10b981;
}
*{box-sizing:border-box}
body{
    margin:0;
    font-family:"Trebuchet MS","Segoe UI",Tahoma,sans-serif;
    color:var(--text);
    background:
        radial-gradient(circle at 10% 10%, #dff4ff 0%, transparent 35%),
        radial-gradient(circle at 90% 15%, #e3fff4 0%, transparent 30%),
        var(--bg);
}
.wrapper{max-width:1120px;margin:28px auto;padding:0 16px}
.topbar{
    background:linear-gradient(120deg,var(--brand),var(--brand2));
    color:#fff;border-radius:16px;padding:20px;box-shadow:0 10px 30px rgba(2,132,199,.25);
}
.topbar h1{margin:0 0 6px;font-size:26px}
.topbar p{margin:0;opacity:.95}
.topbar-row{
    display:flex;
    justify-content:space-between;
    gap:12px;
    align-items:flex-end;
    flex-wrap:wrap;
}
.date-box{
    display:grid;
    gap:6px;
    min-width:220px;
}
.date-box label{
    font-size:12px;
    font-weight:700;
    letter-spacing:.3px;
    text-transform:uppercase;
    color:rgba(255,255,255,.9);
}
.date-box input{
    width:100%;
    border:none;
    border-radius:10px;
    padding:10px 12px;
    font-size:14px;
    background:#fff;
    color:var(--text);
}
.panel{
    background:var(--card);margin-top:16px;border:1px solid var(--line);border-radius:14px;padding:16px;
}
.flash{
    margin-bottom:14px;
    padding:12px 14px;
    border-radius:12px;
    font-weight:700;
}
.flash.success{background:#ecfdf5;color:#065f46;border:1px solid #a7f3d0}
.flash.error{background:#fef2f2;color:#991b1b;border:1px solid #fecaca}
.add-device{
    display:grid;
    grid-template-columns:1fr auto;
    gap:12px;
    align-items:end;
    margin-bottom:14px;
}
.filter-grid{display:grid;grid-template-columns:repeat(3,minmax(130px,1fr));gap:12px;align-items:end}
label{
    display:block;font-size:12px;font-weight:700;letter-spacing:.3px;color:var(--muted);margin-bottom:6px;text-transform:uppercase;
}
input,select,button{
    width:100%;border:1px solid #cbd5e1;border-radius:10px;padding:10px 12px;font-size:14px;background:#fff;
}
.stats{
    display:grid;
    grid-template-columns:repeat(5,minmax(160px,1fr));
    gap:12px;
    margin-top:14px
}
.stat{
    background:#fff;border:1px solid var(--line);border-left:5px solid var(--brand);border-radius:12px;padding:12px;
}
.stat .k{font-size:12px;color:var(--muted);text-transform:uppercase;font-weight:700}
.stat .v{margin-top:4px;font-size:22px;font-weight:800}
.stat.green{border-left-color:var(--ok)}
.table-card{margin-top:16px;background:#fff;border:1px solid var(--line);border-radius:14px;overflow:hidden}
.table-head{padding:12px 14px;border-bottom:1px solid var(--line);font-weight:700;color:#0c4a6e;background:#f8fcff}
.table-wrap{overflow:auto}
table{width:100%;border-collapse:collapse;min-width:780px}
th,td{padding:12px;border-bottom:1px solid #eef2f7;text-align:left}
th{background:#fcfdff;color:#334155;font-size:13px;text-transform:uppercase;letter-spacing:.3px}
tr:hover td{background:#f8fbff}
.badge{
    display:inline-block;padding:4px 8px;border-radius:999px;font-size:12px;font-weight:700;background:#e0f2fe;color:#075985;
}
.empty{padding:18px;color:var(--muted)}
@media (max-width:920px){
    .add-device{grid-template-columns:1fr}
    .filter-grid{grid-template-columns:1fr 1fr}
    .stats{grid-template-columns:1fr 1fr}
}
@media (max-width:560px){
    .add-device,.filter-grid,.stats{grid-template-columns:1fr}
    .date-box{width:100%}
}
</style>
</head>
<body>
<div class="wrapper">
    <div class="topbar">
        <div class="topbar-row">
            <div>
                <h1>Water Flow Dashboard</h1>
        <p>Timezone: Asia/Kolkata | Pulse-based daily usage | Indicator latest reading shown separately</p>
            </div>
            <form method="get" class="date-box" id="dateForm">
                <label for="date">Date</label>
                <input type="hidden" name="mac_address" value="<?= htmlspecialchars($selectedMac) ?>">
                <input type="hidden" name="ppl" value="<?= htmlspecialchars((string)$pulsesPerLiter) ?>">
                <input type="date" id="date" name="date" value="<?= htmlspecialchars($selectedDate) ?>">
            </form>
        </div>
    </div>

    <div class="panel">
        <?php if ($flashMessage !== null): ?>
            <div class="flash <?= htmlspecialchars($flashType) ?>"><?= htmlspecialchars($flashMessage) ?></div>
        <?php endif; ?>

        <form method="post" class="add-device">
            <div>
                <label for="new_mac_address">New MAC Address</label>
                <input
                    type="text"
                    id="new_mac_address"
                    name="new_mac_address"
                    placeholder="Example: 5D-7E-24-33-4F-C4"
                    maxlength="254"
                    required
                >
            </div>
            <div>
                <button type="submit">Add MAC Address</button>
            </div>
        </form>

        <form method="get" id="filterForm">
            <input type="hidden" name="date" value="<?= htmlspecialchars($selectedDate) ?>">
            <div class="filter-grid">
                <div>
                    <label>Mac Address</label>
                    <select name="mac_address">
                        <option value="ALL" <?= $selectedMac === "ALL" ? "selected" : "" ?>>ALL</option>
                        <?php foreach ($waterFlowDevices as $m => $type): ?>
                            <option value="<?= htmlspecialchars($m) ?>" <?= $m === $selectedMac ? 'selected' : '' ?>>
                                <?= htmlspecialchars($m) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label>Pulses / Liter</label>
                    <input type="number" step="0.001" name="ppl" value="<?= htmlspecialchars((string)$pulsesPerLiter) ?>" required>
                </div>
            </div>
        </form>

        <div class="stats">
            <div class="stat">
                <div class="k">Selected MAC</div>
                <div class="v" style="font-size:16px"><?= htmlspecialchars($selectedMac) ?></div>
            </div>
            <div class="stat green">
                <div class="k">Last Received</div>
                <div class="v" style="font-size:15px;line-height:1.25"><?= htmlspecialchars($lastTimestamp ?? 'N/A') ?></div>
                <div class="k" style="margin-top:8px">ID: <?= htmlspecialchars($lastId !== null ? (string)$lastId : 'N/A') ?></div>
                <div class="k">MAC: <?= htmlspecialchars($lastMac ?? 'N/A') ?></div>
                <div class="k">Value: <?= htmlspecialchars($lastPulsecount !== null ? (string)$lastPulsecount : 'N/A') ?></div>
            </div>
            <div class="stat">
                <div class="k">Total Pulses</div>
                <div class="v"><?= number_format($grandPulses) ?></div>
            </div>
            <div class="stat green">
                <div class="k">Total Liters</div>
                <div class="v"><?= number_format($grandLiters, 3) ?></div>
            </div>
            <div class="stat">
                <div class="k">Active Rows (pulse > 0)</div>
                <div class="v"><?= number_format($grandNonZero) ?></div>
            </div>
            <div class="stat green">
                <div class="k">Indicator Last Reading</div>
                <div class="v" style="font-size:14px;line-height:1.25"><?= htmlspecialchars($indicatorLastTimestamp ?? 'N/A') ?></div>
                <div class="k" style="margin-top:8px">ID: <?= htmlspecialchars($indicatorLastId !== null ? (string)$indicatorLastId : 'N/A') ?></div>
                <div class="k">MAC: <?= htmlspecialchars($indicatorLastMac ?? $indicatorMac) ?></div>
                <div class="k">Value: <?= htmlspecialchars($indicatorLastValue ?? 'N/A') ?></div>
            </div>
        </div>
    </div>

    <div class="table-card">
        <div class="table-head">Daily Breakdown</div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Last Received</th>
                        <th>MAC Address</th>
                        <th>Total Pulses</th>
                        <th>Total Liters</th>
                        <th>Total Rows</th>
                        <th>Non-zero Rows</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$rows): ?>
                    <tr><td colspan="6" class="empty">No data found for selected range.</td></tr>
                <?php else: foreach ($rows as $r): ?>
                    <tr>
                        <td><span class="badge"><?= htmlspecialchars($r['last_timestamp'] ?? $r['flow_date']) ?></span></td>
                        <td><?= htmlspecialchars($r['mac_address']) ?></td>
                        <td><?= number_format((int)$r['total_pulses']) ?></td>
                        <td><?= number_format((float)$r['total_liters'], 3) ?></td>
                        <td><?= number_format((int)$r['total_rows']) ?></td>
                        <td><?= number_format((int)$r['non_zero_rows']) ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
const dateInput = document.getElementById("date");
const dateForm = document.getElementById("dateForm");
const filterForm = document.getElementById("filterForm");
const macSelect = filterForm.querySelector('select[name="mac_address"]');
const pplInput = filterForm.querySelector('input[name="ppl"]');
dateInput.addEventListener("change", () => {
    if (dateInput.value) {
        dateForm.submit();
    }
});
macSelect.addEventListener("change", () => filterForm.submit());
pplInput.addEventListener("change", () => filterForm.submit());
</script>
</body>
</html>
