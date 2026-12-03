<?php
session_start();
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
// Check if user is logged in
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("Location: ../login/login.php");
    exit;
}

$username = $_SESSION['username'] ?? '';
if (empty($username)) {
    header("Location: ../login/login.php");
    exit;
}

$api_url = "http://localhost/farm/sunfra/login/farm_users_list.php";
$response = file_get_contents($api_url);

if ($response === false) {
    // API failed
    header("Location: /farm/sunfra/index.php");
    exit;
}

$users = json_decode($response, true);

$is_admin = false;
if (is_array($users)) {
    foreach ($users as $user) {
        if (isset($user['username']) && $user['username'] === $username) {
            if (isset($user['status']) && $user['status'] === 'admin') {
                $is_admin = true;
            }
            break;
        }
    }
}

if (!$is_admin) {
    header("Location: /farm/sunfra/index.php");
    exit;
}

$client_id = $_SESSION['client_id'] ?? 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<title>Egg Cutting Price</title>
<style>
  body {
    font-family: 'Segoe UI', sans-serif;
    background: linear-gradient(135deg, #d4f1ff, #c8e9f0);
    padding: 30px;
    margin: 0;
    color: #333;
    background-attachment: fixed;
    backdrop-filter: blur(10px);
  }
  #header {
  text-align: center;
  margin-bottom: 20px;
}
 
#action-bar {
  display: flex;
  justify-content: flex-end;
  align-items: center;
  gap: 12px;
  margin-bottom: 20px;
  flex-wrap: wrap; /* optional: allows responsiveness */
}
 
#action-bar input {
  padding: 8px;
  border: 1px solid #ccc;
  border-radius: 5px;
  max-width: 250px;
}
 
#action-bar button {
  padding: 8px 15px;
  background-color: #0099cc;
  color: white;
  border: none;
  border-radius: 5px;
  cursor: pointer;
  transition: background 0.3s;
}
 
#action-bar button:hover {
  background-color: #007ba7;
}
 
 
 
  #top-bar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
  }
 
  h1 {
    color: #004080;
    font-size: 32px;
    text-shadow: 1px 1px 3px rgba(0,0,0,0.2);
    margin: 0;
  }
 
 #add-entry {
  padding: 10px 20px;
  background: linear-gradient(to right, #003366, #0059b3);
  color: white;
  font-weight: bold;
  border: none;
  border-radius: 12px;
  cursor: pointer;
  box-shadow: 0 4px 15px rgba(0,0,0,0.2);
  transition: all 0.3s ease;
  margin-bottom: 0; /* ensure alignment */
}
 
#add-entry:hover {
  background: linear-gradient(to right, #0059b3, #003366);
  transform: scale(1.05);
}
 
  #searchInput {
  padding: 10px 14px;
  width: 280px;
  border: 2px solid rgba(0, 102, 204, 0.6);
  border-radius: 10px;
  outline: none;
  font-size: 16px;
  background: #e6f3ff;
  color: #003344;
  box-shadow: 0 0 8px rgba(0, 102, 204, 0.2);
  margin-bottom: 0; /* remove extra space */
}
  table {
    width: 100%;
    border-collapse: separate;
    border-spacing: 0;
    border-radius: 18px;
    overflow: hidden;
    background: rgba(255, 255, 255, 0.2);
    backdrop-filter: blur(15px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.15);
    animation: fadeIn 1s ease;
  }
 
  thead {
    background: #003366;
    color: #ffffff;
    text-transform: uppercase;
    letter-spacing: 1px;
    font-size: 16px;
  }
 
  th {
    padding: 18px;
    backdrop-filter: blur(4px);
    background: #003366;
    border-bottom: 3px solid #0066cc;
    text-shadow: 0 1px 2px rgba(0,0,0,0.2);
    font-weight: bold;
    color: #ffffff;
  }
 
  tbody tr:nth-child(odd) {
    background: linear-gradient(to right, #e3f2fd, #f1f8ff);
  }
 
  tbody tr:nth-child(even) {
    background: linear-gradient(to right, #f0faff, #e6faff);
  }
 
  tbody tr:hover {
    background: rgba(255, 255, 255, 0.6);
    transform: scale(1.01);
    transition: all 0.3s ease;
  }
 
  td {
    padding: 14px;
    text-align: center;
    font-size: 15px;
    border-top: 1px solid rgba(255,255,255,0.2);
  }
 
  td button {
    padding: 8px 16px;
    background: linear-gradient(to right, #003366, #0059b3);
    color: white;
    border: none;
    border-radius: 20px;
    font-size: 13px;
    cursor: pointer;
    transition: background 0.3s ease, transform 0.2s;
  }
 
  td button:hover {
    background: linear-gradient(to right, #0059b3, #003366);
    transform: scale(1.05);
  }
 
  /* Modal Styling */
  #form-modal {
    display: none;
    position: fixed;
    top: 0; left: 0;
    width: 100vw; height: 100vh;
    background: rgba(0,0,0,0.5);
    backdrop-filter: blur(5px);
    align-items: center;
    justify-content: center;
    z-index: 1000;
  }
 
  #form-modal.active {
    display: flex;
  }
 
  #form-modal .modal-content {
    background: rgba(255, 255, 255, 0.9);
    padding: 30px;
    border-radius: 16px;
    width: 400px;
    box-shadow: 0 8px 25px rgba(0,0,0,0.25);
    animation: fadeIn 0.4s ease-in-out;
  }
 
  #form-modal h2 {
    color: #004080;
    text-align: center;
    margin-bottom: 20px;
  }
 
