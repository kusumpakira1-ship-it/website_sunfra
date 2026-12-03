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
date_default_timezone_set('Asia/Kolkata');

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("Location: ../login/login.php");
    exit;
}

$client_id = $_SESSION['client_id'] ?? 0;
if (!$client_id) {
    header("Location: ../login/login.php");
    exit;
}

$todayDate = date('Y-m-d');
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Sunfra IoT Dashboard</title>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

<style>
	* {
		box-sizing: border-box;
	}
	body {
		margin: 0;
		font-family: 'Poppins', Arial, sans-serif;
		background: linear-gradient(135deg, #0f2027, #203a43, #2c5364);
		min-height: 100vh;
		color: #fff;
		padding-bottom: 40px;
	}

	.top-bar-container {
		max-width: 1200px;
		margin: 20px auto 0 auto;
		padding: 0 20px;
	}

	.top-date-bar {
		padding: 18px 24px;
		border-radius: 18px;
		background: rgba(255, 255, 255, 0.12);
		backdrop-filter: blur(14px);
		-webkit-backdrop-filter: blur(14px);
		box-shadow: 0 20px 40px rgba(0, 0, 0, .35);
		border: 1px solid rgba(255, 255, 255, 0.18);
		display: flex;
		flex-direction: column;
		gap: 14px;
	}

	.top-date-header {
		display: flex;
		justify-content: space-between;
		align-items: center;
		flex-wrap: wrap;
		gap: 12px;
	}

	.top-date-title {
		font-size: 20px;
		font-weight: 600;
		display: flex;
		align-items: center;
		gap: 10px;
		color: #fff;
		letter-spacing: 0.5px;
	}

	.top-date-title i {
		color: #00d2ff;
	}

	.top-date-badge {
		display: inline-flex;
		align-items: center;
		gap: 8px;
		background: rgba(46, 204, 113, 0.2);
		border: 1px solid rgba(46, 204, 113, 0.4);
		color: #2ecc71;
		padding: 6px 14px;
		border-radius: 20px;
		font-size: 13px;
		font-weight: 500;
		transition: all 0.3s ease;
	}

	.top-date-badge.historical {
		background: rgba(0, 210, 255, 0.2);
		border: 1px solid rgba(0, 210, 255, 0.4);
		color: #00d2ff;
	}

	.top-date-controls {
		display: flex;
		align-items: center;
		flex-wrap: wrap;
		gap: 10px;
	}

	.top-date-input-wrap {
		display: flex;
		align-items: center;
		gap: 8px;
		background: rgba(0, 0, 0, 0.3);
		padding: 7px 14px;
		border-radius: 12px;
		border: 1px solid rgba(255, 255, 255, 0.2);
	}

	.top-date-input-wrap label {
		font-size: 13px;
		font-weight: 500;
		color: #cfd8dc;
		display: flex;
		align-items: center;
		gap: 6px;
	}

	.top-date-input-wrap input[type="date"] {
		background: transparent;
		border: none;
		color: #ffffff;
		font-family: inherit;
		font-size: 14px;
		font-weight: 600;
		outline: none;
		cursor: pointer;
		color-scheme: dark;
	}

	.btn {
		border: none;
		outline: none;
		padding: 9px 16px;
		border-radius: 10px;
		font-family: inherit;
		font-size: 13px;
		font-weight: 500;
		cursor: pointer;
		display: inline-flex;
		align-items: center;
		gap: 6px;
		transition: all 0.25s ease;
		text-decoration: none;
	}

	.btn:active {
		transform: scale(0.97);
	}

	.btn-primary {
		background: linear-gradient(135deg, #00c6ff, #0072ff);
		color: #fff;
		box-shadow: 0 4px 15px rgba(0, 114, 255, 0.35);
	}
	.btn-primary:hover {
		background: linear-gradient(135deg, #00d2ff, #1a82ff);
		box-shadow: 0 6px 20px rgba(0, 114, 255, 0.5);
	}

	.btn-secondary {
		background: rgba(255, 255, 255, 0.15);
		color: #fff;
		border: 1px solid rgba(255, 255, 255, 0.2);
	}
	.btn-secondary:hover {
		background: rgba(255, 255, 255, 0.25);
	}

	.btn-accent {
		background: linear-gradient(135deg, #11998e, #38ef7d);
		color: #0f2027;
		font-weight: 600;
		box-shadow: 0 4px 15px rgba(56, 239, 125, 0.3);
	}
	.btn-accent:hover {
		box-shadow: 0 6px 20px rgba(56, 239, 125, 0.45);
	}

	.updating-indicator {
		font-size: 13px;
		color: #00d2ff;
		display: inline-flex;
		align-items: center;
		gap: 6px;
		margin-left: 6px;
	}

	.dashboard {
		padding: 20px;
		display: grid;
		grid-template-columns: 1fr 1fr;  
		gap: 20px;
		max-width: 1200px;
		margin: 0 auto;
	}

	@media (max-width: 768px) {
		.dashboard {
			grid-template-columns: 1fr; 
			padding: 15px;
			gap: 15px;
		}

		.top-date-header {
			flex-direction: column;
			align-items: flex-start;
		}

		.card-header {
			font-size: 16px;
		}

		.card-value {
			font-size: 28px;
		}

		.silo-item, .temp-item, .water-item {
			font-size: 12px;
		}

		#motorCard {
			grid-column: span 1 !important;
		}
	}

	.card{
		padding:20px;
		border-radius:18px;
		background:rgba(255,255,255,0.12);
		backdrop-filter:blur(12px);
		box-shadow:0 20px 40px rgba(0,0,0,.35);
		border:1px solid rgba(255,255,255,0.15);
	}
	.card-header{
		display:flex;
		align-items:center;
		gap:10px;
		font-size:18px;
		margin-bottom:15px;
		font-weight: 500;
	}
	.card-value{
		font-size:40px;
		font-weight: 600;
	}
	.card small{font-size:13px;opacity:.85}

	.silo-item{
		margin-bottom:12px;
	}
	.progress{
		background:rgba(255,255,255,.25);
		border-radius:8px;
		height:10px;
		overflow:hidden;
		margin-top: 6px;
	}
	.progress-fill{
		height:100%;
		width:0;
		transition:.5s;
	}
	.good{color:#2ecc71}
	.warn{color:#f39c12}
	.crit{color:#e74c3c}
	/* WATER USAGE PER-LOCATION THRESHOLDS STYLES */
	.water-item {
		margin-bottom: 12px;
		padding: 10px 12px;
		border-radius: 10px;
		background: rgba(255, 255, 255, 0.08);
		transition: border-left-color 0.3s ease, background 0.3s ease;
	}

	.water-low {
		border-left: 4px solid #f39c12; /* Yellow for below Min */
	}
	.water-mid {
		border-left: 4px solid #2ecc71; /* Green for Normal (Min to Max) */
	}
	.water-high {
		border-left: 4px solid #e74c3c; /* Red for above Max */
	}

	.water-item-header {
		display: flex;
		justify-content: space-between;
		align-items: center;
		flex-wrap: wrap;
		gap: 8px;
		margin-bottom: 8px;
	}

	.water-item-title {
		display: inline-flex;
		align-items: center;
		flex-wrap: wrap;
		gap: 8px;
		font-size: 13px;
	}

	.water-item-liters {
		font-weight: 700;
		color: #ffffff;
		font-size: 13px;
	}

	.water-shed-badge {
		font-size: 10px;
		font-weight: 700;
		padding: 2px 7px;
		border-radius: 8px;
		text-transform: uppercase;
		letter-spacing: 0.3px;
		line-height: 1.2;
	}

	.water-shed-badge.good {
		background: rgba(46, 204, 113, 0.2);
		color: #2ecc71;
		border: 1px solid rgba(46, 204, 113, 0.4);
	}

	.water-shed-badge.warn {
		background: rgba(243, 156, 18, 0.2);
		color: #f39c12;
		border: 1px solid rgba(243, 156, 18, 0.4);
	}

	.water-shed-badge.crit {
		background: rgba(231, 76, 60, 0.2);
		color: #e74c3c;
		border: 1px solid rgba(231, 76, 60, 0.4);
	}

	.water-loc-limits {
		display: inline-flex;
		align-items: center;
		gap: 6px;
		background: rgba(0, 0, 0, 0.28);
		padding: 3px 8px;
		border-radius: 8px;
		border: 1px solid rgba(255, 255, 255, 0.12);
	}

	.limit-label {
		font-size: 10px;
		color: #b0bec5;
		font-weight: 600;
	}

	.loc-limit-input {
		width: 52px;
		background: rgba(255, 255, 255, 0.12);
		color: #ffffff;
		border: 1px solid rgba(255, 255, 255, 0.22);
		border-radius: 6px;
		padding: 2px 4px;
		font-family: inherit;
		font-size: 11px;
		font-weight: 600;
		outline: none;
		text-align: center;
		transition: border-color 0.2s, background 0.2s;
	}

	.loc-limit-input:focus {
		border-color: #00d2ff;
		background: rgba(255, 255, 255, 0.22);
	}

	.water-bar {
		height: 6px;
		border-radius: 6px;
		background: rgba(255, 255, 255, 0.18);
		margin-top: 6px;
		overflow: hidden;
	}

	.water-bar-fill {
		height: 100%;
		width: 0;
		transition: width 0.4s ease, background-color 0.4s ease;
	}

	.temp-item{
		margin-bottom:14px;
		padding:12px;
		border-radius:12px;
		background:rgba(255,255,255,0.08);
	}

	.temp-good{ border-left:4px solid #2ecc71; }
	.temp-warn{ border-left:4px solid #f39c12; }
	.temp-crit{ border-left:4px solid #e74c3c; }

	.temp-bar{
		height:8px;
		border-radius:8px;
		background:rgba(255,255,255,.25);
		overflow:hidden;
		margin-top:6px;
	}

	.temp-bar-fill{
		height:100%;
		width:0;
		transition:0.6s;
	}

	/* MOTOR MONITORING STYLES */
	#motorCard {
		grid-column: span 2;
	}



	.motor-grid {
		display: grid;
		grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
		gap: 14px;
	}

	.motor-item {
		background: rgba(255, 255, 255, 0.08);
		border-radius: 14px;
		padding: 14px 16px;
		border: 1px solid rgba(255, 255, 255, 0.12);
		display: flex;
		flex-direction: column;
		gap: 8px;
		transition: transform 0.2s ease, box-shadow 0.2s ease;
	}

	.motor-item:hover {
		transform: translateY(-2px);
		box-shadow: 0 8px 20px rgba(0, 0, 0, 0.3);
	}

	.motor-item.on {
		border-left: 4px solid #2ecc71;
		background: rgba(46, 204, 113, 0.08);
	}

	.motor-item.off {
		border-left: 4px solid #e74c3c;
		background: rgba(231, 76, 60, 0.08);
	}

	.motor-top-row {
		display: flex;
		justify-content: space-between;
		align-items: center;
	}

	.motor-title {
		font-size: 15px;
		font-weight: 600;
		display: flex;
		align-items: center;
		gap: 8px;
	}

	.motor-badge {
		padding: 3px 10px;
		border-radius: 12px;
		font-size: 11px;
		font-weight: 700;
		letter-spacing: 0.5px;
		text-transform: uppercase;
	}

	.motor-badge.on {
		background: rgba(46, 204, 113, 0.25);
		color: #2ecc71;
		border: 1px solid rgba(46, 204, 113, 0.5);
	}

	.motor-badge.off {
		background: rgba(231, 76, 60, 0.25);
		color: #e74c3c;
		border: 1px solid rgba(231, 76, 60, 0.5);
	}

	.motor-voltage {
		font-size: 24px;
		font-weight: 600;
		color: #fff;
		display: flex;
		align-items: baseline;
		gap: 4px;
	}

	.motor-voltage small {
		font-size: 12px;
		color: #b0bec5;
		font-weight: normal;
	}

	.motor-details {
		display: flex;
		flex-direction: column;
		gap: 4px;
		font-size: 12px;
		color: #cfd8dc;
	}

	.motor-details span {
		display: flex;
		align-items: center;
		gap: 6px;
	}

	.motor-time {
		font-size: 11px;
		color: #90a4ae;
	}

	.no-data-msg {
		color: #e0e0e0;
		font-style: italic;
		padding: 10px 0;
	}
</style>
</head>

<body>

<input type="hidden" id="client_id" value="<?= $client_id ?>">
<input type="hidden" id="today_date" value="<?= $todayDate ?>">

<!-- TOP DATE CUSTOMIZATION BAR -->
<div class="top-bar-container">
	<div class="top-date-bar">
		<div class="top-date-header">
			<div class="top-date-title">
				<i class="fas fa-layer-group"></i> Farm IoT Monitoring
			</div>
			<div class="top-date-badge" id="dateBadge">
				<i class="fas fa-check-circle"></i> <span id="dateBadgeText">Live Data (Today: <?= $todayDate ?>)</span>
			</div>
		</div>
		<div class="top-date-controls">
			<div class="top-date-input-wrap">
				<label for="customDateInput"><i class="fas fa-calendar-alt"></i> Select Date:</label>
				<input type="date" id="customDateInput" value="<?= $todayDate ?>">
			</div>
			<button type="button" class="btn btn-primary" id="btnCheckDate" title="Check data for selected date">
				<i class="fas fa-search"></i> Check Data
			</button>
			<span class="updating-indicator" id="updatingIndicator" style="display: none;">
				<i class="fas fa-spinner fa-spin"></i> Updating...
			</span>
		</div>
	</div>
</div>

<!-- DASHBOARD CARDS -->
<div class="dashboard">

<!-- 1. Temperature Monitoring -->
<div class="card" id="tempCard">
    <div class="card-header">
        <i class="fas fa-temperature-high"></i> Temperature Monitoring
    </div>
    <div id="tempList">Loading...</div>
</div>

<!-- 2. Silo Monitoring -->
<div class="card" id="siloCard">
    <div class="card-header"><i class="fas fa-warehouse"></i> Silo Monitoring</div>
    <div id="siloList">Loading...</div>
</div>

<!-- 3. Water Usage -->
<div class="card" id="waterCard">
    <div class="card-header">
        <i class="fas fa-water"></i> <span id="waterCardTitle">Water Usage (Today)</span>
    </div>
    <div class="card-value">
        <span id="waterValue">--</span> L
    </div>
    <div id="waterDetails">Loading...</div>
</div>

<!-- 4. Tank Level -->
<div class="card" id="tankCard">
    <div class="card-header">
        <i class="fas fa-oil-can"></i> Tank Level
    </div>
    <div id="tankList">Loading...</div>
</div>

<!-- 5. Motor Monitoring (Below Water Usage) -->
<div class="card" id="motorCard">
    <div class="card-header">
        <i class="fas fa-bolt" style="color:#f1c40f;"></i> Motor Monitoring
    </div>
    <div id="motorList">Loading...</div>
</div>

</div>

<script>
const clientId = document.getElementById("client_id").value;
const todayStr = document.getElementById("today_date").value;
const dateInput = document.getElementById("customDateInput");
const dateBadge = document.getElementById("dateBadge");
const dateBadgeText = document.getElementById("dateBadgeText");
const updatingIndicator = document.getElementById("updatingIndicator");

function getSelectedDate() {
    return dateInput.value || todayStr;
}

function updateBadge(dateVal) {
    if (dateVal === todayStr) {
        dateBadge.className = "top-date-badge";
        dateBadgeText.innerHTML = `<i class="fas fa-check-circle" style="color:#2ecc71;"></i> Live Data (Today: ${todayStr})`;
        document.getElementById("waterCardTitle").innerText = "Water Usage (Today)";
    } else {
        dateBadge.className = "top-date-badge historical";
        dateBadgeText.innerHTML = `<i class="fas fa-history" style="color:#00d2ff;"></i> Historical View: <strong>${dateVal}</strong>`;
        document.getElementById("waterCardTitle").innerText = `Water Usage (${dateVal})`;
    }
}

// 1. SILO MONITORING
function loadSiloData(dateOverride) {
    const targetDate = dateOverride || getSelectedDate();
    const url = `indicator_last_value_json.php?client_id=${clientId}&date=${encodeURIComponent(targetDate)}`;

    return fetch(url)
    .then(res => res.json())
    .then(res => {
        const container = document.getElementById("siloList");
        container.innerHTML = "";

        if (!res || res.count === 0 || !res.data || Object.keys(res.data).length === 0) {
            container.innerHTML = `<div class="no-data-msg">No Silo Data recorded on ${targetDate}</div>`;
            return;
        }

        Object.entries(res.data).forEach(([siloName, silo]) => {
            const value = parseFloat(silo.indicator_data.value);
            const time  = silo.indicator_data.timestamp;

            const max = 15000; 
            const percent = Math.min((value / max) * 100, 100);

            let color = "#2ecc71";
            let status = "Good";

            if (percent < 30) {
                color = "#f39c12";
                status = "Low";
            }
            if (percent < 10) {
                color = "#e74c3c";
                status = "Critical";
            }

            container.innerHTML += `
                <div class="silo-item">
                    <strong>${siloName}</strong><br>
                    ${value} Kg <small>(${time})</small><br>
                    <small>Status: <span style="color:${color}">${status}</span></small>
                    <div class="progress">
                        <div class="progress-fill"
                             style="width:${percent}%; background:${color}">
                        </div>
                    </div>
                </div>
            `;
        });
    })
    .catch(err => {
        console.error("Silo API Error:", err);
        document.getElementById("siloList").innerHTML = "<div class='no-data-msg'>API Error loading silo data</div>";
    });
}

// 2. WATER FLOW MONITORING WITH PER-LOCATION THRESHOLDS
let lastWaterFlowData = null;

function getShedThresholds(shedKey, shedName, dbMin, dbMax) {
    const savedMin = localStorage.getItem(`sunfra_water_min_${shedKey}`) ?? localStorage.getItem(`sunfra_water_min_${shedName}`);
    const savedMax = localStorage.getItem(`sunfra_water_max_${shedKey}`) ?? localStorage.getItem(`sunfra_water_max_${shedName}`);
    return {
        min: (savedMin !== null && savedMin !== "") ? parseFloat(savedMin) : (dbMin !== undefined ? parseFloat(dbMin) : 10),
        max: (savedMax !== null && savedMax !== "") ? parseFloat(savedMax) : (dbMax !== undefined ? parseFloat(dbMax) : 30)
    };
}

function getWaterStatus(liters, minLimit, maxLimit) {
    if (liters < minLimit) {
        return {
            cls: "water-low",
            badgeCls: "warn",
            statusText: "Low",
            barColor: "#f39c12" // Yellow for below Min
        };
    } else if (liters <= maxLimit) {
        return {
            cls: "water-mid",
            badgeCls: "good",
            statusText: "Normal",
            barColor: "#2ecc71" // Green for in middle (Normal/Optimal)
        };
    } else {
        return {
            cls: "water-high",
            badgeCls: "crit",
            statusText: "High Alert",
            barColor: "#e74c3c" // Red for above Max
        };
    }
}

function updateShedCardVisuals(cardElem, liters, minLimit, maxLimit) {
    const st = getWaterStatus(liters, minLimit, maxLimit);

    cardElem.classList.remove("water-low", "water-mid", "water-high");
    cardElem.classList.add(st.cls);

    const badgeElem = cardElem.querySelector(".water-shed-badge");
    if (badgeElem) {
        badgeElem.className = `water-shed-badge ${st.badgeCls}`;
        badgeElem.innerText = st.statusText;
    }

    const barFill = cardElem.querySelector(".water-bar-fill");
    if (barFill) {
        const percent = maxLimit > 0 ? Math.min((liters / maxLimit) * 100, 100) : 0;
        barFill.style.width = percent + "%";
        barFill.style.background = st.barColor;
    }
}

function attachWaterLimitListeners() {
    document.querySelectorAll(".loc-limit-input").forEach(input => {
        input.addEventListener("input", (e) => {
            const target = e.target;
            const shedKey = target.getAttribute("data-shed");
            const shedName = target.getAttribute("data-name");
            const type = target.getAttribute("data-type"); // "min" or "max"
            const val = target.value;

            if (shedKey) {
                localStorage.setItem(`sunfra_water_${type}_${shedKey}`, val);
            }
            if (shedName) {
                localStorage.setItem(`sunfra_water_${type}_${shedName}`, val);
            }

            const itemElem = target.closest(".water-item");
            if (!itemElem) return;

            const liters = parseFloat(itemElem.getAttribute("data-liters")) || 0;
            const minInput = itemElem.querySelector(".water-loc-min");
            const maxInput = itemElem.querySelector(".water-loc-max");
            const minVal = parseFloat(minInput.value) || 0;
            const maxVal = parseFloat(maxInput.value) || 1;

            updateShedCardVisuals(itemElem, liters, minVal, maxVal);

            // Sync to database table water_flow_meter_expo
            clearTimeout(window._waterLimitSaveTimer);
            window._waterLimitSaveTimer = setTimeout(() => {
                fetch(`water_flow_last_value_json.php?client_id=${clientId}&action=save_limits&mac=${encodeURIComponent(shedKey)}&min=${minVal}&max=${maxVal}`).catch(() => {});
            }, 600);
        });
    });
}

function renderWaterUsage(res) {
    lastWaterFlowData = res;
    const waterValue   = document.getElementById("waterValue");
    const waterDetails = document.getElementById("waterDetails");
    const targetDate   = (res && res.date) ? res.date : getSelectedDate();

    if (!res || !res.grand_total_liters || res.grand_total_liters <= 0) {
        waterValue.innerText = "0.00";
        waterValue.style.color = "#cfd8dc";
        waterDetails.innerHTML = `<div class="no-data-msg">No water usage recorded on ${targetDate}</div>`;
        return;
    }

    const total = Number(res.grand_total_liters);
    waterValue.innerText = total.toFixed(2);
    waterValue.style.color = "#ffffff";

    waterDetails.innerHTML = "";

    Object.entries(res.data).forEach(([shedName, shed]) => {
        const liters = Number(shed.water_used_liters);
        const shedKey = shed.mac_address || shedName;
        const thresholds = getShedThresholds(shedKey, shedName, shed.min_liters, shed.max_liters);
        const shedMin = thresholds.min;
        const shedMax = thresholds.max;

        const st = getWaterStatus(liters, shedMin, shedMax);
        const percent = shedMax > 0 ? Math.min((liters / shedMax) * 100, 100) : 0;

        waterDetails.innerHTML += `
            <div class="water-item ${st.cls}" data-shed="${shedKey}" data-liters="${liters}">
                <div class="water-item-header">
                    <div class="water-item-title">
                        <strong>${shedName}</strong>: <span class="water-item-liters">${liters.toFixed(2)} L</span>
                        <span class="water-shed-badge ${st.badgeCls}">${st.statusText}</span>
                    </div>
                    <div class="water-loc-limits">
                        <span class="limit-label">Min:</span>
                        <input type="number" class="loc-limit-input water-loc-min"
                               data-shed="${shedKey}" data-name="${shedName}" data-type="min"
                               min="0" step="1" value="${shedMin}" title="Min limit for ${shedName}">
                        <span class="limit-label">Max:</span>
                        <input type="number" class="loc-limit-input water-loc-max"
                               data-shed="${shedKey}" data-name="${shedName}" data-type="max"
                               min="1" step="1" value="${shedMax}" title="Max limit for ${shedName}">
                    </div>
                </div>
                <div class="water-bar">
                    <div class="water-bar-fill" style="width:${percent}%; background:${st.barColor}"></div>
                </div>
            </div>
        `;
    });

    attachWaterLimitListeners();
}

function loadWaterFlowData(dateOverride) {
    const targetDate = dateOverride || getSelectedDate();
    const url = `water_flow_last_value_json.php?client_id=${clientId}&date=${encodeURIComponent(targetDate)}`;

    return fetch(url)
        .then(res => res.json())
        .then(res => {
            renderWaterUsage(res);
        })
        .catch(err => {
            console.error("Water API Error:", err);
            document.getElementById("waterDetails").innerHTML = "<div class='no-data-msg'>API Error loading water flow data</div>";
        });
}

// 3. TEMPERATURE MONITORING
function loadTemperatureData(dateOverride){
    const targetDate = dateOverride || getSelectedDate();
    const url = `temperature_last_value_json.php?client_id=${clientId}&date=${encodeURIComponent(targetDate)}`;

    return fetch(url)
        .then(res => res.json())
        .then(res => {
            const container = document.getElementById("tempList");
            container.innerHTML = "";

            if (!res || res.count === 0 || !res.data || Object.keys(res.data).length === 0) {
                container.innerHTML = `<div class="no-data-msg">No Temperature Data recorded on ${targetDate}</div>`;
                return;
            }

            Object.entries(res.data).forEach(([shedName, data]) => {
                const temp = parseFloat(data.temperature);
                const hum  = parseFloat(data.humidity);
                const time = data.timestamp;

                let cls = "temp-good";
                let color = "#2ecc71";

                if (temp > 27 && temp <= 30) {
                    cls = "temp-warn";
                    color = "#f39c12";
                }
                if (temp > 30) {
                    cls = "temp-crit";
                    color = "#e74c3c";
                }

                const percent = Math.min((temp / 40) * 100, 100);

                container.innerHTML += `
                    <div class="temp-item ${cls}">
                        <strong>${shedName}</strong><br>
                        <span style="font-size:22px;color:${color}">
                            ${temp.toFixed(1)} °C
                        </span>
                        &nbsp; | Humidity: ${hum.toFixed(1)}%
                        <br>
                        <small>${time}</small>

                        <div class="temp-bar">
                            <div class="temp-bar-fill"
                                 style="width:${percent}%; background:${color}">
                            </div>
                        </div>
                    </div>
                `;
            });
        })
        .catch(err => {
            console.error("Temperature API Error:", err);
            document.getElementById("tempList").innerHTML = "<div class='no-data-msg'>API Error loading temperature data</div>";
        });
}

// 4. TANK LEVEL MONITORING
function loadTankLevelData(dateOverride) {
    const targetDate = dateOverride || getSelectedDate();
    const url = `water_level_last_value.php?client_id=${clientId}&date=${encodeURIComponent(targetDate)}`;

    return fetch(url)
        .then(res => res.json())
        .then(res => {
            const container = document.getElementById("tankList");
            container.innerHTML = "";

            if (!res || res.status !== "success" || !res.data || res.data.length === 0) {
                container.innerHTML = `<div class="no-data-msg">No Tank Level data recorded on ${targetDate}</div>`;
                return;
            }

            const validTanks = res.data.filter(tank => tank.last_data !== null && tank.last_data !== undefined);
            if (validTanks.length === 0) {
                container.innerHTML = `<div class="no-data-msg">No Tank Level data recorded on ${targetDate}</div>`;
                return;
            }

            validTanks.forEach(tank => {
                const name = tank.mac_address_name;
                const level = parseFloat(tank.last_data.status);
                const time  = tank.last_data.datetime;

                let color = "#2ecc71"; // green
                let statusText = "Normal";

                if (level < 40) {
                    color = "#f39c12"; // orange
                    statusText = "Low";
                }
                if (level < 20) {
                    color = "#e74c3c"; // red
                    statusText = "Critical";
                }

                container.innerHTML += `
                    <div class="silo-item">
                        <strong>${name}</strong><br>
                        <span style="font-size:22px;color:${color}">
                            ${level} %
                        </span>
                        <br>
                        <small style="color:${color}">
                            ${statusText} (${time})
                        </small>

                        <div class="progress">
                            <div class="progress-fill"
                                 style="width:${level}%; background:${color}">
                            </div>
                        </div>
                    </div>
                `;
            });
        })
        .catch(err => {
            console.error("Tank API Error:", err);
            document.getElementById("tankList").innerHTML =
                "<div class='no-data-msg'>API Error loading tank level data</div>";
        });
}

// 5. MOTOR MONITORING
function loadMotorData(dateOverride) {
    const targetDate = dateOverride || getSelectedDate();
    const url = `motor_status_last_value.php?client_id=${clientId}&date=${encodeURIComponent(targetDate)}`;

    return fetch(url)
        .then(res => res.json())
        .then(res => {
            const container = document.getElementById("motorList");
            container.innerHTML = "";

            if (!res || res.status !== "success" || !res.data || res.data.length === 0) {
                container.innerHTML = `<div class="no-data-msg">No Motor Monitoring data recorded on ${targetDate}</div>`;
                return;
            }

            let html = '<div class="motor-grid">';
            res.data.forEach(motor => {
                const isOn = motor.status === 'ON';
                const statusCls = isOn ? 'on' : 'off';
                const badgeText = isOn ? 'RUNNING' : 'STOPPED';
                const voltText = (motor.voltage !== null && motor.voltage !== undefined) ? `${motor.voltage} V` : '-- V';
                const timeText = motor.datetime || motor.time || '';
                const locText = motor.location || 'Farm Station';

                html += `
                    <div class="motor-item ${statusCls}">
                        <div class="motor-top-row">
                            <div class="motor-title">
                                <i class="fas fa-cogs" style="color:${isOn ? '#2ecc71' : '#b0bec5'};"></i>
                                ${motor.name}
                            </div>
                            <span class="motor-badge ${statusCls}">${badgeText}</span>
                        </div>
                        <div class="motor-voltage">
                            ${voltText} <small>Voltage</small>
                        </div>
                        <div class="motor-details">
                            <span><i class="fas fa-map-marker-alt"></i> ${locText}</span>
                            <span class="motor-time"><i class="fas fa-clock"></i> ${timeText}</span>
                        </div>
                    </div>
                `;
            });
            html += '</div>';

            container.innerHTML = html;
        })
        .catch(err => {
            console.error("Motor API Error:", err);
            document.getElementById("motorList").innerHTML = "<div class='no-data-msg'>API Error loading motor monitoring data</div>";
        });
}

// Master refresh function
function refreshAllData(dateVal) {
    const d = dateVal || getSelectedDate();
    updateBadge(d);
    updatingIndicator.style.display = "inline-flex";

    Promise.all([
        loadSiloData(d),
        loadWaterFlowData(d),
        loadTemperatureData(d),
        loadTankLevelData(d),
        loadMotorData(d)
    ]).finally(() => {
        setTimeout(() => {
            updatingIndicator.style.display = "none";
        }, 300);
    });
}

// Event Listeners
document.getElementById("btnCheckDate").addEventListener("click", () => {
    refreshAllData(dateInput.value);
});

dateInput.addEventListener("change", () => {
    refreshAllData(dateInput.value);
});

dateInput.addEventListener("keydown", (e) => {
    if (e.key === "Enter") {
        refreshAllData(dateInput.value);
    }
});

// Initial load
refreshAllData(todayStr);

// Auto-refresh every 10 seconds only when viewing Today
setInterval(() => {
    if (getSelectedDate() === todayStr) {
        refreshAllData(todayStr);
    }
}, 10000);

</script>

</body>
</html>