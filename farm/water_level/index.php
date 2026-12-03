<?php
/**
 * Sunfra Water & MAC Monitoring
 * Main Application Dashboard
 */
require_once __DIR__ . '/config.php';

$pdo = getDbConnection();

// Initial fetch for server-side rendering (SSR) fallback from MySQL mac_devices
$statsQuery = $pdo->query("
    SELECT 
        mac_address,
        name AS device_name,
        location,
        water_level,
        status AS power_status,
        updated_at AS recorded_at
    FROM mac_devices
    ORDER BY updated_at DESC
");
$allDevices = $statsQuery->fetchAll();

$initialTotal = count($allDevices);
$initialPowerOn = 0;
$initialPowerOff = 0;
$initialLowWater = 0;

foreach ($allDevices as &$d) {
    if (empty($d['device_name']) || $d['device_name'] === 'Level_sensor') {
        $d['device_name'] = !empty($d['location']) ? $d['location'] : 'Sensor ' . substr($d['mac_address'], -8);
    }
    $hasLiveData = ($d['recorded_at'] !== null && $d['water_level'] !== null && (int)$d['water_level'] >= 0);
    if ($hasLiveData) {
        $status = strtoupper($d['power_status'] ?? 'OFF');
        if ($status === 'ON' || $status === 'ACTIVE') {
            $initialPowerOn++;
        } else {
            $initialPowerOff++;
        }
        if (floatval($d['water_level']) <= 25.0 && floatval($d['water_level']) >= 0) {
            $initialLowWater++;
        }
    }
}
unset($d);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sunfra Water & MAC Monitoring - Real-Time Telemetry & Alert System</title>
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <!-- Main Stylesheet -->
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<div class="dashboard-container">

    <!-- 1. HEADER CARD -->
    <header class="header-card">
        <div class="header-left">
            <div class="logo-icon-box" title="Sunfra Water Systems">
                <!-- Water Droplet SVG Icon -->
                <svg viewBox="0 0 24 24">
                    <path d="M12 2.69l5.66 5.66a8 8 0 1 1-11.31 0z"></path>
                </svg>
            </div>
            <div class="header-titles">
                <h1>Sunfra Water & MAC Monitoring</h1>
                <p>Real-Time MAC Device Telemetry & Automatic WhatsApp Alert System</p>
            </div>
        </div>

        <div class="header-right">
            <div class="time-badge" title="Live System Timestamp">
                <span class="pulse-dot"></span>
                <span id="liveClockText"><?= date('d/m/Y, H:i:s') ?></span>
            </div>
            <button id="addDeviceBtn" class="btn-primary" type="button">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                    <line x1="12" y1="5" x2="12" y2="19"></line>
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                </svg>
                + Add Device
            </button>
        </div>
    </header>

    <!-- 2. CUSTOMIZATION & MONITORING FILTERS CARD -->
    <section class="filter-card">
        <div class="filter-card-header">
            <div class="filter-title">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="3"></circle>
                    <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path>
                </svg>
                Customization &amp; Monitoring Filters
            </div>
            <div class="filter-subtitle">
                Filter by custom Date/Time range or view a particular MAC Address
            </div>
        </div>

        <div class="filter-form-grid">
            <div class="form-group">
                <label for="filterFrom">FILTER DATE &amp; TIME (FROM)</label>
                <div class="input-with-icon">
                    <input type="datetime-local" id="filterFrom" class="input-field" placeholder="dd - mm - yyyy --:--">
                </div>
            </div>

            <div class="form-group">
                <label for="filterTo">FILTER DATE &amp; TIME (TO)</label>
                <div class="input-with-icon">
                    <input type="datetime-local" id="filterTo" class="input-field" placeholder="dd - mm - yyyy --:--">
                </div>
            </div>

            <div class="form-group">
                <label for="filterMacSelect">MAC ADDRESS FILTER</label>
                <select id="filterMacSelect" class="input-field">
                    <option value="All MAC Addresses">All MAC Addresses</option>
                    <?php foreach ($allDevices as $dev): ?>
                        <option value="<?= htmlspecialchars($dev['mac_address']) ?>">
                            <?= htmlspecialchars($dev['mac_address']) ?> - <?= htmlspecialchars($dev['device_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="filter-actions">
            <button type="button" id="applyFilterBtn" class="btn-filter">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                    <circle cx="11" cy="11" r="8"></circle>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                </svg>
                Apply Filter
            </button>
            <button type="button" id="resetFilterBtn" class="btn-reset">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                    <polyline points="1 4 1 10 7 10"></polyline>
                    <path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"></path>
                </svg>
                Reset
            </button>
        </div>
    </section>

    <!-- 3. METRIC STATS CARDS (4 CARDS) -->
    <div class="metrics-grid">
        <!-- Card 1: Total Monitored Devices -->
        <div class="metric-card accent-blue">
            <div class="metric-content">
                <span class="metric-label">TOTAL MONITORED DEVICES</span>
                <span class="metric-value" id="statTotalDevices"><?= $initialTotal ?></span>
            </div>
            <div class="metric-icon-box" title="Monitored Devices">
                <!-- Laptop Icon -->
                <svg class="icon-device-laptop" viewBox="0 0 24 24" stroke-width="2">
                    <rect x="2" y="3" width="20" height="14" rx="2" ry="2"></rect>
                    <line x1="1" y1="20" x2="23" y2="20"></line>
                </svg>
            </div>
        </div>

        <!-- Card 2: Devices Power On -->
        <div class="metric-card accent-green">
            <div class="metric-content">
                <span class="metric-label">DEVICES POWER ON</span>
                <span class="metric-value" id="statPowerOn"><?= $initialPowerOn ?></span>
            </div>
            <div class="metric-icon-box" title="Power ON Devices">
                <!-- Lightning Bolt Icon -->
                <svg class="icon-lightning" viewBox="0 0 24 24" stroke-width="2">
                    <polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon>
                </svg>
            </div>
        </div>

        <!-- Card 3: Devices Off Alerts -->
        <div class="metric-card accent-red">
            <div class="metric-content">
                <span class="metric-label">DEVICES OFF ALERTS</span>
                <span class="metric-value" id="statPowerOffAlerts"><?= $initialPowerOff ?></span>
            </div>
            <div class="metric-icon-box" title="Power OFF Alerts">
                <!-- Solid Red Warning Circle -->
                <div class="icon-red-circle"></div>
            </div>
        </div>

        <!-- Card 4: Water Level <= 25% Alerts -->
        <div class="metric-card accent-amber">
            <div class="metric-content">
                <span class="metric-label">WATER LEVEL &le; 25% ALERTS</span>
                <span class="metric-value" id="statWaterAlerts"><?= $initialLowWater ?></span>
            </div>
            <div class="metric-icon-box" title="Low Water Warning">
                <!-- Warning Triangle -->
                <svg class="icon-warning-triangle" viewBox="0 0 24 24" stroke-width="2">
                    <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path>
                    <line x1="12" y1="9" x2="12" y2="13"></line>
                    <line x1="12" y1="17" x2="12.01" y2="17"></line>
                </svg>
            </div>
        </div>
    </div>

    <!-- 4. MAC DEVICES & TELEMETRY RECORDS TABLE -->
    <section class="table-card">
        <div class="table-card-header">
            <div class="table-title">
                <span style="font-size: 1.2rem;">📊</span> MAC Devices &amp; Telemetry Records
            </div>
            <div class="table-header-right">
                <button type="button" id="openSimulateBtn" class="btn-simulate">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon>
                    </svg>
                    Simulate Telemetry Update API
                </button>
                <span class="mac-format-tag">MAC Format: XX-XX-XX-XX-XX-XX</span>
            </div>
        </div>

        <div class="table-wrapper">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>LAST TELEMETRY TIME</th>
                        <th>MAC ADDRESS</th>
                        <th>DEVICE &amp; LOCATION</th>
                        <th>WATER LEVEL (%)</th>
                        <th>POWER STATUS</th>
                        <th>ACTIONS</th>
                    </tr>
                </thead>
                <tbody id="devicesTableBody">
                    <!-- Populated dynamically via JavaScript -->
                </tbody>
            </table>
        </div>
    </section>



</div>

<!-- ==========================================================================
     MODALS
     ========================================================================== -->

<!-- A. ADD DEVICE MODAL (Matches user requirement exact title & fields) -->
<div class="modal-overlay" id="addDeviceModal">
    <div class="modal-card">
        <div class="modal-header">
            <h3>Add Monitored MAC Device</h3>
            <button type="button" class="modal-close-btn" id="closeAddDeviceBtn">&times;</button>
        </div>
        <form id="addDeviceForm">
            <div class="modal-body">
                <div class="modal-form-row">
                    <label for="inputMacAddress">MAC Address</label>
                    <input 
                        type="text" 
                        id="inputMacAddress" 
                        class="input-field" 
                        placeholder="e.g. C4-4F-33-24-7C-59" 
                        maxlength="17" 
                        required 
                        autocomplete="off"
                    >
                    <div class="form-hint">Standard 12-character MAC identifier (format: XX-XX-XX-XX-XX-XX)</div>
                </div>

                <div class="modal-form-row">
                    <label for="inputDeviceName">Device / Location Name</label>
                    <input 
                        type="text" 
                        id="inputDeviceName" 
                        class="input-field" 
                        placeholder="e.g. Main Overhead Tank - Building A" 
                        required
                    >
                    <div class="form-hint">Physical location or reservoir name monitored by this sensor</div>
                </div>

            </div>
            <div class="modal-footer">
                <button type="button" class="btn-secondary" id="cancelAddDeviceBtn">Cancel</button>
                <button type="submit" class="btn-primary">
                    + Add Device
                </button>
            </div>
        </form>
    </div>
</div>

<!-- B. EDIT MONITORED DEVICE MODAL -->
<div class="modal-overlay" id="editDeviceModal">
    <div class="modal-card">
        <div class="modal-header">
            <h3>Edit Monitored Device</h3>
            <button type="button" class="modal-close-btn" id="closeEditDeviceBtn">&times;</button>
        </div>
        <form id="editDeviceForm">
            <div class="modal-body">
                <input type="hidden" id="editOldMacAddress">
                <div class="modal-form-row">
                    <label for="editMacAddress">MAC Address</label>
                    <input 
                        type="text" 
                        id="editMacAddress" 
                        class="input-field" 
                        placeholder="e.g. C4-4F-33-24-7C-59" 
                        maxlength="17" 
                        required 
                        autocomplete="off"
                    >
                    <div class="form-hint">Standard 12-character MAC identifier</div>
                </div>

                <div class="modal-form-row">
                    <label for="editDeviceName">Device / Location Name</label>
                    <input 
                        type="text" 
                        id="editDeviceName" 
                        class="input-field" 
                        placeholder="e.g. Main Overhead Tank - Building A" 
                        required
                    >
                    <div class="form-hint">Physical location or reservoir name monitored by this sensor</div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-secondary" id="cancelEditDeviceBtn">Cancel</button>
                <button type="submit" class="btn-primary">
                    Save Changes
                </button>
            </div>
        </form>
    </div>
</div>

<!-- C. SIMULATE TELEMETRY UPDATE API MODAL -->
<div class="modal-overlay" id="simulateModal">
    <div class="modal-card">
        <div class="modal-header">
            <h3>Simulate Telemetry Update API</h3>
            <button type="button" class="modal-close-btn" id="closeSimulateBtn">&times;</button>
        </div>
        <form id="simulateForm">
            <div class="modal-body">
                <div class="modal-form-row">
                    <label for="simDeviceSelect">Target Monitored Device (MAC)</label>
                    <select id="simDeviceSelect" class="input-field"></select>
                </div>

                <div class="modal-form-row">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
                        <label for="simWaterSelect" style="margin-bottom: 0;">Water Level Status (0, 25, 75, 100)</label>
                        <span style="font-size: 0.75rem; color: #ef4444; font-weight: 600;">(Alert triggers if &le; 25%)</span>
                    </div>
                    <select id="simWaterSelect" class="input-field">
                        <option value="0">0% - Critical Empty (Alert)</option>
                        <option value="25">25% - Low Water Level (Alert)</option>
                        <option value="75" selected>75% - Normal Water Level</option>
                        <option value="100">100% - Tank Full</option>
                    </select>
                </div>

                <div class="modal-form-row">
                    <label for="simPowerSelect">Power Status</label>
                    <select id="simPowerSelect" class="input-field">
                        <option value="ON" selected>Power ON (Normal Operation)</option>
                        <option value="OFF">Power OFF (Triggers Power Alert)</option>
                    </select>
                </div>

                <div class="modal-form-row">
                    <label>Simulated Curl Command</label>
                    <pre id="simCurlCode" class="code-snippet-box" style="margin-top: 4px; font-size: 0.78rem;"></pre>
                </div>

                <div class="modal-form-row">
                    <label>Live API Response</label>
                    <pre id="simApiResponse" class="code-snippet-box" style="background: #1e293b; color: #a5f3fc; min-height: 48px; max-height: 120px;">Ready to send telemetry...</pre>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-secondary" id="cancelSimulateBtn">Close</button>
                <button type="submit" class="btn-primary" style="background: #0284c7;">
                    ⚡ Send Telemetry to API
                </button>
            </div>
        </form>
    </div>
</div>

<!-- C. REAL-TIME WHATSAPP TOAST NOTIFICATION -->
<div class="whatsapp-toast" id="whatsappToast">
    <div style="font-size: 1.8rem; line-height: 1;">📱</div>
    <div class="whatsapp-toast-content">
        <h4>WhatsApp Alert Dispatched!</h4>
        <p id="whatsappToastMsg"></p>
    </div>
</div>

<!-- Main Script -->
<script src="assets/js/app.js"></script>
</body>
</html>
