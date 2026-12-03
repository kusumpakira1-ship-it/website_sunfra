<?php
session_start();
date_default_timezone_set('Asia/Kolkata');
$session_lifetime = 172800; // 2 days in seconds

if (
    isset($_SESSION['login_time']) &&
    (time() - $_SESSION['login_time']) > $session_lifetime
) {
    session_unset();
    session_destroy();
    header("Location: ../login/login.php");
    exit;
}

$current_feature = "Attendance";

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("Location: ../login/login.php");
    exit;
}

$username = $_SESSION['username'] ?? '';
$client_id = intval($_SESSION['client_id'] ?? 0);

if ($username === '' || $client_id <= 0) {
    header("Location: ../login/login.php");
    exit;
}

function load_json_url(string $url): array
{
    $response = @file_get_contents($url);
    if ($response === false) {
        return [];
    }

    $decoded = json_decode($response, true);
    return is_array($decoded) ? $decoded : [];
}

$users = load_json_url("http://localhost/farm/sunfra/login/farm_users_list.php");
$is_admin = false;
foreach ($users as $userRow) {
    if (($userRow['username'] ?? '') === $username &&
        intval($userRow['client_id'] ?? 0) === $client_id &&
        ($userRow['status'] ?? '') === 'admin'
    ) {
        $is_admin = true;
        break;
    }
}

if (!$is_admin) {
    $features = load_json_url("http://localhost/farm/sunfra/configuration/config_supervisor_json.php?client_id=" . urlencode((string) $client_id));
    $has_feature = false;

    foreach ($features as $featureRow) {
        if (($featureRow['username'] ?? '') === $username &&
            intval($featureRow['client_id'] ?? 0) === $client_id &&
            ($featureRow['feature'] ?? '') === $current_feature
        ) {
            $has_feature = true;
            break;
        }
    }

    if (!$has_feature) {
        header("Location: /farm/sunfra/index.php");
        exit;
    }
}

$selected_date = $_GET['date'] ?? date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $selected_date)) {
    $selected_date = date('Y-m-d');
}

$masterData = load_json_url("http://localhost/farm/sunfra/attendance/labour_master_json.php?client_id=" . urlencode((string) $client_id));
$locationData = load_json_url("http://localhost/farm/sunfra/configuration/config_location_json.php?client_id=" . urlencode((string) $client_id));
$attendanceData = load_json_url("http://localhost/farm/sunfra/attendance/labour_attendance_json.php?client_id=" . urlencode((string) $client_id));

$activeLabours = [];
foreach (($masterData[(string) $client_id] ?? []) as $labourRow) {
    if (strtolower(trim($labourRow['status'] ?? '')) === 'active') {
        $name = trim($labourRow['name'] ?? '');
        if ($name !== '') {
            $activeLabours[] = $name;
        }
    }
}
sort($activeLabours, SORT_NATURAL | SORT_FLAG_CASE);

$locations = [];
foreach (($locationData[(string) $client_id] ?? []) as $locationRow) {
    $location = trim($locationRow['location'] ?? '');
    if ($location !== '') {
        $locations[] = $location;
    }
}
$locations[] = 'Others';
$locations = array_values(array_unique($locations));

$attendanceMap = [];
foreach (($attendanceData[(string) $client_id] ?? []) as $row) {
    $date = $row['date'] ?? '';
    $name = trim($row['name'] ?? '');
    if ($date === '' || $name === '') {
        continue;
    }
    $attendanceMap[$date][strtolower($name)] = [
        'id' => intval($row['id'] ?? 0),
        'status' => $row['status'] ?? '',
        'working_place' => $row['working_place'] ?? '',
    ];
}

