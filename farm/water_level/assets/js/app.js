/**
 * Sunfra Water & MAC Monitoring - Frontend Application Logic
 */

document.addEventListener('DOMContentLoaded', () => {
    initClock();
    loadDashboardData();
    setupEventListeners();
    // Auto-refresh dashboard data every 10 seconds for live monitoring
    setInterval(() => {
        loadDashboardData();
    }, 10000);
});

// Global state
let currentDevices = [];
let allMacs = [];

/**
 * 1. Live Real-Time Clock matching format: DD/MM/YYYY, HH:mm:ss
 */
function initClock() {
    const clockElement = document.getElementById('liveClockText');
    if (!clockElement) return;

    function update() {
        const now = new Date();
        const day = String(now.getDate()).padStart(2, '0');
        const month = String(now.getMonth() + 1).padStart(2, '0');
        const year = now.getFullYear();
        const hours = String(now.getHours()).padStart(2, '0');
        const minutes = String(now.getMinutes()).padStart(2, '0');
        const seconds = String(now.getSeconds()).padStart(2, '0');

        clockElement.textContent = `${day}/${month}/${year}, ${hours}:${minutes}:${seconds}`;
    }

    update();
    setInterval(update, 1000);
}

/**
 * 2. Setup Modals, Buttons and Filter Listeners
 */
