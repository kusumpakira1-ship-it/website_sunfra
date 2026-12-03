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

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("Location: ../login/login.php");
    exit;
}

$username = $_SESSION['username'] ?? '';
$client_id = (int)($_SESSION['client_id'] ?? 0);
$today = date('Y-m-d');

if ($client_id <= 0) {
    die("Invalid client ID.");
}

$jsonEndpoint = 'water_medicine_json.php';
$saveEndpoint = 'water_medicine_save.php';

$shead_url = "http://localhost/farm/sunfra/configuration/shead_chick_grower_json.php?client_id=" . urlencode((string)$client_id);
$shead_response = @file_get_contents($shead_url);
$shead_list = [];

if ($shead_response !== false) {
    $shead_data = json_decode($shead_response, true);
    if (is_array($shead_data)) {
        foreach ($shead_data as $item) {
            if (isset($item['shead_name']) && trim((string)$item['shead_name']) !== '') {
                $shead_list[] = trim((string)$item['shead_name']);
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
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Water Medicine</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
  <style>
    :root{
      --bg:#07111d;
      --card:#0f1a2b;
      --card2:#132035;
      --line:rgba(255,255,255,.10);
      --text:#eef5ff;
      --muted:#94a8c6;
      --accent:#5dd6c0;
      --accent2:#6d8cff;
      --danger:#ff7272;
    }
    *{box-sizing:border-box}
    body{
      margin:0;
      font-family:Segoe UI,Arial,sans-serif;
      background:
        radial-gradient(circle at top left, rgba(93,214,192,.18), transparent 28%),
        radial-gradient(circle at top right, rgba(109,140,255,.16), transparent 26%),
        linear-gradient(180deg, #0d1b2d 0%, #10243b 100%);
      color:var(--text);
    }
    .page{display:flex;min-height:100vh}
    .sidebar{
      width:280px;flex:0 0 280px;position:sticky;top:0;height:100vh;overflow:auto;
      padding:16px 12px;
      background:linear-gradient(180deg, #15263d 0%, #132235 100%);
      border-right:1px solid rgba(255,255,255,.10);
      box-shadow:18px 0 50px rgba(0,0,0,.18);
      z-index:30
    }
    .sidebar.collapsed{
      width:82px;flex-basis:82px
    }
    .content{flex:1;min-width:0}
    .wrap{max-width:1320px;margin:0 auto;padding:24px}
    .mobile-menu-btn{
      display:none;align-items:center;gap:8px;padding:11px 14px;border-radius:12px;
      border:1px solid rgba(255,255,255,.12);background:rgba(255,255,255,.06);color:var(--text);font-weight:800;cursor:pointer
    }
    h1{margin:0;font-size:28px}
    .sub{color:var(--muted);margin-top:4px}
    .badge{
      padding:10px 14px;border-radius:999px;background:rgba(93,214,192,.12);border:1px solid rgba(93,214,192,.2);
      color:#d7fff7;font-weight:700;font-size:13px
    }
    .grid{display:grid;grid-template-columns:420px 1fr;gap:18px;margin-top:18px}
    .card{
      background:linear-gradient(180deg, rgba(18,30,49,.98), rgba(14,22,36,.98));
      border:1px solid rgba(255,255,255,.08);border-radius:20px;box-shadow:0 18px 45px rgba(0,0,0,.22)
    }
    .card h2{margin:0;font-size:18px}
    .head{padding:18px 20px;border-bottom:1px solid var(--line);display:flex;justify-content:space-between;align-items:center;gap:10px}
    .body{padding:20px}
    .field{margin-bottom:14px}
    label{display:block;margin-bottom:8px;font-size:13px;font-weight:700;color:#dbe7ff}
    input,textarea,select{
      width:100%;padding:13px 14px;border-radius:14px;border:1px solid rgba(255,255,255,.12);
      background:rgba(255,255,255,.04);color:var(--text);outline:none;font-size:15px
    }
    input[type="date"]{
      color-scheme: dark;
    }
    input[type="date"]::-webkit-calendar-picker-indicator{
      filter: invert(1);
      opacity: 1;
      cursor: pointer;
    }
    select{
      appearance:auto;
      -webkit-appearance:auto;
      -moz-appearance:auto;
      color:#eef5ff;
      background-color:rgba(255,255,255,.04);
    }
    select option{
      color:#0b1220;
      background:#f7fbff;
    }
    select option:checked{
      color:#0b1220;
      background:#d9ebff;
    }
    select option:hover{
      color:#0b1220;
      background:#cfe4ff;
    }
    input:focus,textarea:focus,select:focus{border-color:rgba(93,214,192,.6);box-shadow:0 0 0 4px rgba(93,214,192,.12)}
    textarea{min-height:110px;resize:vertical}
    .row{display:grid;grid-template-columns:1fr 1fr;gap:12px}
    .actions{display:flex;flex-wrap:wrap;gap:10px;margin-top:6px}
    button{
      border:0;border-radius:12px;padding:12px 16px;font-weight:800;cursor:pointer;font-size:14px
    }
    .primary{background:linear-gradient(135deg, var(--accent), #41c4ff);color:#072130}
    .secondary{background:rgba(255,255,255,.06);color:var(--text);border:1px solid var(--line)}
    .danger{background:rgba(255,114,114,.12);color:#ffd4d4;border:1px solid rgba(255,114,114,.2)}
    .message{
      margin-top:14px;padding:12px 14px;border-radius:12px;display:none;font-weight:700
    }
    .ok{background:rgba(93,214,192,.12);border:1px solid rgba(93,214,192,.22);color:#ddfff9}
    .err{background:rgba(255,114,114,.12);border:1px solid rgba(255,114,114,.22);color:#ffe0e0}
    .filters{
      display:flex;gap:10px;flex-wrap:wrap;align-items:end;margin-bottom:14px
    }
    .filters .field{margin-bottom:0;min-width:220px}
    table{width:100%;border-collapse:collapse;min-width:900px}
    thead th{
      text-align:left;padding:14px 12px;font-size:12px;text-transform:uppercase;letter-spacing:.05em;
      color:#dbe7ff;border-bottom:1px solid var(--line);background:rgba(255,255,255,.02)
    }
    tbody td{padding:12px;border-bottom:1px solid rgba(255,255,255,.06);vertical-align:top}
    tbody tr:hover{background:rgba(255,255,255,.03)}
    .chip{
      display:inline-flex;align-items:center;padding:6px 10px;border-radius:999px;
      background:rgba(109,140,255,.14);border:1px solid rgba(109,140,255,.22);font-size:12px;font-weight:700
    }
    .tools{display:flex;gap:8px;flex-wrap:wrap}
    .mini{
      padding:8px 10px;border-radius:10px;font-size:12px;font-weight:800
    }
    .mini.edit{background:rgba(109,140,255,.14);color:#e9efff;border:1px solid rgba(109,140,255,.24)}
    .mini.copy{background:rgba(93,214,192,.12);color:#e7fff9;border:1px solid rgba(93,214,192,.22)}
    .empty{padding:20px;text-align:center;color:var(--muted)}
    .top-actions{display:flex;gap:10px;flex-wrap:wrap}
    .sidebar a,
    .sidebar .attendance-toggle,
    .sidebar button{
      width:100%;display:flex;align-items:center;gap:12px;text-decoration:none;border:0;cursor:pointer;
      color:var(--text);background:transparent;font:inherit;padding:12px 14px;border-radius:14px;transition:.2s ease
    }
    .sidebar a:hover,
    .sidebar .attendance-toggle:hover,
    .sidebar button:hover{background:rgba(255,255,255,.06)}
    .sidebar .toggle-btn{
      margin-bottom:14px;background:linear-gradient(135deg, rgba(93,214,192,.18), rgba(109,140,255,.14));
      border:1px solid rgba(255,255,255,.08);font-weight:800
    }
    .sidebar i{width:18px;text-align:center;flex:0 0 18px}
    .sidebar .label{white-space:nowrap}
    .sidebar.collapsed .label,
    .sidebar.collapsed .attendance-submenu,
    .sidebar.collapsed .attendance-toggle .fa-caret-down{
      display:none !important
    }
    .sidebar .attendance-dropdown{margin-bottom:8px}
    .sidebar .attendance-submenu{
      display:none;margin:6px 0 0 14px;padding-left:12px;border-left:1px dashed rgba(255,255,255,.15)
    }
    .sidebar .attendance-submenu.open{display:block}
    .sidebar .attendance-submenu button{
      margin-top:6px;background:rgba(255,255,255,.04);border:1px solid rgba(255,255,255,.06);
      font-size:13px;justify-content:flex-start
    }
    .sidebar .active-link{background:rgba(93,214,192,.14) !important;border:1px solid rgba(93,214,192,.24)}
    .overlay{
      display:none;position:fixed;inset:0;background:rgba(0,0,0,.46);z-index:20
    }
    @media (max-width: 980px){
      .grid{grid-template-columns:1fr}
      .wrap{padding:14px}
      .row{grid-template-columns:1fr}
      table{min-width:760px}
      .page{display:block}
      .sidebar{
        position:fixed;left:0;top:0;height:100vh;transform:translateX(-100%);
        transition:transform .22s ease;width:290px;max-width:88vw
      }
      .sidebar.open{transform:translateX(0)}
      .overlay.open{display:block}
      .mobile-menu-btn{display:inline-flex}
      .sidebar .label{display:inline}
      .sidebar.collapsed{width:290px;flex-basis:290px}
    }
  </style>
</head>
<body>
  <div class="page">
    <div class="overlay" id="sidebarOverlay"></div>
    <aside class="sidebar" id="sidebar">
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
          <button type="button" onclick="location.href='http://localhost/farm/sunfra/supervisor/supervisor_water_medicine_web.php'">💧💊 Water Medicine</button>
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
    </aside>

    <main class="content">
      <div class="wrap">
        <button class="mobile-menu-btn" id="mobileMenuBtn" type="button">
          <i class="fas fa-bars"></i> Menu
        </button>

    <div class="grid">
      <section class="card">
        <div class="head">
          <h2 id="formTitle">Add Water Medicine</h2>
          <span class="badge" id="modeBadge">Add Mode</span>
        </div>
        <div class="body">
          <form id="medicineForm">
            <input type="hidden" name="id" id="id" value="">
            <input type="hidden" name="client_id" id="client_id" value="<?php echo htmlspecialchars((string)$client_id); ?>">

            <div class="field">
              <label for="date">Date</label>
              <input type="text" id="date" name="date" value="<?php echo $today; ?>" placeholder="YYYY-MM-DD" inputmode="numeric" maxlength="10" pattern="\d{4}-\d{2}-\d{2}" required>
            </div>

            <div class="row">
              <div class="field">
                <label for="place">Place</label>
                <select id="place" name="place" required>
                  <option value="">Select shed / place</option>
                  <?php foreach ($shead_list as $shead_item): ?>
                    <option value="<?php echo htmlspecialchars($shead_item); ?>"><?php echo htmlspecialchars($shead_item); ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="field">
                <label for="name">Medicine Name</label>
                <select id="name" name="name" required>
                  <option value="">Select medicine</option>
                  <?php foreach ($medicine_list as $medicine_item): ?>
                    <option value="<?php echo htmlspecialchars($medicine_item); ?>"><?php echo htmlspecialchars($medicine_item); ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>

            <div class="row">
              <div class="field">
                <label for="quantity">Quantity</label>
                <input type="number" id="quantity" name="quantity" step="0.01" min="0" placeholder="0.00" required>
              </div>
            </div>

            <div class="field">
              <label for="description">Description</label>
              <textarea id="description" name="description" placeholder="Enter notes"></textarea>
            </div>

            <div class="actions">
              <button class="primary" type="submit" id="saveBtn">Save</button>
              <button class="secondary" type="button" id="loadBtn">Load</button>
              <button class="secondary" type="button" id="resetBtn">Reset</button>
            </div>

            <div class="message" id="messageBox"></div>
          </form>
        </div>
      </section>

      <section class="card">
        <div class="head">
          <h2>Saved Records</h2>
          <div class="top-actions">
            <span class="badge" id="recordCount">0 Records</span>
            <span class="badge" id="activeFilter">All dates</span>
          </div>
        </div>
        <div class="body">
          <div class="filters">
            <div class="field">
              <label for="search">Search</label>
              <input type="text" id="search" placeholder="Search place, name, description">
            </div>
            <div class="field">
              <label for="filterDate">Date Filter</label>
              <input type="date" id="filterDate" value="<?php echo $today; ?>">
            </div>
            <button class="secondary" type="button" id="clearFilterBtn">Clear Filter</button>
          </div>

          <div style="overflow:auto;border:1px solid var(--line);border-radius:16px">
            <table>
              <thead>
                <tr>
                  <th>ID</th>
                  <th>Date</th>
                  <th>Place</th>
                  <th>Name</th>
                  <th>Qty</th>
                  <th>Description</th>
                  <th>Action</th>
                </tr>
              </thead>
              <tbody id="tableBody">
                <tr><td colspan="7" class="empty">Loading records...</td></tr>
              </tbody>
            </table>
          </div>
        </div>
      </section>
      </div>
    </main>
  </div>

  <script>
    const jsonEndpoint = <?php echo json_encode($jsonEndpoint); ?>;
    const saveEndpoint = <?php echo json_encode($saveEndpoint); ?>;
    const clientId = <?php echo json_encode((string)$client_id); ?>;

    const form = document.getElementById('medicineForm');
    const tableBody = document.getElementById('tableBody');
    const messageBox = document.getElementById('messageBox');
    const saveBtn = document.getElementById('saveBtn');
    const loadBtn = document.getElementById('loadBtn');
    const resetBtn = document.getElementById('resetBtn');
    const clearFilterBtn = document.getElementById('clearFilterBtn');
    const mobileMenuBtn = document.getElementById('mobileMenuBtn');
    const sidebar = document.getElementById('sidebar');
    const sidebarOverlay = document.getElementById('sidebarOverlay');
    const sidebarToggleBtn = document.getElementById('sidebarToggleBtn');
    const searchInput = document.getElementById('search');
    const filterDateInput = document.getElementById('filterDate');
    const recordCount = document.getElementById('recordCount');
    const activeFilter = document.getElementById('activeFilter');
    const modeBadge = document.getElementById('modeBadge');
    const formTitle = document.getElementById('formTitle');

    const idInput = document.getElementById('id');
    const dateInput = document.getElementById('date');
    const placeInput = document.getElementById('place');
    const nameInput = document.getElementById('name');
    const quantityInput = document.getElementById('quantity');
    const descriptionInput = document.getElementById('description');
    const clientIdInput = document.getElementById('client_id');

    let allRecords = [];

    function toggleMenu(sectionId) {
      const section = document.getElementById(sectionId);
      if (!section) return;
      section.classList.toggle('open');
    }

    function toggleAttendance() { toggleMenu('attendanceSubmenu'); }
    function toggleShed() { toggleMenu('shedSubmenu'); }
    function toggleFeedPlant() { toggleMenu('feedPlantSubmenu'); }
    function toggleEggGodown() { toggleMenu('eggGodownSubmenu'); }
    function toggleProfitLoss() { toggleMenu('profitLossSubmenu'); }

    function openSidebar() {
      sidebar.classList.add('open');
      sidebarOverlay.classList.add('open');
    }

    function closeSidebar() {
      sidebar.classList.remove('open');
      sidebarOverlay.classList.remove('open');
    }

    function showMessage(type, text) {
      messageBox.className = 'message ' + (type === 'ok' ? 'ok' : 'err');
      messageBox.textContent = text;
      messageBox.style.display = 'block';
      setTimeout(() => messageBox.style.display = 'none', 3000);
    }

    function setEditMode(editing) {
      modeBadge.textContent = editing ? 'Edit Mode' : 'Add Mode';
      formTitle.textContent = editing ? 'Edit Water Medicine' : 'Add Water Medicine';
      saveBtn.textContent = editing ? 'Update' : 'Save';
    }

    function resetForm() {
      form.reset();
      idInput.value = '';
      clientIdInput.value = clientId;
    dateInput.value = <?php echo json_encode($today); ?>;
      setEditMode(false);
    }

    function escapeHtml(value) {
      return String(value)
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#39;');
    }

    function normalizeResponse(payload) {
      if (Array.isArray(payload)) return payload;
      if (payload && payload.data && Array.isArray(payload.data)) return payload.data;
      if (payload && typeof payload === 'object') {
        return Object.values(payload).flat().filter(item => item && item.id);
      }
      return [];
    }

    function formatDate(value) {
      if (!value) return '';
      return String(value).slice(0, 10);
    }

    function renderTable() {
      const query = searchInput.value.trim().toLowerCase();
      const filtered = allRecords.filter(item => {
        const bySearch = [
          item.place,
          item.name,
          item.description,
          item.timestamp,
          item.date
        ].join(' ').toLowerCase();
        return bySearch.includes(query);
      });

      tableBody.innerHTML = '';

      if (!filtered.length) {
        tableBody.innerHTML = '<tr><td colspan="7" class="empty">No records found.</td></tr>';
      } else {
        filtered.forEach(item => {
          const row = document.createElement('tr');
          row.innerHTML = `
            <td><span class="chip">${item.id}</span></td>
            <td>${escapeHtml(formatDate(item.date || item.timestamp))}</td>
            <td>${escapeHtml(item.place || '')}</td>
            <td>${escapeHtml(item.name || '')}</td>
            <td>${escapeHtml(Number(item.quantity || 0).toFixed(2))}</td>
            <td>${escapeHtml(item.description || '')}</td>
            <td>
              <div class="tools">
                <button class="mini edit" type="button" data-action="edit" data-id="${item.id}">Edit</button>
              </div>
            </td>
          `;
          tableBody.appendChild(row);
        });
      }

      recordCount.textContent = `${filtered.length} Records`;
    }

    async function loadRecords() {
      const selectedDate = filterDateInput.value;
      const params = new URLSearchParams({ client_id: clientId });
      if (selectedDate) params.set('date', selectedDate);
      activeFilter.textContent = selectedDate ? selectedDate : 'All dates';

      const response = await fetch(`${jsonEndpoint}?${params.toString()}`, {
        headers: { 'Accept': 'application/json' }
      });
      const data = await response.json();
      allRecords = normalizeResponse(data);
      renderTable();
    }

    async function saveRecord(event) {
      event.preventDefault();

      const formData = new FormData(form);
      formData.set('client_id', clientId);

      const response = await fetch(saveEndpoint, {
        method: 'POST',
        body: formData,
        headers: { 'Accept': 'application/json' }
      });

      const result = await response.json();
      if (result.status === 'success') {
        showMessage('ok', result.message || 'Saved successfully.');
        resetForm();
        await loadRecords();
      } else {
        showMessage('err', result.message || 'Save failed.');
      }
    }

    tableBody.addEventListener('click', (event) => {
      const button = event.target.closest('button[data-action="edit"]');
      if (!button) return;

      const record = allRecords.find(item => String(item.id) === String(button.dataset.id));
      if (!record) return;

      idInput.value = record.id || '';
      dateInput.value = formatDate(record.date || record.timestamp) || dateInput.value;
      placeInput.value = record.place || '';
      nameInput.value = record.name || '';
      quantityInput.value = record.quantity ?? '';
      descriptionInput.value = record.description || '';
      setEditMode(true);
      window.scrollTo({ top: 0, behavior: 'smooth' });
    });

    searchInput.addEventListener('input', renderTable);
    filterDateInput.addEventListener('change', loadRecords);
    loadBtn.addEventListener('click', loadRecords);
    clearFilterBtn.addEventListener('click', () => {
      filterDateInput.value = '';
      activeFilter.textContent = 'All dates';
      loadRecords();
    });
    resetBtn.addEventListener('click', () => resetForm());
    form.addEventListener('submit', saveRecord);
    mobileMenuBtn.addEventListener('click', openSidebar);
    sidebarOverlay.addEventListener('click', closeSidebar);
    sidebarToggleBtn.addEventListener('click', () => {
      if (window.innerWidth <= 980) {
        closeSidebar();
      } else {
        sidebar.classList.toggle('collapsed');
      }
    });
    window.addEventListener('resize', () => {
      if (window.innerWidth > 980) {
        closeSidebar();
      }
    });
    window.addEventListener('keydown', (event) => {
      if (event.key === 'Escape') {
        closeSidebar();
      }
    });

    window.addEventListener('pageshow', () => {
      closeSidebar();
    });
    document.addEventListener('DOMContentLoaded', () => {
      closeSidebar();
    });

    resetForm();
    loadRecords().catch(() => {
      tableBody.innerHTML = '<tr><td colspan="7" class="empty">Could not load records.</td></tr>';
      showMessage('err', 'Could not load records.');
    });
  </script>
</body>
</html>

