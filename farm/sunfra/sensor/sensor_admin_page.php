<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Sunfra Admin Dashboard</title>

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>

<style>
* { box-sizing: border-box; }

body {
    margin: 0;
    font-family: 'Poppins', sans-serif;
    background: radial-gradient(circle at top, #1e293b, #020617);
    color: #fff;
    padding: 40px;
}

.dashboard {
    max-width: 1280px;
    margin: auto;
}

.top-bar {
    background: linear-gradient(135deg, #6366f1, #22d3ee);
    padding: 18px 22px;
    border-radius: 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    box-shadow: 0 20px 40px rgba(0,0,0,0.4);
    margin-bottom: 35px;
    gap: 12px;
}

.top-bar h1 {
    margin: 0;
    font-size: 26px;
    font-weight: 600;
}

.load-btn,
.back-btn,
.add-btn,
.edit-btn,
.save-btn,
.cancel-btn {
    padding: 12px 20px;
    border: none;
    border-radius: 30px;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
}

.load-btn {
    background: linear-gradient(135deg, #facc15, #fde047);
}

.back-btn {
    color: #fff;
    background: linear-gradient(135deg, #64748b, #334155);
}

.add-btn,
.save-btn {
    color: #fff;
    background: linear-gradient(135deg, #22c55e, #16a34a);
}

.edit-btn {
    color: #fff;
    background: linear-gradient(135deg, #3b82f6, #2563eb);
    padding: 8px 14px;
    font-size: 13px;
}

.delete-btn {
    color: #fff;
    background: linear-gradient(135deg, #ef4444, #dc2626);
    padding: 8px 14px;
    font-size: 13px;
}

.cancel-btn {
    background: rgba(255,255,255,0.14);
    color: #fff;
}

.table-card {
    background: rgba(255,255,255,0.08);
    backdrop-filter: blur(15px);
    border-radius: 20px;
    padding: 25px;
    box-shadow: 0 15px 40px rgba(0,0,0,0.5);
    margin-bottom: 40px;
}

.data-table {
    width: 100%;
    border-collapse: collapse;
}

.data-table th, .data-table td {
    padding: 14px;
    text-align: left;
    border-bottom: 1px solid rgba(255,255,255,0.08);
}

.data-table th {
    cursor: pointer;
    background: rgba(255,255,255,0.1);
    position: sticky;
    top: 0;
}

.data-table tr:hover {
    background: rgba(255,255,255,0.07);
}

.badge {
    display: inline-block;
    padding: 6px 12px;
    border-radius: 20px;
    background: linear-gradient(135deg, #22c55e, #16a34a);
    font-size: 12px;
}

.modal {
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,0.6);
    display: none;
    justify-content: center;
    align-items: center;
    padding: 20px;
}

.modal-box {
    background: rgba(15,23,42,0.96);
    padding: 30px;
    border-radius: 20px;
    width: 100%;
    max-width: 430px;
    box-shadow: 0 25px 60px rgba(0,0,0,0.45);
}

.modal-box input,
.modal-box select {
    width: 100%;
    padding: 12px;
    margin-bottom: 15px;
    border-radius: 10px;
    border: none;
    outline: none;
}

.modal-actions {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
}

.muted {
    opacity: 0.7;
    font-size: 13px;
    margin-top: 8px;
}

.action-cell {
    white-space: nowrap;
}
</style>
</head>

<body>

<div class="dashboard">
    <div class="top-bar">
        <h1>Sunfra Admin Panel</h1>
        <div style="display:flex;gap:10px;flex-wrap:wrap;justify-content:flex-end;">
            <a class="back-btn" href="http://localhost/farm/sunfra/login/sunfra_client_registration_to_web.php" style="text-decoration:none;display:inline-flex;align-items:center;justify-content:center;">
                <i class="fas fa-arrow-left" style="margin-right:8px;"></i> Back to Dashboard
            </a>
            <button class="load-btn" onclick="toggleClients()">View Clients</button>
            <button class="add-btn" onclick="openModal()">Add New Data</button>
        </div>
    </div>

    <div class="table-card" id="tableCard" style="display:none;">
        <div style="overflow:auto;">
            <div class="table-header" style="display:grid;grid-template-columns:120px 1fr 1.5fr 160px;gap:10px;opacity:.6;margin-bottom:10px;">
                <div>CLIENT ID</div>
                <div>USERNAME</div>
                <div>COMPANY</div>
                <div>STATUS</div>
            </div>
            <div id="tableBody"></div>
        </div>
    </div>

    <div class="table-card">
        <h2>Sensor MAC Data</h2>

        <input type="text" id="searchInput" placeholder="Search..."
            onkeyup="filterTable()"
            style="padding:10px 16px;border-radius:20px;border:none;width:260px;max-width:100%;margin-bottom:15px;">

        <div style="overflow:auto;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th onclick="sortTable('client_id')">Client ID</th>
                        <th onclick="sortTable('mac_address')">MAC Address</th>
                        <th onclick="sortTable('location')">Location</th>
                        <th onclick="sortTable('mac_address_name')">Name</th>
                        <th onclick="sortTable('type')">Type</th>
                        <th onclick="sortTable('date')">Date</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody id="sensorTableBody"></tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal" id="addModal">
	<div class="modal-box">
		<h3 id="modalTitle">Add New Sensor</h3>
        <input type="hidden" id="record_id">
		<input id="client_id" placeholder="Client ID">
		<input id="mac_address" placeholder="MAC Address">
        <input id="location" placeholder="Location">
		<select id="type">
			<option value="">Select Sensor Type</option>
			<option value="Silo Monitoring">Silo Monitoring</option>
			<option value="Water Flow Monitoring">Water Flow Monitoring</option>
			<option value="Temperature Monitoring">Temperature Monitoring</option>
			<option value="Water Level Monitoring">Water Level Monitoring</option>
		</select>
		<input id="mac_address_name" placeholder="Sensor Name">
		<div class="modal-actions">
			<button class="cancel-btn" onclick="closeModal()">Cancel</button>
			<button class="save-btn" onclick="saveMacData()">Save</button>
		</div>
        <div class="muted">Use Edit to update an existing row.</div>
	</div>
</div>

<script>
let macData = [];
let sortOrder = {};
let dataLoaded = false;

const apiBase = "http://localhost/farm/sunfra/sensor";
const clientJsonUrl = "http://localhost/farm/sunfra/login/sunfra_client_json.php";
const fields = {
    recordId: document.getElementById("record_id"),
    clientId: document.getElementById("client_id"),
    macAddress: document.getElementById("mac_address"),
    location: document.getElementById("location"),
    type: document.getElementById("type"),
    macAddressName: document.getElementById("mac_address_name")
};

document.addEventListener("DOMContentLoaded", loadMacData);

function loadMacData() {
    fetch(`${apiBase}/mac_data_json.php`)
        .then(res => res.json())
        .then(res => {
            macData = res.data || [];
            renderSensorTable(macData);
        })
        .catch(() => {
            renderSensorTable([]);
            alert("Could not load sensor data");
        });
}

function renderSensorTable(data) {
    const body = document.getElementById("sensorTableBody");
    body.innerHTML = "";

    data.forEach(d => {
        const rowId = d.id ?? "";
        const recordData = encodeURIComponent(JSON.stringify({
            id: rowId,
            client_id: d.client_id ?? "",
            mac_address: d.mac_address ?? "",
            location: d.location ?? "",
            type: d.type ?? "",
            mac_address_name: d.mac_address_name ?? ""
        }));
        body.innerHTML += `
            <tr>
                <td>#${d.client_id ?? ""}</td>
                <td>${d.mac_address ?? ""}</td>
                <td>${d.location ?? ""}</td>
                <td>${d.mac_address_name ?? ""}</td>
                <td>${d.type ?? ""}</td>
                <td><span class="badge">${d.date ?? ""}</span></td>
                <td class="action-cell">
                    <button class="edit-btn" data-record="${recordData}" onclick="openModalFromButton(this)">Edit</button>
                    <button class="delete-btn" data-record="${recordData}" onclick="deleteSensorFromButton(this)">Delete</button>
                </td>
            </tr>`;
    });
}

function openModalFromButton(button) {
    const record = JSON.parse(decodeURIComponent(button.dataset.record));
    openModal(record);
}

function deleteSensorFromButton(button) {
    const record = JSON.parse(decodeURIComponent(button.dataset.record));
    deleteSensor(record);
}

function sortTable(key) {
    sortOrder[key] = !sortOrder[key];
    macData.sort((a, b) => {
        const first = String(a[key] ?? "");
        const second = String(b[key] ?? "");
        return sortOrder[key] ? first.localeCompare(second) : second.localeCompare(first);
    });
    renderSensorTable(macData);
}

function filterTable() {
    const value = searchInput.value.toLowerCase();
    renderSensorTable(macData.filter(d =>
        Object.values(d).join(" ").toLowerCase().includes(value)
    ));
}

function toggleClients() {
    const card = tableCard;
    if (!dataLoaded) {
        fetch(clientJsonUrl)
            .then(r => r.json())
            .then(data => {
                tableBody.innerHTML = "";
                Object.values(data).flat().forEach(c => {
                    tableBody.innerHTML += `
                    <div class="row" style="display:grid;grid-template-columns:120px 1fr 1.5fr 160px;gap:10px;padding:15px;border-radius:15px;background:rgba(255,255,255,0.05);margin-bottom:10px;">
                        <div>#${c.client_id ?? ""}</div>
                        <div>${c.username ?? ""}</div>
                        <div>${c.company_name ?? ""}</div>
                        <div>${c.status ?? ""}</div>
                    </div>`;
                });
                dataLoaded = true;
                card.style.display = "block";
            });
        return;
    }
    card.style.display = card.style.display === "none" ? "block" : "none";
}

function openModal(record = null) {
    modalTitle.textContent = record && record.id ? "Edit Sensor" : "Add New Sensor";
    fields.recordId.value = record && record.id ? record.id : "";
    fields.clientId.value = record && record.client_id ? record.client_id : "";
    fields.macAddress.value = record && record.mac_address ? record.mac_address : "";
    fields.location.value = record && record.location ? record.location : "";
    fields.type.value = record && record.type ? record.type : "";
    fields.macAddressName.value = record && record.mac_address_name ? record.mac_address_name : "";
    addModal.style.display = "flex";
}

function closeModal() {
    addModal.style.display = "none";
}

function saveMacData() {
    if (!fields.clientId.value || !fields.macAddress.value || !fields.location.value || !fields.type.value || !fields.macAddressName.value) {
        alert("Please fill all fields");
        return;
    }

    const params = new URLSearchParams({
        id: fields.recordId.value,
        client_id: fields.clientId.value,
        mac_address: fields.macAddress.value,
        location: fields.location.value,
        type: fields.type.value,
        mac_address_name: fields.macAddressName.value
    });

    fetch(`${apiBase}/mac_data_save.php?${params.toString()}`)
        .then(r => r.text())
        .then(text => {
            if (text.trim() === "SUCCESS") {
                closeModal();
                loadMacData();
                return;
            }
            alert(text);
        })
        .catch(() => alert("Save failed"));
}

function deleteSensor(record) {
    if (!record || !record.id) {
        alert("Missing record ID");
        return;
    }

    const label = record.mac_address_name || record.mac_address || `#${record.id}`;
    if (!confirm(`Delete ${label}? This cannot be undone.`)) {
        return;
    }

    fetch(`${apiBase}/mac_data_delete.php`, {
        method: "POST",
        headers: {
            "Content-Type": "application/json"
        },
        body: JSON.stringify({
            id: record.id
        })
    })
    .then(r => r.json())
    .then(res => {
        if (res.status === "success") {
            loadMacData();
            alert(res.message || "Deleted successfully");
            return;
        }
        alert(res.message || "Delete failed");
    })
    .catch(() => alert("Delete failed"));
}

addModal.onclick = e => {
    if (e.target === addModal) closeModal();
};
</script>

</body>
</html>