function setupEventListeners() {
    // Open Add Device Modal
    const addDeviceBtn = document.getElementById('addDeviceBtn');
    const addDeviceModal = document.getElementById('addDeviceModal');
    const closeAddDeviceBtn = document.getElementById('closeAddDeviceBtn');
    const cancelAddDeviceBtn = document.getElementById('cancelAddDeviceBtn');

    if (addDeviceBtn && addDeviceModal) {
        addDeviceBtn.addEventListener('click', () => {
            document.getElementById('addDeviceForm').reset();
            addDeviceModal.classList.add('active');
            document.getElementById('inputMacAddress').focus();
        });
    }

    if (closeAddDeviceBtn) {
        closeAddDeviceBtn.addEventListener('click', () => {
            addDeviceModal.classList.remove('active');
        });
    }

    if (cancelAddDeviceBtn) {
        cancelAddDeviceBtn.addEventListener('click', () => {
            addDeviceModal.classList.remove('active');
        });
    }

    // Auto MAC Address formatting (e.g. C4-4F-33-24-7C-59)
    const macInput = document.getElementById('inputMacAddress');
    if (macInput) {
        macInput.addEventListener('input', (e) => {
            let val = e.target.value.toUpperCase().replace(/[^0-9A-F]/g, '');
            if (val.length > 12) val = val.substring(0, 12);
            let formatted = '';
            for (let i = 0; i < val.length; i++) {
                if (i > 0 && i % 2 === 0) formatted += '-';
                formatted += val[i];
            }
            e.target.value = formatted;
        });
    }

    // Add Device Form Submit
    const addDeviceForm = document.getElementById('addDeviceForm');
    if (addDeviceForm) {
        addDeviceForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const mac = document.getElementById('inputMacAddress').value.trim();
            const name = document.getElementById('inputDeviceName').value.trim();
            const waterEl = document.getElementById('inputInitialWater');
            const powerEl = document.getElementById('inputInitialPower');
            const water = waterEl ? parseFloat(waterEl.value) : 75.0;
            const power = powerEl ? powerEl.value : 'ON';

            try {
                const response = await fetch('api/devices.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        mac_address: mac,
                        device_name: name,
                        water_level: water,
                        power_status: power
                    })
                });

                const result = await response.json();
                if (result.status === 'success') {
                    addDeviceModal.classList.remove('active');
                    showToast('Device Added', `Monitored device ${mac} registered successfully!`, 'success');
                    loadDashboardData();
                } else {
                    alert(result.message || 'Error adding device');
                }
            } catch (err) {
                console.error(err);
                alert('Connection error occurred while adding device.');
            }
        });
    }

    // Edit Device Modal Listeners
    const editDeviceModal = document.getElementById('editDeviceModal');
    const closeEditDeviceBtn = document.getElementById('closeEditDeviceBtn');
    const cancelEditDeviceBtn = document.getElementById('cancelEditDeviceBtn');
    const editDeviceForm = document.getElementById('editDeviceForm');

    if (closeEditDeviceBtn && editDeviceModal) {
        closeEditDeviceBtn.addEventListener('click', () => editDeviceModal.classList.remove('active'));
    }
    if (cancelEditDeviceBtn && editDeviceModal) {
        cancelEditDeviceBtn.addEventListener('click', () => editDeviceModal.classList.remove('active'));
    }

    // Auto MAC Address formatting for Edit Modal
    const editMacInput = document.getElementById('editMacAddress');
    if (editMacInput) {
        editMacInput.addEventListener('input', (e) => {
            let val = e.target.value.toUpperCase().replace(/[^0-9A-F]/g, '');
            if (val.length > 12) val = val.substring(0, 12);
            let formatted = '';
            for (let i = 0; i < val.length; i++) {
                if (i > 0 && i % 2 === 0) formatted += '-';
                formatted += val[i];
            }
            e.target.value = formatted;
        });
    }

    if (editDeviceForm) {
        editDeviceForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const oldMac = document.getElementById('editOldMacAddress').value.trim();
            const newMac = document.getElementById('editMacAddress').value.trim();
            const name = document.getElementById('editDeviceName').value.trim();

            try {
                const response = await fetch('api/devices.php', {
                    method: 'PUT',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        old_mac_address: oldMac,
                        mac_address: newMac,
                        device_name: name
                    })
                });

                const result = await response.json();
                if (result.status === 'success') {
                    editDeviceModal.classList.remove('active');
                    showToast('Device Updated', `Updated details for ${newMac}`, 'success');
                    loadDashboardData();
                } else {
                    alert(result.message || 'Error updating device');
                }
            } catch (err) {
                console.error(err);
                alert('Connection error occurred while updating device.');
            }
        });
    }

    // Open Simulate Telemetry Modal
    const openSimulateBtn = document.getElementById('openSimulateBtn');
    const simulateModal = document.getElementById('simulateModal');
    const closeSimulateBtn = document.getElementById('closeSimulateBtn');
    const cancelSimulateBtn = document.getElementById('cancelSimulateBtn');

    if (openSimulateBtn && simulateModal) {
        openSimulateBtn.addEventListener('click', () => {
            populateSimulatorSelect();
            simulateModal.classList.add('active');
            updateSimulateCurl();
        });
    }

    if (closeSimulateBtn) {
        closeSimulateBtn.addEventListener('click', () => simulateModal.classList.remove('active'));
    }
    if (cancelSimulateBtn) {
        cancelSimulateBtn.addEventListener('click', () => simulateModal.classList.remove('active'));
    }

    // Simulate water status select (0, 25, 75, 100)
    const simWaterSelect = document.getElementById('simWaterSelect');
    if (simWaterSelect) {
        simWaterSelect.addEventListener('change', updateSimulateCurl);
    }

    const simDeviceSelect = document.getElementById('simDeviceSelect');
    const simPowerSelect = document.getElementById('simPowerSelect');
    if (simDeviceSelect) simDeviceSelect.addEventListener('change', updateSimulateCurl);
    if (simPowerSelect) simPowerSelect.addEventListener('change', updateSimulateCurl);

    // Simulate Telemetry Form Submit
    const simulateForm = document.getElementById('simulateForm');
    if (simulateForm) {
        simulateForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const mac = document.getElementById('simDeviceSelect').value;
            const water = parseInt(document.getElementById('simWaterSelect').value, 10);
            const power = document.getElementById('simPowerSelect').value;

            try {
                const response = await fetch('api/telemetry.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        mac: mac,
                        water_level: water,
                        power_status: power
                    })
                });

                const result = await response.json();
                document.getElementById('simApiResponse').textContent = JSON.stringify(result, null, 2);

                if (result.status === 'success') {
                    // Check if alerts triggered
                    if (result.alerts && result.alerts.length > 0) {
                        result.alerts.forEach(alert => {
                            showWhatsAppAlert(alert.message);
                        });
                    }

                    showToast('Telemetry Ingested', `Updated MAC ${mac} to ${water}% water, Power: ${power}`, 'info');
                    loadDashboardData();
                }
            } catch (err) {
                console.error(err);
                alert('Failed to send telemetry update.');
            }
        });
    }

    // Filter Buttons
    const applyFilterBtn = document.getElementById('applyFilterBtn');
    const resetFilterBtn = document.getElementById('resetFilterBtn');

    if (applyFilterBtn) {
        applyFilterBtn.addEventListener('click', () => {
            const from = document.getElementById('filterFrom').value;
            const to = document.getElementById('filterTo').value;
            const mac = document.getElementById('filterMacSelect').value;
            loadDashboardData(from, to, mac);
        });
    }

    if (resetFilterBtn) {
        resetFilterBtn.addEventListener('click', () => {
            document.getElementById('filterFrom').value = '';
            document.getElementById('filterTo').value = '';
            document.getElementById('filterMacSelect').value = 'All MAC Addresses';
            loadDashboardData();
        });
    }

    // Modal background click to close
    window.addEventListener('click', (e) => {
        if (e.target.classList.contains('modal-overlay')) {
            e.target.classList.remove('active');
        }
    });
}

