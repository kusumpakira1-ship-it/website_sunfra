<?php
$sessionStarted = session_status() === PHP_SESSION_ACTIVE;
if (!$sessionStarted) {
    session_start();
}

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

date_default_timezone_set('Asia/Kolkata');

$current_feature = "Shead Supervisor";

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("Location: ../login/login.php");
    exit;
}

$username = $_SESSION['username'] ?? '';
$client_id = $_SESSION['client_id'] ?? 0;

if (empty($username) || !$client_id) {
    header("Location: ../login/login.php");
    exit;
}

$shead_url = "http://localhost/farm/sunfra/configuration/shead_chick_grower_json.php?client_id=" . urlencode((string)$client_id);
$shead_response = @file_get_contents($shead_url);
$shead_list = [];

if ($shead_response !== false) {
    $shead_data = json_decode($shead_response, true);
    if (is_array($shead_data)) {
        foreach ($shead_data as $item) {
            if (isset($item['shead_name']) && trim((string)$item['shead_name']) !== '') {
                $shead_list[] = str_replace(' ', '_', trim((string)$item['shead_name']));
            }
        }
    }
}

$medicine_url = "http://localhost/farm/sunfra/feedrawmaterial/feed_raw_material_json.php?client_id=" . urlencode((string)$client_id);
$medicine_response = @file_get_contents($medicine_url);
$medicine_list = [];

if ($medicine_response !== false) {
    $medicine_data = json_decode($medicine_response, true);
    if (is_array($medicine_data)) {
        $feed_items = $medicine_data[(string)$client_id] ?? $medicine_data[$client_id] ?? $medicine_data['data'] ?? [];
        if (is_array($feed_items)) {
            foreach ($feed_items as $item) {
                if (
                    isset($item['type'], $item['name']) &&
                    trim((string)$item['type']) === 'Water Medicine' &&
                    trim((string)$item['name']) !== ''
                ) {
                    $medicine_list[] = trim((string)$item['name']);
                }
            }
        }
    }
}

