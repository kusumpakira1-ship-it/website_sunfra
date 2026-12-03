# Sunfra Water & MAC Monitoring System

Real-Time MAC Device Telemetry & Automatic WhatsApp Alert System built with PHP and Vanilla Web Technologies.

---

## 🌐 Localhost Links

| Service | Localhost URL | Description |
| :--- | :--- | :--- |
| **Web Dashboard** | [http://localhost:8000/](http://localhost:8000/) | Live monitoring dashboard connected to MySQL database |
| **Telemetry Update API** | [http://localhost:8000/api/telemetry.php](http://localhost:8000/api/telemetry.php) | Ingests sensor data from IoT devices & stores into `mac_devices` and `device_readings` |
| **Devices CRUD API** | [http://localhost:8000/api/devices.php](http://localhost:8000/api/devices.php) | Add, list, edit, and delete monitored MAC devices in database |
| **Stats API** | [http://localhost:8000/api/stats.php](http://localhost:8000/api/stats.php) | Real-time counts for monitored devices, power status, and alerts |
| **5-Min Logger Script** | `php cron_telemetry_5min.php` | Records 5-minute telemetry logs into `device_readings` and checks alerts |

---

## 🗄️ MySQL Database Configuration

* **Host / Server:** `145.223.17.70:3306`
* **Database Name:** `u632391467_kusumpakira`
* **Username:** `u632391467_kusumpakira`
* **Primary Tables Used:**
  * `mac_devices`: Holds current device status, location name, and latest water level.
  * `device_readings`: Stores 5-minute historical telemetry data (`mac_address`, `location`, `water_level`, `status`, `timestamp`).
  * `sunfra_water_alerts`: Stores automatic WhatsApp alerts for critical low water level ($\le 25\%$) and power failure.

---

## 🚀 How to Run the Website

### Option 1: 1-Click Launch (Windows)
Double-click `start_server.bat` in this folder. It will launch the PHP built-in server on `http://localhost:8000/`.

### Option 2: Terminal / Command Prompt
Open PowerShell or Command Prompt in this folder and run:
```bash
php -S localhost:8000
```
Then open your browser and navigate to: **`http://localhost:8000/`**

---

## 📱 Features & Components

### 1. "+ Add Device" Modal
Click the **+ Add Device** button in the header. A clean popup modal appears with:
- **Title**: `Add Monitored MAC Device`
- **Close button**: `×`
- **MAC Address**: input field with placeholder `e.g. C4-4F-33-24-7C-59` and automatic uppercase/dash formatting.
- **Device / Location Name**: input field for physical reservoir/sensor location (e.g. *Main Overhead Tank - Building A*).

### 2. Customization & Monitoring Filters
- **Filter Date & Time (From)**: custom start date & time.
- **Filter Date & Time (To)**: custom end date & time.
- **MAC Address Filter**: dropdown to filter by specific MAC address or view all.
- **Apply Filter & Reset** buttons.

### 3. Metric Stats Cards
1. **TOTAL MONITORED DEVICES** (Blue Accent) - Total registered MAC devices.
2. **DEVICES POWER ON** (Green Accent) - Devices currently active with power ON.
3. **DEVICES OFF ALERTS** (Red Accent) - Devices in power failure or offline state.
4. **WATER LEVEL ≤ 25% ALERTS** (Amber Accent) - Critical low water reservoir alerts.

### 4. Telemetry Records Table
- Displays Last Telemetry Time, Monitored MAC Address, Device & Location, Water Level % (with dynamic progress bar: Green > 50%, Amber 26-50%, Red <= 25%), Power Status badge (`POWER ON` / `POWER OFF`), and Action buttons.
- Includes **Simulate Telemetry Update API** to test real-time data ingestion and see instant responses.

---

## 📡 IoT Telemetry API Usage

### 1. Simple GET URL (Recommended for ESP32 / Arduino / GSM HTTP GET)
You can test this directly in any browser:
```http
http://localhost:8000/api/telemetry.php?mac=C4-4F-33-24-7C-59&water_level=80&power_status=ON
```

### 2. JSON POST Request
```bash
curl -X POST "http://localhost:8000/api/telemetry.php" \
  -H "Content-Type: application/json" \
  -d '{
    "mac": "C4-4F-33-24-7C-59",
    "water_level": 18,
    "power_status": "OFF"
  }'
```

### 3. Automatic WhatsApp Alert Triggering
When telemetry is received:
- If **`water_level <= 25`**, the system flags a **Critical Low Water Alert** and logs a WhatsApp message.
- If **`power_status == "OFF"`**, the system triggers a **Power Failure Alert**.
- The frontend UI displays an animated WhatsApp Alert Toast dispatch notification in real-time.