function updateSimulateCurl() {
    const simDeviceSelect = document.getElementById('simDeviceSelect');
    const simWaterSelect = document.getElementById('simWaterSelect');
    const simPowerSelect = document.getElementById('simPowerSelect');
    const simCurlCode = document.getElementById('simCurlCode');

    if (!simDeviceSelect || !simWaterSelect || !simPowerSelect || !simCurlCode) return;

    const mac = simDeviceSelect.value || 'C4-4F-33-24-7C-59';
    const water = simWaterSelect.value;
    const power = simPowerSelect.value;
    const origin = window.location.origin;

    simCurlCode.textContent = `curl -X POST "${origin}/api/telemetry.php" \\\n  -H "Content-Type: application/json" \\\n  -d '{"mac":"${mac}", "water_level":${water}, "power_status":"${power}"}'`;
}

function populateSimulatorSelect() {
    const sel = document.getElementById('simDeviceSelect');
    if (!sel) return;
    sel.innerHTML = '';
    currentDevices.forEach(d => {
        const opt = document.createElement('option');
        opt.value = d.mac_address;
        opt.textContent = `${d.mac_address} (${d.device_name})`;
        sel.appendChild(opt);
    });
}

/**
 * 3. Load Dashboard Data (Stats + Devices Table)
 */
async function loadDashboardData(from = '', to = '', mac = '') {
    try {
        // 1. Fetch Stats
        const statsRes = await fetch('api/stats.php');
        const statsJson = await statsRes.json();

        if (statsJson.status === 'success') {
            document.getElementById('statTotalDevices').textContent = statsJson.stats.total_devices;
            document.getElementById('statPowerOn').textContent = statsJson.stats.devices_power_on;
            document.getElementById('statPowerOffAlerts').textContent = statsJson.stats.devices_off_alerts;
            document.getElementById('statWaterAlerts').textContent = statsJson.stats.water_level_low_alerts;

            // Populate MAC dropdown in filter if empty
            const filterMacSelect = document.getElementById('filterMacSelect');
            if (filterMacSelect && filterMacSelect.options.length <= 1) {
                statsJson.mac_list.forEach(item => {
                    const opt = document.createElement('option');
                    opt.value = item.mac_address;
                    opt.textContent = `${item.mac_address} - ${item.device_name}`;
                    filterMacSelect.appendChild(opt);
                });
            }
        }

        // 2. Fetch Devices with Filters
        let url = 'api/devices.php';
        const params = new URLSearchParams();
        if (from) params.append('from', from);
        if (to) params.append('to', to);
        if (mac && mac !== 'All MAC Addresses') params.append('mac', mac);

        if ([...params].length > 0) {
            url += '?' + params.toString();
        }

        const devRes = await fetch(url);
        const devJson = await devRes.json();

        if (devJson.status === 'success') {
            currentDevices = devJson.devices;
            renderDevicesTable(devJson.devices);
        }
    } catch (err) {
        console.error('Error fetching dashboard data:', err);
    }
}

/**
 * 4. Render Devices & Telemetry Table
 */