$todayCount = count($activeLabours);
$statusOptions = ['Present', 'Absent', 'Present/2'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Staff Attendance</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;500;700&display=swap" rel="stylesheet">
    <style>
        body{font-family:'Poppins',sans-serif;background:linear-gradient(135deg,#e0f7fa,#fff);margin:0;padding:20px;color:#1f2937}
        .wrap{max-width:1400px;margin:0 auto}
        h1{text-align:center;margin:0 0 10px}
        .sub{text-align:center;margin:0 0 20px;color:#64748b}
        .panel{background:#fff;border-radius:14px;box-shadow:0 8px 20px rgba(0,0,0,.08);padding:18px;margin-bottom:20px}
        .hidden{display:none}
        .panel-title{display:flex;justify-content:space-between;gap:10px;align-items:center;flex-wrap:wrap;margin-bottom:12px}
        .panel-title h2{margin:0;font-size:20px}
        .toolbar{display:flex;flex-wrap:wrap;gap:12px;align-items:end;justify-content:space-between}
        .field{display:flex;flex-direction:column;gap:6px}
        .field input,.field select{padding:10px 12px;border:1px solid #cbd5e1;border-radius:8px;font-size:14px}
        .btn{background:#16a34a;color:#fff;border:0;border-radius:10px;padding:12px 18px;font-size:15px;cursor:pointer}
        .btn:hover{background:#15803d}
        .count{font-weight:600;color:#0f766e}
        .table-wrap{overflow:auto}
        table{width:100%;border-collapse:collapse;min-width:900px}
        th,td{border:1px solid #e2e8f0;padding:10px;text-align:left;vertical-align:middle}
        th{background:#f8fafc;position:sticky;top:0;z-index:1}
        .matrix-table{min-width:700px}
        .matrix-table th,.matrix-table td{text-align:center}
        .matrix-table th:first-child,.matrix-table td:first-child{text-align:left;position:sticky;left:0;background:#fff;z-index:2}
        .matrix-table th:first-child{background:#f8fafc;z-index:3}
        .p{color:#16a34a;font-weight:700}
        .a{color:#dc2626;font-weight:700}
        .p2{color:#0ea5e9;font-weight:700}
        .name{font-weight:600}
        .empty{padding:18px;text-align:center;color:#64748b}
        .actions{display:flex;gap:10px;flex-wrap:wrap;align-items:center}
        .filters-row{display:flex;gap:12px;flex-wrap:wrap;align-items:end;justify-content:space-between}
        .choice-stack{display:grid;grid-template-columns:repeat(auto-fit,minmax(110px,1fr));gap:8px}
        .choice-pill{display:inline-flex;align-items:center;justify-content:center;gap:8px;padding:10px 12px;border:1px solid #cbd5e1;border-radius:999px;background:#f8fafc;cursor:pointer;user-select:none;transition:.15s ease;min-height:44px}
        .choice-pill input{margin:0}
        .choice-pill span{font-size:13px;font-weight:500}
        .choice-pill:has(input:checked){border-color:#16a34a;background:#dcfce7;color:#166534}
        .status-cell,.place-cell{min-width:260px}
        .mobile-save{display:none}
        @media (max-width:700px){
            body{padding:10px}
            .wrap{max-width:100%}
            h1{font-size:26px}
            .sub{font-size:13px;margin-bottom:14px}
            .panel{padding:12px;border-radius:12px}
            .panel-title{align-items:flex-start}
            .panel-title h2{font-size:18px}
            .toolbar{flex-direction:column;align-items:stretch}
            .field{width:100%}
            .field input,.field select{width:100%;font-size:16px;min-height:46px}
            .btn{width:100%;min-height:48px;font-size:16px}
            .actions{width:100%}
            .table-wrap{
                overflow-x:auto;
                -webkit-overflow-scrolling:touch;
            }
            table{min-width:780px}
            th,td{padding:8px}
            .name{font-size:15px;line-height:1.3}
            .status-cell,.place-cell{min-width:220px}
            .choice-stack{grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;width:100%}
            .choice-pill{min-height:46px;padding:10px 8px;font-size:14px;width:100%}
            .choice-pill span{font-size:13px}
            .choice-pill input{transform:scale(1.05)}
            .desktop-save{display:none !important}
            .mobile-save{
                display:block;
                position:sticky;
                bottom:10px;
                z-index:10;
                margin-top:12px;
                background:linear-gradient(180deg,rgba(255,255,255,.4),rgba(255,255,255,.95));
                padding-top:8px;
            }
            .mobile-save .btn{box-shadow:0 10px 20px rgba(22,163,74,.22)}
        }
    </style>
</head>
<body>
<div class="wrap">
    <h1>Staff Attendance</h1>
    <p class="sub">Tap one option for status and working place, then save once.</p>

    <div style="display:flex;justify-content:flex-end;margin-bottom:14px;">
        <button type="button" class="btn" onclick="openBatchForm()">Add Data</button>
    </div>

    <div class="panel hidden" id="batchFormContainer">
    <form method="POST" action="http://localhost/farm/sunfra/attendance/labour_attendance_save.php" id="attendanceForm">
        <div class="panel-title">
            <h2>Batch Entry</h2>
            <div class="count">Total labour: <?php echo count($activeLabours); ?></div>
        </div>
        <div class="toolbar">
            <div class="actions">
                <div class="field">
                    <label for="attendance_date">Date</label>
                    <input type="date" id="attendance_date" name="attendance_date" value="<?php echo htmlspecialchars($selected_date); ?>" required>
                </div>
            </div>
        </div>

        <div style="margin-top:10px;color:#64748b;font-size:13px;">
            Working place auto-fills from the latest previous saved record when today's record is missing.
        </div>

        <input type="hidden" name="client_id" value="<?php echo htmlspecialchars((string) $client_id); ?>">

        <div class="table-wrap" style="margin-top:16px;">
            <table>
                <thead>
                    <tr>
                        <th style="width:30px;">#</th>
                        <th>Name</th>
                        <th style="width:320px;">Status</th>
                        <th style="width:420px;">Working Place</th>
                    </tr>
                </thead>
                <tbody id="attendanceBody">
                <?php if (empty($activeLabours)) : ?>
                    <tr><td class="empty" colspan="4">No active labour names found.</td></tr>
                <?php else : ?>
                    <?php foreach ($activeLabours as $index => $labourName) :
                        $lowerName = strtolower($labourName);
                        $existing = $attendanceMap[$selected_date][$lowerName] ?? ['id' => 0, 'status' => '', 'working_place' => ''];
                        $statusValue = (string) ($existing['status'] ?? '');
                        $placeValue = (string) ($existing['working_place'] ?? '');
                    ?>
                        <tr data-name="<?php echo htmlspecialchars($labourName); ?>">
                            <td data-label="#"><?php echo $index + 1; ?></td>
                            <td data-label="Name">
                                <div class="name"><?php echo htmlspecialchars($labourName); ?></div>
                                <input type="hidden" name="names[]" value="<?php echo htmlspecialchars($labourName); ?>">
                                <input type="hidden" name="row_ids[]" value="<?php echo htmlspecialchars((string) $existing['id']); ?>">
                            </td>
                            <td data-label="Status" class="status-cell">
                                <input type="hidden" name="statuses[]" class="status-value" value="<?php echo htmlspecialchars($statusValue); ?>">
                                <div class="choice-stack" data-choice-kind="status">
                                    <?php foreach ($statusOptions as $option) : ?>
                                        <label class="choice-pill">
                                            <input
                                                type="radio"
                                                name="status_choice_<?php echo $index; ?>"
                                                value="<?php echo htmlspecialchars($option); ?>"
                                                <?php echo ($statusValue === $option) ? 'checked' : ''; ?>
                                            >
                                            <span><?php echo htmlspecialchars($option); ?></span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </td>
                            <td data-label="Working Place" class="place-cell">
                                <input type="hidden" name="working_places[]" class="place-value" value="<?php echo htmlspecialchars($placeValue); ?>">
                                <div class="choice-stack" data-choice-kind="place">
                                    <?php foreach ($locations as $location) : ?>
                                        <label class="choice-pill">
                                            <input
                                                type="radio"
                                                name="place_choice_<?php echo $index; ?>"
                                                value="<?php echo htmlspecialchars($location); ?>"
                                                <?php echo ($placeValue === $location) ? 'checked' : ''; ?>
                                            >
                                            <span><?php echo htmlspecialchars($location); ?></span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="desktop-save" style="margin-top:16px;display:flex;justify-content:flex-end;">
            <button class="btn" type="submit">Save All Attendance</button>
        </div>
        <div class="mobile-save">
            <button class="btn" type="submit">Save All Attendance</button>
        </div>
    </form>
    </div>

    <div class="panel">
        <div class="panel-title">
            <h2>Attendance View</h2>
            <div class="filters-row">
                <div class="field">
                    <label for="monthFilter">Month</label>
                    <input type="month" id="monthFilter" value="<?php echo htmlspecialchars(substr($selected_date, 0, 7)); ?>">
                </div>
                <div class="field">
                    <label for="searchFilter">Search Name</label>
                    <input type="text" id="searchFilter" placeholder="Search labour">
                </div>
            </div>
        </div>
        <div class="table-wrap" id="matrixWrap"></div>
    </div>
</div>

<script>
const attendanceMap = <?php echo json_encode($attendanceMap, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
const attendanceBody = document.getElementById('attendanceBody');
const dateInput = document.getElementById('attendance_date');
const activeLabours = <?php echo json_encode($activeLabours, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
const attendanceData = <?php echo json_encode(($attendanceData[(string) $client_id] ?? []), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
const monthFilter = document.getElementById('monthFilter');
const searchFilter = document.getElementById('searchFilter');
const matrixWrap = document.getElementById('matrixWrap');
const batchFormContainer = document.getElementById('batchFormContainer');
const attendanceHistory = {};

attendanceData.forEach(item => {
    const name = String(item.name || '').trim().toLowerCase();
    if (!name) {
        return;
    }
    if (!attendanceHistory[name]) {
        attendanceHistory[name] = [];
    }
    attendanceHistory[name].push({
        date: String(item.date || ''),
        working_place: String(item.working_place || ''),
    });
});

Object.keys(attendanceHistory).forEach(name => {
    attendanceHistory[name].sort((left, right) => left.date.localeCompare(right.date));
});

function getPreviousWorkingPlace(name, dateValue) {
    const records = attendanceHistory[String(name || '').toLowerCase()] || [];
    let fallbackPlace = '';

    records.forEach(record => {
        if (record.date && record.date < dateValue && String(record.working_place || '').trim() !== '') {
            fallbackPlace = record.working_place;
        }
    });

    return fallbackPlace;
}

function syncHiddenValues(row) {
    const statusHidden = row.querySelector('.status-value');
    const placeHidden = row.querySelector('.place-value');
    const checkedStatus = row.querySelector('input[type="radio"][name^="status_choice_"]:checked');
    const checkedPlace = row.querySelector('input[type="radio"][name^="place_choice_"]:checked');

    if (statusHidden) {
        statusHidden.value = checkedStatus ? checkedStatus.value : '';
    }

    if (placeHidden) {
        placeHidden.value = checkedPlace ? checkedPlace.value : '';
    }
}

function setRowChoices(row, statusValue, placeValue) {
    row.querySelectorAll('input[type="radio"][name^="status_choice_"]').forEach(input => {
        input.checked = input.value === statusValue;
    });
    row.querySelectorAll('input[type="radio"][name^="place_choice_"]').forEach(input => {
        input.checked = input.value === placeValue;
    });
    syncHiddenValues(row);
}

function fillRowsForDate(dateValue) {
    const rows = attendanceBody.querySelectorAll('tr[data-name]');
    rows.forEach(row => {
        const name = row.getAttribute('data-name') || '';
        const record = attendanceMap[dateValue]?.[name.toLowerCase()] || null;
        const rowIdInput = row.querySelector('input[name="row_ids[]"]');

        if (record) {
            rowIdInput.value = record.id || '';
            setRowChoices(row, record.status || '', record.working_place || '');
        } else {
            rowIdInput.value = '';
            setRowChoices(row, '', getPreviousWorkingPlace(name, dateValue));
        }
    });
}

attendanceBody.addEventListener('change', (event) => {
    if (!event.target.matches('input[type="radio"]')) {
        return;
    }
    const row = event.target.closest('tr[data-name]');
    if (row) {
        syncHiddenValues(row);
    }
});

dateInput.addEventListener('change', () => {
    fillRowsForDate(dateInput.value);
});

fillRowsForDate(dateInput.value);

function openBatchForm() {
    batchFormContainer.classList.remove('hidden');
    batchFormContainer.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function renderAttendanceMatrix() {
    const selectedMonth = monthFilter.value;
    const searchText = searchFilter.value.trim().toLowerCase();

    let filteredData = attendanceData.filter(item => {
        const itemName = String(item.name || '').trim().toLowerCase();
        const itemDate = String(item.date || '');

        if (searchText && !itemName.includes(searchText)) {
            return false;
        }

        if (selectedMonth && itemDate.slice(0, 7) !== selectedMonth) {
            return false;
        }

        return activeLabours.map(n => n.toLowerCase()).includes(itemName);
    });

    const dates = [...new Set(filteredData.map(item => item.date))].sort();
    const names = [...new Set(activeLabours)]
        .filter(name => !searchText || name.toLowerCase().includes(searchText))
        .sort((a, b) => a.localeCompare(b, 'en', { sensitivity: 'base' }));

    if (!dates.length || !names.length) {
        matrixWrap.innerHTML = '<div class="empty">No attendance data found.</div>';
        return;
    }

    const statusMap = {};
    filteredData.forEach(item => {
        const name = String(item.name || '').trim();
        const date = String(item.date || '');
        const status = String(item.status || '');
        if (!statusMap[name]) statusMap[name] = {};
        statusMap[name][date] = status;
    });

    let html = '<div class="table-wrap"><table class="matrix-table"><thead><tr><th>Name</th>';
    dates.forEach(date => {
        const dayLabel = new Date(date + 'T00:00:00').getDate();
        html += `<th>${dayLabel}</th>`;
    });
    html += '<th>Total P</th></tr></thead><tbody>';

    names.forEach(name => {
        let totalPresent = 0;
        html += `<tr><td><strong>${name}</strong></td>`;
        dates.forEach(date => {
            const status = String(statusMap[name]?.[date] || '').toLowerCase();
            let display = 'A';
            let cls = 'a';
            if (status === 'present') {
                display = 'P';
                cls = 'p';
                totalPresent += 1;
            } else if (status === 'present/2') {
                display = 'P/2';
                cls = 'p2';
                totalPresent += 0.5;
            }
            html += `<td class="${cls}">${display}</td>`;
        });
        html += `<td><strong>${totalPresent}</strong></td></tr>`;
    });

    html += '</tbody></table></div>';
    matrixWrap.innerHTML = html;
}

monthFilter.addEventListener('change', renderAttendanceMatrix);
searchFilter.addEventListener('input', renderAttendanceMatrix);
renderAttendanceMatrix();
</script>
</body>
</html>