$pageTitle = 'Supervisor Water Medicine';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --bg1: #0f172a;
            --bg2: #1d4ed8;
            --card: rgba(255, 255, 255, 0.12);
            --border: rgba(255, 255, 255, 0.18);
        }
        body {
            min-height: 100vh;
            background:
                radial-gradient(circle at top left, rgba(59, 130, 246, 0.35), transparent 28%),
                radial-gradient(circle at top right, rgba(14, 165, 233, 0.28), transparent 22%),
                linear-gradient(135deg, var(--bg1), #111827 45%, #0f172a);
            color: #e5e7eb;
        }
        .glass-card {
            background: var(--card);
            backdrop-filter: blur(18px);
            border: 1px solid var(--border);
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.25);
        }
        .hero-badge {
            background: linear-gradient(135deg, #38bdf8, #2563eb);
        }
        .form-control, .form-select {
            background-color: rgba(15, 23, 42, 0.7);
            color: #f8fafc;
            border-color: rgba(255, 255, 255, 0.15);
        }
        .form-control:focus, .form-select:focus {
            background-color: rgba(15, 23, 42, 0.9);
            color: #fff;
            border-color: #38bdf8;
            box-shadow: 0 0 0 0.2rem rgba(56, 189, 248, 0.15);
        }
        .table-wrap {
            max-height: 420px;
            overflow: auto;
        }
        .table thead th {
            position: sticky;
            top: 0;
            z-index: 1;
            background: #0f172a;
            color: #e2e8f0;
        }
        .table td, .table th {
            vertical-align: middle;
        }
        .soft-muted {
            color: rgba(226, 232, 240, 0.72);
        }
        .pill {
            display: inline-flex;
            align-items: center;
            gap: .4rem;
            padding: .45rem .8rem;
            border-radius: 999px;
            background: rgba(255,255,255,0.08);
            border: 1px solid rgba(255,255,255,0.12);
            color: #e2e8f0;
        }
        .btn-primary {
            background: linear-gradient(135deg, #38bdf8, #2563eb);
            border: none;
        }
        .btn-primary:hover {
            filter: brightness(1.05);
        }
        .btn-outline-light:hover {
            color: #0f172a;
        }
        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            width: 280px;
            height: 100vh;
            overflow-y: auto;
            background: rgba(8, 15, 30, 0.96);
            border-right: 1px solid rgba(255, 255, 255, 0.1);
            padding: 18px 14px;
            z-index: 1030;
            transition: width 0.25s ease;
        }
        .sidebar a,
        .sidebar .attendance-toggle,
        .sidebar .toggle-btn {
            width: 100%;
            display: flex;
            align-items: center;
            gap: 12px;
            color: #e2e8f0;
            text-decoration: none;
            border: 0;
            background: transparent;
            border-radius: 14px;
            padding: 12px 14px;
            margin-bottom: 8px;
            transition: background 0.2s ease, transform 0.2s ease;
        }
        .sidebar a:hover,
        .sidebar .attendance-toggle:hover,
        .sidebar .toggle-btn:hover {
            background: rgba(255, 255, 255, 0.08);
            transform: translateX(2px);
        }
        .sidebar .toggle-btn {
            justify-content: flex-start;
            font-weight: 600;
        }
        .sidebar .label {
            white-space: nowrap;
        }
        .attendance-dropdown {
            margin-bottom: 8px;
        }
        .attendance-submenu {
            display: none;
            padding-left: 12px;
            margin-bottom: 10px;
        }
        .attendance-submenu.show {
            display: block;
        }
        .attendance-submenu button {
            width: 100%;
            text-align: left;
            border: 0;
            border-radius: 12px;
            padding: 10px 12px;
            margin: 6px 0;
            color: #dbeafe;
            background: rgba(255, 255, 255, 0.05);
        }
        .attendance-submenu button:hover {
            background: rgba(56, 189, 248, 0.18);
        }
        .page-shell {
            margin-left: 280px;
            transition: margin-left 0.25s ease;
        }
        .sidebar-collapsed .sidebar {
            width: 86px;
        }
        .sidebar-collapsed .page-shell {
            margin-left: 86px;
        }
        .sidebar-collapsed .sidebar .label,
        .sidebar-collapsed .attendance-submenu {
            display: none !important;
        }
        .sidebar-collapsed .sidebar a,
        .sidebar-collapsed .sidebar .attendance-toggle,
        .sidebar-collapsed .sidebar .toggle-btn {
            justify-content: center;
        }
        .sidebar-collapsed .sidebar .toggle-btn {
            padding-inline: 10px;
        }
        .sidebar-collapsed .sidebar .toggle-btn i {
            margin-right: 0;
        }
        .sidebar .active-link {
            background: linear-gradient(135deg, rgba(56, 189, 248, 0.28), rgba(37, 99, 235, 0.28));
            border: 1px solid rgba(56, 189, 248, 0.25);
        }
        @media (max-width: 992px) {
            .sidebar {
                width: 86px;
            }
            .page-shell {
                margin-left: 86px;
            }
            .sidebar .label,
            .attendance-submenu {
                display: none !important;
            }
            .sidebar a,
            .sidebar .attendance-toggle,
            .sidebar .toggle-btn {
                justify-content: center;
            }
        }
        @media (max-width: 768px) {
            .sidebar {
                width: 280px;
                padding: 18px 14px;
                transform: translateX(-100%);
                transition: transform 0.25s ease;
                box-shadow: 0 20px 50px rgba(0, 0, 0, 0.35);
            }
            .page-shell,
            .sidebar-collapsed .page-shell {
                margin-left: 0;
            }
            .sidebar .label {
                display: inline !important;
            }
            .sidebar a,
            .sidebar .attendance-toggle,
            .sidebar .toggle-btn {
                justify-content: flex-start;
                padding: 12px 14px;
            }
            .attendance-submenu {
                display: none !important;
            }
            .container.py-5 {
                padding-left: 1rem !important;
                padding-right: 1rem !important;
                padding-top: 1rem !important;
                padding-bottom: 1rem !important;
            }
            .action-row {
                flex-direction: column;
            }
            .action-row .btn {
                width: 100%;
            }
            .toolbar-row {
                width: 100%;
                flex-direction: column;
                align-items: stretch;
            }
            .toolbar-row .form-control {
                min-width: 0 !important;
                width: 100%;
            }
            .table {
                font-size: 0.88rem;
            }
            .mobile-menu-btn {
                display: inline-flex;
                position: fixed;
                top: 14px;
                left: 14px;
                z-index: 1045;
                align-items: center;
                gap: 10px;
                border: 0;
                border-radius: 14px;
                padding: 12px 16px;
                background: rgba(8, 15, 30, 0.96);
                color: #e2e8f0;
                box-shadow: 0 12px 30px rgba(0, 0, 0, 0.28);
            }
            body.sidebar-open .sidebar {
                transform: translateX(0);
            }
            body.sidebar-open .page-shell {
                filter: blur(0);
            }
        }
    </style>
</head>
<body>
<button class="mobile-menu-btn d-none" id="mobileSidebarToggleBtn" type="button" aria-label="Open menu" title="Open menu">
    <i class="fas fa-bars"></i>
    <span>Menu</span>
</button>
<div class="sidebar" id="sidebar">
  <button class="toggle-btn" id="sidebarToggleBtn" aria-label="Toggle menu" title="Toggle menu" type="button">
    <i class="fas fa-bars"></i>
    <span class="label">Menu</span>
  </button>
  <a href="http://localhost/farm/sunfra/index.php"><i class="fas fa-home"></i><span class="label">My Dashboard</span></a>
  <a href="http://localhost/farm/sunfra/batch/batch_json_to_web.php"><i class="fas fa-globe"></i><span class="label">Batch</span></a>
  <a href="http://localhost/farm/sunfra/sensor/iot_web_page.php"><i class="fas fa-microchip"></i><span class="label">IOT</span></a>
  <a href="http://localhost/farm/sunfra/weighbridge/weighbridge_json_to_web.php"><i class="fas fa-truck"></i><span class="label">WeighBridge</span></a>
  <a href="http://localhost/farm/sunfra/tractor_production_mortality/tractor_production_mortality_json_to_web.php"><i class="fas fa-tractor"></i><span class="label">Tractor Production</span></a>

  <div class="attendance-dropdown">
    <a onclick="toggleAttendance()" class="attendance-toggle" href="javascript:void(0)">
      <i class="fas fa-user-check"></i>
      <span class="label">Attendance <i class="fas fa-caret-down" style="margin-left: 5px;"></i></span>
    </a>
    <div class="attendance-submenu" id="attendanceSubmenu">
      <button type="button" onclick="location.href='http://localhost/farm/sunfra/attendance/labour_master_json_to_web.php'">👷‍♂️ Staff Details</button>
      <button type="button" onclick="location.href='http://localhost/farm/sunfra/attendance/labour_attendance_json_to_web.php'">📅 Staff Attendance</button>
      <button type="button" onclick="location.href='http://localhost/farm/sunfra/attendance/assigned_master_json_to_web.php'">📝 Assigned Master</button>
    </div>
  </div>
	<div class="attendance-dropdown">
	  <a onclick="toggleShed()" class="attendance-toggle" href="javascript:void(0)">
		<i class="fas fa-users-cog"></i>
		<span class="label">Shead Supervisor <i class="fas fa-caret-down" style="margin-left: 5px;"></i></span>
	  </a>
	  <div class="attendance-submenu" id="shedSubmenu">
		<button type="button" onclick="location.href='http://localhost/farm/sunfra/supervisor/supervisor_feed_feeding_shead_json_to_web.php'">🥣 Feed Feeding Shead</button>
		<button type="button" onclick="location.href='http://localhost/farm/sunfra/supervisor/supervisor_shead_mortality_json_to_web.php'">💀 Shead Mortality</button>
		<button type="button" onclick="location.href='http://localhost/farm/sunfra/supervisor/supervisor_shead_production_json_to_web.php'">📦 Production Shead</button>
		<button type="button" onclick="location.href='http://localhost/farm/sunfra/supervisor/supervisor_birds_weight_json_to_web.php'">🐥 Birds Weight</button>
		<button onclick="location.href='http://localhost/farm/sunfra/supervisor/supervisor_water_medicine_web.php'">💧💊 Water Medicine</button>
	  </div>
	</div>
  <div class="attendance-dropdown">
    <a onclick="toggleFeedPlant()" class="attendance-toggle" href="javascript:void(0)">
      <i class="fas fa-industry"></i>
      <span class="label">Feed Plant Supervisor <i class="fas fa-caret-down" style="margin-left: 5px;"></i></span>
    </a>
    <div class="attendance-submenu" id="feedPlantSubmenu">
      <button type="button" onclick="location.href='http://localhost/farm/sunfra/feed_formula/feed_formula_json_to_web.php'">⚙️ Feed Formula</button>
      <button type="button" onclick="location.href='http://localhost/farm/sunfra/feedrawmaterial/feed_raw_material_json_to_web.php'">📥 Feed Raw Material</button>
      <button type="button" onclick="location.href='http://localhost/farm/sunfra/feedrawmaterial/feed_to_shead_json_to_web.php'">🚚 Feed Material To Shead</button>
      <button type="button" class="active-link" onclick="location.href='http://localhost/farm/sunfra/feedrawmaterial/water_medicine_json_to_web.php'">🧪 Water Medicine</button>
	  <button onclick="location.href='http://localhost/farm/sunfra/feedrawmaterial/dosing_pump_live_dashboard.php'">⚙️💧 Dosing Pump System</button>
		<button onclick="location.href='http://localhost/farm/sunfra/sensor/water_monitoring_ui.php'">💦📊 Water Monitoring System</button>
    </div>
  </div>

  <div class="attendance-dropdown">
    <a onclick="toggleEggGodown()" class="attendance-toggle" href="javascript:void(0)">
      <i class="fas fa-warehouse"></i>
      <span class="label">Egg Godown <i class="fas fa-caret-down" style="margin-left: 5px;"></i></span>
    </a>
    <div class="attendance-submenu" id="eggGodownSubmenu">
      <button type="button" onclick="location.href='http://localhost/farm/sunfra/egg_godown/egg_godown_stock_json_to_web.php'">🥚 Egg Production From Shead</button>
      <button type="button" onclick="location.href='http://localhost/farm/sunfra/egg_godown/egg_godown_sale_json_to_web.php'">💰 Eggs for Sale</button>
      <button type="button" onclick="location.href='http://localhost/farm/sunfra/egg_godown/egg_weight_json_to_web.php'">⚖️ Egg Weight</button>
    	<button type="button" onclick="location.href='http://localhost/farm/sunfra/egg_godown/egg_damaged_json_to_web.php'">⚖️ Weekly Egg Damages</button>
    </div>
  </div>

  <div class="attendance-dropdown">
    <a onclick="toggleProfitLoss()" class="attendance-toggle" href="javascript:void(0)">
      <i class="fas fa-chart-line"></i>
      <span class="label">Profit & Loss <i class="fas fa-caret-down" style="margin-left: 5px;"></i></span>
    </a>
    <div class="attendance-submenu" id="profitLossSubmenu">
       <button onclick="location.href='http://localhost/farm/sunfra/profit_and_loss_details/material_cost_json_to_web.php'">Feed Material Price</button>
      <button onclick="location.href='http://localhost/farm/sunfra/profit_and_loss_details/egg_cutting_json_to_web.php'">Egg Price Per Piece</button>
      <button onclick="location.href='http://localhost/farm/sunfra/profit_and_loss_details/profit_loss_json_to_web.php'">Profit & Loss Summary</button>
      <button onclick="location.href='http://localhost/farm/sunfra/profit_and_loss_details/summary_report_json_to_web.php'">Summary Report</button>
      <button onclick="location.href='http://localhost/farm/sunfra/profit_and_loss_details/vaccination_json_to_web.php'">Vaccination</button>
      <button onclick="location.href='http://localhost/farm/sunfra/profit_and_loss_details/labour_salary_json_to_web.php'">Staff Salary</button>
	  <button onclick="location.href='http://localhost/farm/sunfra/profit_and_loss_details/birds_shifting_json_to_web.php'">Birds Shifting</button>
	  <button onclick="location.href='http://localhost/farm/sunfra/profit_and_loss_details/litter_json_to_web.php'">Litter</button>
    </div>
  </div>

  <a href="http://localhost/farm/sunfra/task/task_status.php"><i class="fas fa-tasks"></i><span class="label">Task Status</span></a>
  <a href="http://localhost/farm/sunfra/login/client_user_json_to_web.php"><i class="fas fa-user-plus"></i><span class="label">Registration</span></a>
  <a href="http://localhost/farm/sunfra/configuration/configuration.php"><i class="fas fa-cogs"></i><span class="label">Configuration</span></a>
  <a href="https://sunfra.com"><i class="fas fa-life-ring"></i><span class="label">Support</span></a>
  <a href="http://localhost/farm/sunfra/login/logout.php"><i class="fas fa-sign-out-alt"></i><span class="label">Logout</span></a>
</div>

<div class="page-shell">
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-12 col-xl-11">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
                <div>
                    <div class="pill mb-3"><i class="fa-solid fa-vial"></i> Water Medicine Entry</div>
                    <h1 class="display-6 fw-semibold mb-2">Supervisor Water Medicine Dashboard</h1>
                </div>
            </div>

            <div class="row g-4">
                <div class="col-lg-5">
                    <div class="card glass-card text-white rounded-4">
                        <div class="card-body p-4 p-lg-4">
                            <div class="d-flex align-items-center justify-content-between mb-3">
                                <h2 class="h4 mb-0"><i class="fa-solid fa-pen-to-square me-2"></i>Add Record</h2>
                            </div>

                            <div id="alertBox" class="alert d-none" role="alert"></div>

                            <form id="medicineForm" class="row g-3">
                                <div class="col-12">
                                    <label for="shead_name" class="form-label">Shead Name</label>
                                    <select class="form-select" id="shead_name" name="shead_name" required>
                                        <option value="">Select shead name</option>
                                        <?php if (!empty($shead_list)): ?>
                                            <?php foreach ($shead_list as $sheadName): ?>
                                                <option value="<?php echo htmlspecialchars($sheadName, ENT_QUOTES, 'UTF-8'); ?>">
                                                    <?php echo htmlspecialchars($sheadName, ENT_QUOTES, 'UTF-8'); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <option value="" disabled>No sheads available</option>
                                        <?php endif; ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label for="quantity" class="form-label">Quantity</label>
                                    <input type="number" step="0.01" class="form-control" id="quantity" name="quantity" placeholder="0.00" required>
                                </div>
                                <div class="col-12">
                                    <label for="medicine_name" class="form-label">Medicine Name</label>
                                    <select class="form-select" id="medicine_name" name="medicine_name" required>
                                        <option value="">Select medicine name</option>
                                        <?php if (!empty($medicine_list)): ?>
                                            <?php foreach ($medicine_list as $medicineName): ?>
                                                <option value="<?php echo htmlspecialchars($medicineName, ENT_QUOTES, 'UTF-8'); ?>">
                                                    <?php echo htmlspecialchars($medicineName, ENT_QUOTES, 'UTF-8'); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <option value="" disabled>No water medicines available</option>
                                        <?php endif; ?>
                                    </select>
                                </div>
                                <div class="col-12 d-flex gap-2 pt-2 action-row">
                                    <button type="submit" class="btn btn-primary px-4">
                                        <span id="saveText"><i class="fa-solid fa-floppy-disk me-2"></i>Save Record</span>
                                        <span id="saveSpinner" class="spinner-border spinner-border-sm ms-2 d-none" aria-hidden="true"></span>
                                    </button>
                                    <button type="button" id="resetBtn" class="btn btn-outline-light px-4">Reset</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <div class="col-lg-7">
                    <div class="card glass-card text-white rounded-4">
                        <div class="card-body p-4">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
                                <div>
                                    <h2 class="h4 mb-1"><i class="fa-solid fa-table-list me-2"></i>Saved Data</h2>
                                </div>
                                <div class="d-flex gap-2 toolbar-row">
                                    <input type="text" id="searchBox" class="form-control form-control-sm" style="min-width: 220px;" placeholder="Search records...">
                                    <button type="button" id="refreshBtn" class="btn btn-outline-light btn-sm">
                                        <i class="fa-solid fa-rotate me-1"></i> Refresh
                                    </button>
                                </div>
                            </div>

                            <div class="table-wrap rounded-4 border border-light border-opacity-10">
                                <table class="table table-dark table-hover mb-0 align-middle" id="dataTable">
                                    <thead>
                                        <tr>
                                            <th style="width: 70px;">ID</th>
                                            <th>Shead Name</th>
                                            <th style="width: 120px;">Quantity</th>
                                            <th>Medicine Name</th>
                                            <th style="width: 180px;">Date</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tableBody">
                                        <tr>
                                            <td colspan="5" class="text-center py-5 soft-muted">Loading data...</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</div>

<script>
const jsonUrl = `supervisor_water_medicine_json.php?client_id=<?php echo (int)$client_id; ?>`;
const saveUrl = 'supervisor_water_medicine_save.php';
const form = document.getElementById('medicineForm');
const alertBox = document.getElementById('alertBox');
const tableBody = document.getElementById('tableBody');
const searchBox = document.getElementById('searchBox');
const refreshBtn = document.getElementById('refreshBtn');
const resetBtn = document.getElementById('resetBtn');
const saveSpinner = document.getElementById('saveSpinner');
const saveText = document.getElementById('saveText');
const sidebar = document.getElementById('sidebar');
const sidebarToggleBtn = document.getElementById('sidebarToggleBtn');
const mobileSidebarToggleBtn = document.getElementById('mobileSidebarToggleBtn');
const attendanceSubmenu = document.getElementById('attendanceSubmenu');
const shedSubmenu = document.getElementById('shedSubmenu');
const feedPlantSubmenu = document.getElementById('feedPlantSubmenu');
const eggGodownSubmenu = document.getElementById('eggGodownSubmenu');
const profitLossSubmenu = document.getElementById('profitLossSubmenu');

let allRows = [];

function closeSubmenus() {
    [attendanceSubmenu, shedSubmenu, feedPlantSubmenu, eggGodownSubmenu, profitLossSubmenu].forEach(menu => {
        if (menu) {
            menu.classList.remove('show');
        }
    });
}

function toggleAttendance() {
    closeSubmenus();
    attendanceSubmenu.classList.toggle('show');
}

function toggleShed() {
    closeSubmenus();
    shedSubmenu.classList.toggle('show');
}

function toggleFeedPlant() {
    closeSubmenus();
    feedPlantSubmenu.classList.toggle('show');
}

function toggleEggGodown() {
    closeSubmenus();
    eggGodownSubmenu.classList.toggle('show');
}

function toggleProfitLoss() {
    closeSubmenus();
    profitLossSubmenu.classList.toggle('show');
}

sidebarToggleBtn?.addEventListener('click', () => {
    document.body.classList.toggle('sidebar-collapsed');
    closeSubmenus();
});

function syncMobileLayout() {
    if (window.matchMedia('(max-width: 768px)').matches) {
        document.body.classList.remove('sidebar-collapsed');
        document.body.classList.remove('sidebar-open');
        mobileSidebarToggleBtn?.classList.remove('d-none');
    } else {
        mobileSidebarToggleBtn?.classList.add('d-none');
        document.body.classList.remove('sidebar-open');
    }
}

syncMobileLayout();
window.addEventListener('resize', syncMobileLayout);

mobileSidebarToggleBtn?.addEventListener('click', () => {
    document.body.classList.toggle('sidebar-open');
    closeSubmenus();
});

document.addEventListener('click', (event) => {
    if (!sidebar.contains(event.target) && !mobileSidebarToggleBtn?.contains(event.target)) {
        closeSubmenus();
    }
});

function showAlert(message, type = 'success') {
    alertBox.className = `alert alert-${type}`;
    alertBox.textContent = message;
    alertBox.classList.remove('d-none');
}

function hideAlert() {
    alertBox.classList.add('d-none');
}

function escapeHtml(value) {
    return String(value ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
}

function formatDateOnly(value) {
    const text = String(value ?? '').trim();
    if (!text) {
        return '';
    }
    return text.includes(' ') ? text.split(' ')[0] : text;
}

function renderTable(rows) {
    if (!rows.length) {
        tableBody.innerHTML = `<tr><td colspan="5" class="text-center py-5 soft-muted">No records found.</td></tr>`;
        return;
    }

    tableBody.innerHTML = rows.map(row => `
        <tr>
            <td>${escapeHtml(row.id)}</td>
            <td>${escapeHtml(row.shead_name)}</td>
            <td><span class="badge text-bg-info text-dark">${escapeHtml(row.quantity)}</span></td>
            <td>${escapeHtml(row.medicine_name)}</td>
            <td>${escapeHtml(formatDateOnly(row.timestamp))}</td>
        </tr>
    `).join('');
}

function filterRows() {
    const term = searchBox.value.trim().toLowerCase();
    if (!term) {
        renderTable(allRows);
        return;
    }

    const filtered = allRows.filter(row => {
        const haystack = [
            row.id,
            row.shead_name,
            row.quantity,
            row.client_id,
            row.medicine_name,
            row.timestamp
        ].join(' ').toLowerCase();
        return haystack.includes(term);
    });

    renderTable(filtered);
}

async function loadData() {
        tableBody.innerHTML = `<tr><td colspan="5" class="text-center py-5 soft-muted">Loading data...</td></tr>`;
    try {
        const response = await fetch(jsonUrl, { cache: 'no-store' });
        const payload = await response.json();

        if (!response.ok || !(payload.success || payload.status === 'success')) {
            throw new Error(payload.message || 'Unable to load records.');
        }

        allRows = payload.data || [];
        filterRows();
    } catch (error) {
        tableBody.innerHTML = `<tr><td colspan="5" class="text-center py-5 text-danger">Failed to load data.</td></tr>`;
        showAlert(error.message, 'danger');
    }
}

form.addEventListener('submit', async (event) => {
    event.preventDefault();
    hideAlert();

    const formData = new FormData(form);
    saveSpinner.classList.remove('d-none');
    saveText.textContent = 'Saving...';

    try {
        const response = await fetch(saveUrl, {
            method: 'POST',
            body: formData
        });
        const payload = await response.json();

        if (!response.ok || !(payload.success || payload.status === 'success')) {
            throw new Error(payload.message || 'Unable to save record.');
        }

        form.reset();
        showAlert(payload.message || 'Record saved successfully.', 'success');
        await loadData();
    } catch (error) {
        showAlert(error.message, 'danger');
    } finally {
        saveSpinner.classList.add('d-none');
        saveText.innerHTML = '<i class="fa-solid fa-floppy-disk me-2"></i>Save Record';
    }
});

searchBox.addEventListener('input', filterRows);
refreshBtn.addEventListener('click', loadData);
resetBtn.addEventListener('click', () => {
    form.reset();
    hideAlert();
});

loadData();
</script>
</body>
</html>