function renderDevicesTable(devices) {
    const tbody = document.getElementById('devicesTableBody');
    if (!tbody) return;

    if (!devices || devices.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="6" style="text-align: center; padding: 30px; color: #64748b;">
                    No monitored MAC devices found matching your criteria.
                </td>
            </tr>
        `;
        return;
    }

    tbody.innerHTML = '';
    devices.forEach(device => {
        const tr = document.createElement('tr');

        const hasLiveData = device.has_live_data && device.last_telemetry_time !== null && device.water_level !== null;

        // Format telemetry time (only show live time if API hit)
        let timeStr = '<span style="color: #94a3b8; font-size: 0.82rem; font-style: italic;">Waiting for API hit...</span>';
        if (hasLiveData && device.last_telemetry_time) {
            const dt = new Date(device.last_telemetry_time.replace(' ', 'T'));
            if (!isNaN(dt.getTime())) {
                const day = String(dt.getDate()).padStart(2, '0');
                const month = String(dt.getMonth() + 1).padStart(2, '0');
                const year = dt.getFullYear();
                const hours = String(dt.getHours()).padStart(2, '0');
                const minutes = String(dt.getMinutes()).padStart(2, '0');
                const seconds = String(dt.getSeconds()).padStart(2, '0');
                timeStr = `${day}/${month}/${year}, ${hours}:${minutes}:${seconds}`;
            } else {
                timeStr = device.last_telemetry_time;
            }
        }

        // Water level calculation
        let waterHtml = '';
        if (hasLiveData) {
            const water = parseFloat(device.water_level);
            let waterColorClass = 'high';
            if (water <= 25) {
                waterColorClass = 'low';
            } else if (water <= 50) {
                waterColorClass = 'medium';
            }
            waterHtml = `
                <div class="water-level-container">
                    <div class="water-progress-track">
                        <div class="water-progress-bar ${waterColorClass}" style="width: ${water}%;"></div>
                    </div>
                    <span class="water-level-text ${water <= 25 ? 'low' : ''}">${water}%</span>
                </div>
            `;
        } else {
            waterHtml = `
                <div class="water-level-container">
                    <div class="water-progress-track">
                        <div class="water-progress-bar" style="width: 0%;"></div>
                    </div>
                    <span class="water-level-text" style="color: #94a3b8; font-weight: 500;">--</span>
                </div>
            `;
        }

        // Power status
        let powerBadge = '';
        if (hasLiveData) {
            const isPowerOn = (device.power_status || '').toUpperCase() === 'ON';
            powerBadge = isPowerOn 
                ? `<span class="status-pill status-on"><span class="status-pill-dot"></span>POWER ON</span>`
                : `<span class="status-pill status-off"><span class="status-pill-dot"></span>POWER OFF</span>`;
        } else {
            powerBadge = `<span class="status-pill" style="background-color: #f1f5f9; color: #64748b; border: 1px solid #cbd5e1;"><span class="status-pill-dot" style="background-color: #94a3b8;"></span>WAITING</span>`;
        }

        tr.innerHTML = `
            <td>
                <div style="font-weight: 500; font-size: 0.85rem;">${timeStr}</div>
            </td>
            <td>
                <span class="mac-badge">${escapeHtml(device.mac_address)}</span>
            </td>
            <td>
                <div class="device-name-bold">${escapeHtml(device.device_name)}</div>
                <div class="device-location-sub">Monitored Sensor Unit</div>
            </td>
            <td>
                ${waterHtml}
            </td>
            <td>
                ${powerBadge}
            </td>
            <td>
                <div class="table-actions">
                    <button class="btn-action-icon" title="Edit Device Details" onclick="openEditModal('${escapeHtml(device.mac_address)}', '${escapeHtml(device.device_name)}')">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9"></path><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path></svg>
                    </button>
                    <button class="btn-action-icon btn-delete" title="Delete Device" onclick="confirmDeleteDevice('${escapeHtml(device.mac_address)}')">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                    </button>
                </div>
            </td>
        `;
        tbody.appendChild(tr);
    });
}

/**
 * 5. Quick Actions
 */
window.openEditModal = function(mac, currentName) {
    const modal = document.getElementById('editDeviceModal');
    if (!modal) return;
    document.getElementById('editOldMacAddress').value = mac;
    document.getElementById('editMacAddress').value = mac;
    document.getElementById('editDeviceName').value = currentName;
    modal.classList.add('active');
    document.getElementById('editDeviceName').focus();
};

window.confirmDeleteDevice = async function(mac) {
    if (!confirm(`Are you sure you want to delete monitored device ${mac}? This will also delete its telemetry history.`)) {
        return;
    }

    try {
        const res = await fetch('api/devices.php', {
            method: 'DELETE',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ mac_address: mac })
        });
        const json = await res.json();
        if (json.status === 'success') {
            showToast('Deleted', `Device ${mac} removed.`, 'info');
            loadDashboardData();
        }
    } catch (e) {
        alert('Failed to delete device.');
    }
};

/**
 * 6. WhatsApp Real-Time Notification Toast Simulation
 */
function showWhatsAppAlert(message) {
    const toast = document.getElementById('whatsappToast');
    const msgEl = document.getElementById('whatsappToastMsg');
    if (!toast || !msgEl) return;

    msgEl.textContent = message;
    toast.classList.add('active');

    // Auto dismiss after 6 seconds
    setTimeout(() => {
        toast.classList.remove('active');
    }, 6000);
}

/**
 * 7. General Toast
 */
function showToast(title, body, type = 'info') {
    // Quick notification banner
    console.log(`[Toast ${type}] ${title}: ${body}`);
}

function escapeHtml(str) {
    if (!str) return '';
    return str.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;");
}