.modal-content input[type="number"],
.modal-content select,
.modal-content input[type="text"] {
  width: 100%;
  box-sizing: border-box;
  padding: 12px 14px;
  margin-bottom: 16px;
  border-radius: 10px;
  border: 1px solid #ccc;
  font-size: 15px;
  background: rgba(255, 255, 255, 0.8);
  display: block;
}
 
 
  input:focus, select:focus {
    border-color: #0059b3;
    outline: none;
    box-shadow: 0 0 0 3px rgba(0, 102, 204, 0.2);
  }
 
  button[type="submit"], button[type="button"] {
    padding: 10px 18px;
    font-weight: bold;
    border: none;
    border-radius: 10px;
    cursor: pointer;
    font-size: 14px;
    transition: all 0.3s ease;
  }
 
  button[type="submit"] {
    background: #003366;
    color: white;
  }
 
  button[type="submit"]:hover {
    background: linear-gradient(to right, #0059b3, #0066cc);
    transform: scale(1.05);
  }
 
  button[type="button"] {
    background: #888;
    margin-left: 12px;
    color: #fff;
  }
 
  button[type="button"]:hover {
    background: #666;
    transform: scale(1.03);
  }
 
  @keyframes fadeIn {
    from { opacity: 0; transform: translateY(-10px); }
    to { opacity: 1; transform: translateY(0); }
  }.sidebar {
			position: fixed;
			top: 0;
			left: 0;
			width: 70px;
			height: 100vh;
			background-color: #016795;
			display: flex;
			flex-direction: column;
			align-items: flex-start;
			padding-top: 10px;
			overflow-y: auto;
			transition: width 0.3s ease;
			z-index: 1000;
			box-shadow: 2px 0 5px rgba(0, 0, 0, 0.1);
		  }
		  .sidebar.expanded {
			width: 250px;
		  }
		  .sidebar a {
			color: white;
			text-decoration: none;
			width: 100%;
			padding: 14px 20px;
			display: flex;
			align-items: center;
			font-size: 15px;
			transition: background-color 0.2s ease-in-out;
			white-space: nowrap;
		  }
		  .sidebar a:hover {
			background-color: #0194c7;
		  }
		  .sidebar i {
			font-size: 16px;
			min-width: 30px;
			text-align: center;
		  }
		  .label {
			margin-left: 10px;
			white-space: nowrap;
			display: none;
		  }
		  .sidebar.expanded .label {
			display: inline;
		  }
		  .toggle-btn {
			width: 100%;
			cursor: pointer;
			padding: 10px 20px;
			background: none;
			border: none;
			color: white;
			font-size: 18px;
			text-align: left;
			outline: none;
			user-select: none;
			display: flex;
			align-items: center;
		  }
		  .toggle-btn i {
			margin-right: 10px;
		  }
		  .attendance-submenu {
			display: none;
			flex-direction: column;
			background: #1e293b;
			width: 100%;
			padding-left: 40px;
			transition: all 0.3s ease;
		  }
		  .attendance-submenu button {
			background: none;
			border: none;
			color: white;
			text-align: left;
			padding: 10px 20px;
			font-size: 14px;
			cursor: pointer;
			transition: background-color 0.2s ease;
		  }
		  .attendance-submenu button:hover {
			background-color: #2563EB;
		  }.main-content {
			  margin-left: 250px;
			  transition: margin-left 0.3s;
			}

			.main-content.collapsed {
			  margin-left: 50px;
			}.content {
			  margin-left: 70px;
			  transition: margin-left 0.3s ease;
			}

			.sidebar.expanded ~ .content {
			  margin-left: 250px;
			}.content.expanded {
			  margin-left: 250px;
			}

</style>
</head>
<body>
 <div>
<div class="sidebar" id="sidebar">
  <button class="toggle-btn" id="sidebarToggleBtn" aria-label="Toggle menu" title="Toggle menu">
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
      <button onclick="location.href='http://localhost/farm/sunfra/attendance/labour_master_json_to_web.php'">👷‍♂️ Staff Details</button>
      <button onclick="location.href='http://localhost/farm/sunfra/attendance/labour_attendance_json_to_web.php'">📅 Staff Attendance</button>
      <button onclick="location.href='http://localhost/farm/sunfra/attendance/assigned_master_json_to_web.php'">📝 Assigned Master</button>
    </div>
  </div>
	<div class="attendance-dropdown">
	  <a onclick="toggleShed()" class="attendance-toggle">
		<i class="fas fa-users-cog"></i>
		<span class="label">Shead Supervisor <i class="fas fa-caret-down" style="margin-left: 5px;"></i></span>
	  </a>
	  <div class="attendance-submenu" id="shedSubmenu">
		<button onclick="location.href='http://localhost/farm/sunfra/supervisor/supervisor_feed_feeding_shead_json_to_web.php'">🥣 Feed Feeding Shead</button>
		<button onclick="location.href='http://localhost/farm/sunfra/supervisor/supervisor_shead_mortality_json_to_web.php'">💀 Shead Mortality</button>
		<button onclick="location.href='http://localhost/farm/sunfra/supervisor/supervisor_shead_production_json_to_web.php'">📦 Production Shead</button>
		<button onclick="location.href='http://localhost/farm/sunfra/supervisor/supervisor_birds_weight_json_to_web.php'">🐥 Birds Weight</button>
		<button onclick="location.href='http://localhost/farm/sunfra/supervisor/supervisor_water_medicine_web.php'">💧💊 Water Medicine</button>
	  </div>
	</div>
  <div class="attendance-dropdown">
    <a onclick="toggleFeedPlant()" class="attendance-toggle" href="javascript:void(0)">
      <i class="fas fa-industry"></i>
      <span class="label">Feed Plant Supervisor <i class="fas fa-caret-down" style="margin-left: 5px;"></i></span>
    </a>
    <div class="attendance-submenu" id="feedPlantSubmenu">
      <button onclick="location.href='http://localhost/farm/sunfra/feed_formula/feed_formula_json_to_web.php'">⚙️ Feed Formula</button>
      <button onclick="location.href='http://localhost/farm/sunfra/feedrawmaterial/feed_raw_material_json_to_web.php'">📥 Feed Raw Material</button>
      <button onclick="location.href='http://localhost/farm/sunfra/feedrawmaterial/feed_to_shead_json_to_web.php'">🚚 Feed Material To Shead</button>
      <button onclick="location.href='http://localhost/farm/sunfra/feedrawmaterial/water_medicine_json_to_web.php'">🧪 Water Medicine</button>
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
      <button onclick="location.href='http://localhost/farm/sunfra/egg_godown/egg_godown_stock_json_to_web.php'">🥚 Egg Production From Shead</button>
      <button onclick="location.href='http://localhost/farm/sunfra/egg_godown/egg_godown_sale_json_to_web.php'">💰 Eggs for Sale</button>
      <button onclick="location.href='http://localhost/farm/sunfra/egg_godown/egg_weight_json_to_web.php'">⚖️ Egg Weight</button>
    	<button onclick="location.href='http://localhost/farm/sunfra/egg_godown/egg_damaged_json_to_web.php'">⚖️ Weekly Egg Damages</button>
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
<main class="content main-content">
<div id="header">
  <h1>Egg Cutting Price List</h1>
</div>
 
<div id="action-bar">
  <input type="text" id="searchInput" placeholder="Search by Shead Name...">
  <button id="add-entry">+ Add Entry</button>
</div>
 
 
<table>
  <thead>
    <tr>
      <th>ID</th>
      <th>Shead Name</th>
      <th>Cutting Price (â‚¹)</th>
      <th>Action</th>
    </tr>
  </thead>
  <tbody id="table-body">
    <tr><td colspan="4">Loading...</td></tr>
  </tbody>
</table>
 
<div id="form-modal">
  <div class="modal-content">
    <h2 id="form-title">Add Entry</h2>
    <form id="entry-form">
	<input type="hidden" name="client_id" value="<?php echo $client_id; ?>">
      <input type="hidden" id="entry-id" name="id" value="">
 
      <label>Shead Name:</label>
      <select id="shead_name_select" name="shead_name" required></select>
 
      <label>Cutting Price:</label>
      <input type="number" id="cutting_price" name="cutting_price" step="0.01" required>
 
      <button type="submit">Submit</button>
      <button type="button" onclick="closeForm()">Cancel</button>
    </form>
  </div>
</div>
 <canvas id="priceChart" width="200" height="50" style="margin-top: 40px;"></canvas>

<script>
  const clientId = "<?php echo $client_id; ?>";
  let clientData = [];
  let chartInstance;

  const form = document.getElementById('entry-form');
  const formModal = document.getElementById('form-modal');
  const formTitle = document.getElementById('form-title');
  const sheadSelect = document.getElementById('shead_name_select');
  const priceInput = document.getElementById('cutting_price');
  const idInput = document.getElementById('entry-id');
  const submitButton = form.querySelector('button[type="submit"]');
  const cancelButton = form.querySelector('button[type="button"]');
  const singleFields = [
    sheadSelect.previousElementSibling,
    sheadSelect,
    priceInput.previousElementSibling,
    priceInput
  ].filter(Boolean);

  const formAction = (() => {
    let existing = document.getElementById('form-action');
    if (existing) {
      return existing;
    }

    const actionInput = document.createElement('input');
    actionInput.type = 'hidden';
    actionInput.name = 'action';
    actionInput.id = 'form-action';
    actionInput.value = 'save';
    form.insertBefore(actionInput, idInput);
    return actionInput;
  })();

  const bulkSection = document.createElement('div');
  bulkSection.id = 'bulk-entry-section';
  bulkSection.style.display = 'none';
  bulkSection.style.marginBottom = '16px';
  bulkSection.innerHTML = '<div id="bulk-edit-container"></div>';
  form.insertBefore(bulkSection, submitButton);
  const bulkContainer = document.getElementById('bulk-edit-container');

  document.getElementById('searchInput').addEventListener('input', function () {
    renderCards(this.value.trim().toLowerCase());
  });

  document.getElementById('add-entry').addEventListener('click', () => {
    openAddForm();
  });

  function escapeHtml(value) {
    return String(value ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function setSingleFieldVisibility(show) {
    singleFields.forEach(element => {
      element.style.display = show ? '' : 'none';
      if (element.tagName === 'SELECT' || element.tagName === 'INPUT') {
        element.disabled = !show;
      }
    });

    sheadSelect.required = show;
    priceInput.required = show;
  }

  function openAddForm() {
    form.reset();
    formTitle.innerText = 'Add Entry';
    formAction.value = 'save';
    submitButton.innerText = 'Submit';
    idInput.value = '';
    setSingleFieldVisibility(true);
    sheadSelect.disabled = false;
    sheadSelect.style.display = '';
    priceInput.value = '';
    bulkSection.style.display = 'none';
    populateSheadDropdown('', null);
    formModal.classList.add('active');
  }

  function openBulkEdit(focusId = null) {
    form.reset();
    formTitle.innerText = 'Edit All Entries';
    formAction.value = 'bulk_update';
    submitButton.innerText = 'Save All Changes';
    idInput.value = '';
    setSingleFieldVisibility(false);
    bulkSection.style.display = 'block';
    buildBulkEditor(focusId);
    formModal.classList.add('active');
  }

  function openForm(mode, data = {}) {
    if (mode === 'edit') {
      openBulkEdit(data.id || null);
      return;
    }

    openAddForm();
  }

  function closeForm() {
    formModal.classList.remove('active');
  }

  function populateSheadDropdown(selectedValue = '', editingId = null) {
    fetch(`http://localhost/farm/sunfra/configuration/shead_number_json.php?client_id=${clientId}`)
      .then(res => res.json())
      .then(data => {
        const selectedName = (selectedValue || '').trim();
        const selectedLower = selectedName.toLowerCase();
        const usedNames = new Set(
          clientData
            .filter(item => String(item.id ?? '') !== String(editingId ?? ''))
            .map(item => (item.shead_name || item.shead || '').trim().toLowerCase())
        );

        sheadSelect.innerHTML = '<option value="">-- Select Shead --</option>';
        let selectedExists = false;

        data.forEach(item => {
          const name = (item.shead_name || item.shead || '').trim();
          if (!name) {
            return;
          }

          const lowerName = name.toLowerCase();
          if (usedNames.has(lowerName) && lowerName !== selectedLower) {
            return;
          }

          const option = document.createElement('option');
          option.value = name;
          option.textContent = name;

          if (lowerName === selectedLower) {
            option.selected = true;
            selectedExists = true;
          }

          sheadSelect.appendChild(option);
        });

        if (selectedName && !selectedExists) {
          const option = document.createElement('option');
          option.value = selectedName;
          option.textContent = selectedName;
          option.selected = true;
          sheadSelect.appendChild(option);
        }

        if (sheadSelect.options.length === 1) {
          const option = document.createElement('option');
          option.value = '';
          option.textContent = 'No available shead names';
          option.disabled = true;
          sheadSelect.appendChild(option);
        }
      })
      .catch(err => {
        console.error('Failed to load shead list', err);
      });
  }

  function buildBulkEditor(focusId = null) {
    if (!clientData.length) {
      bulkContainer.innerHTML = '<p>No records available for editing.</p>';
      return;
    }

    const rowsHtml = clientData.map((item, index) => {
      const sheadName = item.shead_name || item.shead || '';
      const rowId = item.id || '';
      const isFocus = String(rowId) === String(focusId || '');
      return `
        <tr data-row-id="${escapeHtml(rowId)}" ${isFocus ? 'style="background:#fff3cd;"' : ''}>
          <td>${index + 1}</td>
          <td>
            <input type="hidden" name="bulk_ids[]" value="${escapeHtml(rowId)}">
            <input type="text" name="bulk_shead_names[]" value="${escapeHtml(sheadName)}" required style="width:100%; box-sizing:border-box; padding:8px;">
          </td>
          <td>
            <input type="number" name="bulk_cutting_prices[]" value="${parseFloat(item.cutting_price).toFixed(2)}" step="0.01" required style="width:100%; box-sizing:border-box; padding:8px;">
          </td>
        </tr>
      `;
    }).join('');

    bulkContainer.innerHTML = `
      <div style="margin-bottom:12px; font-weight:600; color:#004080;">Update all sheads and prices at once.</div>
      <div style="overflow:auto; max-height:58vh; border:1px solid #d0d7de; border-radius:12px;">
        <table style="width:100%; border-collapse:collapse; background:#fff;">
          <thead style="position:sticky; top:0; background:#003366; color:#fff; z-index:1;">
            <tr>
              <th style="padding:12px;">#</th>
              <th style="padding:12px;">Shead Name</th>
              <th style="padding:12px;">Cutting Price (₹)</th>
            </tr>
          </thead>
          <tbody>
            ${rowsHtml}
          </tbody>
        </table>
      </div>
    `;

    if (focusId) {
      const focusRow = bulkContainer.querySelector(`[data-row-id="${CSS.escape(String(focusId))}"]`);
      if (focusRow) {
        focusRow.scrollIntoView({ block: 'center', behavior: 'smooth' });
      }
    }
  }

  function loadData() {
    fetch(`http://localhost/farm/sunfra/profit_and_loss_details/egg_cutting_json.php?client_id=${clientId}`)
      .then(response => response.json())
      .then(data => {
        const clientKey = clientId.toString();
        clientData = data.hasOwnProperty(clientKey) ? data[clientKey] : [];
        renderCards(document.getElementById('searchInput').value.trim().toLowerCase());
      })
      .catch(err => {
        console.error('Failed to load data:', err);
        document.getElementById('table-body').innerHTML = '<tr><td colspan="4">Failed to load records</td></tr>';
      });
  }

  function renderCards(searchTerm = '') {
    const tableBody = document.getElementById('table-body');
    tableBody.innerHTML = '';

    const filteredData = clientData.filter(item => {
      const sheadName = (item.shead_name || item.shead || '').toString().toLowerCase();
      return sheadName.includes(searchTerm);
    });

    if (filteredData.length === 0) {
      tableBody.innerHTML = '<tr><td colspan="4">No records found</td></tr>';
      renderChart([]);
      return;
    }

    filteredData.forEach((item, index) => {
      const sheadName = item.shead_name || item.shead || '';
      const payload = encodeURIComponent(JSON.stringify(item));
      const tr = document.createElement('tr');
      tr.innerHTML = `
        <td>${index + 1}</td>
        <td>${sheadName}</td>
        <td>₹${parseFloat(item.cutting_price).toFixed(2)}</td>
        <td>
          <button onclick='editItem(JSON.parse(decodeURIComponent("${payload}")))'>Edit</button>
          <button onclick='deleteItem(JSON.parse(decodeURIComponent("${payload}")))'>Delete</button>
        </td>
      `;
      tableBody.appendChild(tr);
    });
    renderChart(filteredData);
  }

  function editItem(item) {
    openBulkEdit(item.id || null);
  }

  function deleteItem(item) {
    const sheadName = item.shead_name || item.shead || '';
    if (!confirm(`Delete ${sheadName}?`)) {
      return;
    }

    const formData = new FormData();
    formData.append('action', 'delete');
    formData.append('id', item.id || '');
    formData.append('client_id', clientId);

    fetch('http://localhost/farm/sunfra/profit_and_loss_details/egg_cutting_save.php', {
      method: 'POST',
      body: formData
    })
      .then(res => res.json())
      .then(res => {
        alert(res.message);
        if (res.status === 'success') {
          loadData();
        }
      })
      .catch(err => {
        alert('❌ Error: ' + err.message);
      });
  }

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    const formData = new FormData(form);

    fetch('http://localhost/farm/sunfra/profit_and_loss_details/egg_cutting_save.php', {
      method: 'POST',
      body: formData
    })
      .then(res => res.json())
      .then(res => {
        alert(res.message);
        if (res.status === 'success') {
          closeForm();
          loadData();
        }
      })
      .catch(err => {
        alert('❌ Error: ' + err.message);
      });
  });

  function renderChart(data) {
    const ctx = document.getElementById('priceChart').getContext('2d');
    const labels = data.map(item => item.shead_name || item.shead || '');
    const prices = data.map(item => parseFloat(item.cutting_price));

    if (chartInstance) {
      chartInstance.destroy();
    }

    chartInstance = new Chart(ctx, {
      type: 'bar',
      data: {
        labels: labels,
        datasets: [{
          label: 'Cutting Price (₹)',
          data: prices,
          backgroundColor: 'rgba(0, 166, 255, 0.6)',
          borderColor: 'rgba(0, 120, 200, 1)',
          borderWidth: 1,
          borderRadius: 6,
        }]
      },
      options: {
        responsive: true,
        plugins: {
          legend: { display: false },
          title: {
            display: true,
            text: 'Cutting Price by Shead',
            font: { size: 18 }
          }
        },
        scales: {
          y: {
            beginAtZero: true,
            ticks: {
              callback: value => '₹' + value
            }
          }
        }
      }
    });
  }

  const sidebar = document.getElementById('sidebar');
  const mainContent = document.querySelector('.content');
  const toggleBtn = document.getElementById('sidebarToggleBtn');

  toggleBtn.addEventListener('click', () => {
    sidebar.classList.toggle('expanded');
    mainContent.classList.toggle('expanded');

    const icon = toggleBtn.querySelector('i');
    if (sidebar.classList.contains('expanded')) {
      icon.classList.remove('fa-bars');
      icon.classList.add('fa-times');
    } else {
      icon.classList.add('fa-bars');
      icon.classList.remove('fa-times');
    }
  });

  function toggleAttendance() { toggleSubmenu('attendanceSubmenu'); }
  function toggleFeedPlant() { toggleSubmenu('feedPlantSubmenu'); }
  function toggleEggGodown() { toggleSubmenu('eggGodownSubmenu'); }
  function toggleProfitLoss() { toggleSubmenu('profitLossSubmenu'); }
  function toggleShed() { toggleSubmenu('shedSubmenu'); }

  function toggleSubmenu(id) {
    const submenu = document.getElementById(id);
    if (!submenu) return;
    submenu.style.display = submenu.style.display === 'flex' ? 'none' : 'flex';
  }

  loadData();
</script>
</main>
</div>
 <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/js/all.min.js" defer></script>
</body>
</html>

