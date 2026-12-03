<?php
date_default_timezone_set('Asia/Kolkata');

$mysqli = new mysqli('localhost', 'sunfra_farms', 'sunfra_farms', 'sunfra_farms');
if ($mysqli->connect_error) {
    die('DB_CONNECTION_FAILED');
}

$message = '';
$message_type = '';
$prefill_mac = '';
$prefill_flat = '';
$show_table = isset($_POST['show']) || (isset($_GET['show']) && $_GET['show'] === '1');
$records = [];
$report_rows = [];
$report_detail_rows = [];
$report_total_pulse = 0;
$report_total_liters = 0.0;
$report_error = '';
$open_modal = false;
$from_date = trim($_POST['from_date'] ?? $_GET['from_date'] ?? date('Y-m-01'));
$to_date = trim($_POST['to_date'] ?? $_GET['to_date'] ?? date('Y-m-t'));
$report_requested = true;
$ts = chr(96) . 'timestamp' . chr(96);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'save';

    if ($action === 'report') {
        $show_table = true;
    } elseif ($action === 'delete') {
        $delete_id = (int)($_POST['delete_id'] ?? 0);
        if ($delete_id > 0 && ($stmt = $mysqli->prepare('DELETE FROM water_flow_mac_address_for_spice_garden WHERE id = ?'))) {
            $stmt->bind_param('i', $delete_id);
            if ($stmt->execute()) {
                header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?') . '?show=1&deleted=1');
                exit;
            }
            $message = 'Unable to delete the device right now.';
            $message_type = 'error';
            $stmt->close();
        } else {
            $message = 'Invalid delete request.';
            $message_type = 'error';
        }
        $show_table = true;
    } else {
        $mac_address = trim($_POST['mac_address'] ?? '');
        $flat_number = trim($_POST['flat_number'] ?? '');
        $prefill_mac = $mac_address;
        $prefill_flat = $flat_number;
        $open_modal = true;

        if ($mac_address === '' || $flat_number === '') {
            $message = 'Please fill in both MAC Address and Flat Number.';
            $message_type = 'error';
        } elseif (!preg_match('/^([0-9A-Fa-f]{2}([-:])){5}[0-9A-Fa-f]{2}$|^[0-9A-Fa-f]{12}$/', $mac_address)) {
            $message = 'Please enter a valid MAC Address.';
            $message_type = 'error';
        } elseif (($stmt = $mysqli->prepare('INSERT INTO water_flow_mac_address_for_spice_garden (mac_address, flat_number) VALUES (?, ?)'))) {
            $stmt->bind_param('ss', $mac_address, $flat_number);
            if ($stmt->execute()) {
                header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?') . '?show=1&saved=1');
                exit;
            }
            $message = 'Unable to save the device right now.';
            $message_type = 'error';
            $stmt->close();
        } else {
            $message = 'Unable to prepare the save query.';
            $message_type = 'error';
        }
        $show_table = true;
    }
}

if (isset($_GET['saved']) && $_GET['saved'] === '1') {
    $message = 'Device saved successfully.';
    $message_type = 'success';
}
if (isset($_GET['deleted']) && $_GET['deleted'] === '1') {
    $message = 'Device deleted successfully.';
    $message_type = 'success';
}

$res = $mysqli->query('SELECT id, mac_address, flat_number FROM water_flow_mac_address_for_spice_garden ORDER BY id DESC');
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $records[] = $row;
    }
    $res->free();
}

if ($report_requested) {
    if ($from_date === '' || $to_date === '') {
        $report_error = 'Please choose From date and To date.';
    } elseif ($from_date > $to_date) {
        $report_error = 'From date cannot be later than To date.';
    } else {
        $summary = $mysqli->prepare(
            'SELECT d.id, d.mac_address, d.flat_number,
                    COALESCE(SUM(COALESCE(m.pulsecount,0)),0) AS total_pulsecount,
                    ROUND(COALESCE(SUM(COALESCE(m.pulsecount,0)),0)/65,2) AS total_liters
             FROM water_flow_mac_address_for_spice_garden d
             LEFT JOIN water_flow_meter_expo m
               ON m.mac_address = d.mac_address
              AND DATE(m.' . $ts . ') BETWEEN ? AND ?
             GROUP BY d.id, d.mac_address, d.flat_number
             ORDER BY d.id DESC'
        );

        $detail = $mysqli->prepare(
            'SELECT m.mac_address, DATE(m.' . $ts . ') AS reading_date,
                    COALESCE(SUM(COALESCE(m.pulsecount,0)),0) AS total_pulsecount,
                    ROUND(COALESCE(SUM(COALESCE(m.pulsecount,0)),0)/65,2) AS total_liters
             FROM water_flow_meter_expo m
             INNER JOIN water_flow_mac_address_for_spice_garden d ON d.mac_address = m.mac_address
             WHERE DATE(m.' . $ts . ') BETWEEN ? AND ?
             GROUP BY m.mac_address, DATE(m.' . $ts . ')
             ORDER BY m.mac_address ASC, reading_date ASC'
        );

        if ($summary && $detail) {
            $summary->bind_param('ss', $from_date, $to_date);
            $detail->bind_param('ss', $from_date, $to_date);

            if ($summary->execute()) {
                $sr = $summary->get_result();
                if ($sr) {
                    while ($r = $sr->fetch_assoc()) {
                        $report_rows[] = $r;
                        $report_total_pulse += (int)$r['total_pulsecount'];
                        $report_total_liters += (float)$r['total_liters'];
                    }
                    $sr->free();
                }
            } else {
                $report_error = 'Unable to load the pulse report.';
            }
            $summary->close();

            if ($report_error === '' && $detail->execute()) {
                $dr = $detail->get_result();
                if ($dr) {
                    while ($r = $dr->fetch_assoc()) {
                        $report_detail_rows[] = $r;
                    }
                    $dr->free();
                }
            } elseif ($report_error === '') {
                $report_error = 'Unable to load the pulse report.';
            }
            $detail->close();
        } else {
            $report_error = 'Unable to prepare the pulse report query.';
        }
    }
}

function h($v) {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Water Flow Device Registration</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<style>
*{box-sizing:border-box}
body{margin:0;min-height:100vh;font-family:Poppins,sans-serif;color:#0f172a;background:linear-gradient(180deg,#f8fbff 0%,#edf4ff 52%,#f8fafc 100%)}
.page{width:100%;padding:22px 28px 28px}
.hero{position:relative;overflow:hidden;border-radius:28px;padding:28px 220px 28px 28px;background:linear-gradient(135deg,#0f172a 0%,#1d4ed8 50%,#22c55e 100%);color:#fff;box-shadow:0 20px 55px rgba(15,23,42,.18)}
.hero-actions{position:absolute;top:28px;right:28px;display:flex;gap:10px;flex-wrap:wrap}
.eyebrow{display:inline-flex;align-items:center;gap:8px;padding:8px 12px;border-radius:999px;background:rgba(255,255,255,.12);border:1px solid rgba(255,255,255,.16);font-size:13px;margin-bottom:14px}
h1{margin:0 0 10px;font-size:clamp(30px,4vw,46px);line-height:1.06;letter-spacing:-.04em}
.hero p{margin:0;max-width:980px;color:rgba(255,255,255,.84);line-height:1.65;font-size:15px}
.button{display:inline-flex;align-items:center;justify-content:center;gap:8px;border:0;border-radius:16px;padding:13px 18px;font:inherit;font-weight:700;font-size:14px;cursor:pointer;text-decoration:none;transition:transform .16s ease}
.button:hover{transform:translateY(-1px)}
.button.primary{color:#fff;background:linear-gradient(135deg,#22c55e 0%,#16a34a 100%)}
.button.secondary{color:#0f172a;background:rgba(255,255,255,.92);border:1px solid #dbe3f1}
.section{background:rgba(255,255,255,.92);border:1px solid rgba(148,163,184,.18);border-radius:24px;box-shadow:0 16px 45px rgba(15,23,42,.08);backdrop-filter:blur(10px);margin-top:18px;padding:24px}
.form-row,.filter-row{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
.filter-row{grid-template-columns:1fr 1fr auto;align-items:end}
.field{display:flex;flex-direction:column;gap:8px}
.field label{font-size:13px;font-weight:600;color:#334155}
.input,.select{width:100%;border:1px solid #dbe3f1;background:#fff;border-radius:16px;padding:14px 16px;font:inherit;color:#0f172a;outline:none}
.input:focus,.select:focus{border-color:#3b82f6;box-shadow:0 0 0 4px rgba(59,130,246,.12)}
.stats-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px;margin:16px 0 18px}
.stat{padding:16px;border-radius:18px;background:linear-gradient(180deg,#fff 0%,#f8fbff 100%);border:1px solid #e2e8f0}
.stat .label{text-transform:uppercase;letter-spacing:.08em;font-size:12px;color:#64748b;margin-bottom:8px}
.stat .value{font-size:28px;font-weight:800;color:#0f172a;line-height:1}
.actions{display:flex;justify-content:flex-end;gap:10px;margin-top:18px;flex-wrap:wrap}
.alert{padding:14px 16px;border-radius:16px;margin-bottom:16px;font-weight:600}
.alert.success{color:#166534;background:#dcfce7;border:1px solid #bbf7d0}
.alert.error{color:#991b1b;background:#fef2f2;border:1px solid #fecaca}
.table-wrap{overflow:auto;border-radius:18px;border:1px solid #e2e8f0}
.data-table{width:100%;border-collapse:collapse;min-width:720px;background:#fff}
.data-table th,.data-table td{padding:14px 16px;text-align:left;border-bottom:1px solid #e2e8f0;vertical-align:middle}
.data-table th{background:#eff6ff;color:#0f172a;font-size:13px;text-transform:uppercase;letter-spacing:.04em}
.data-table tr:hover td{background:#f8fbff}
.delete-btn{border:0;border-radius:12px;padding:10px 14px;background:linear-gradient(135deg,#ef4444 0%,#dc2626 100%);color:#fff;font-weight:700;cursor:pointer}
.empty-state{padding:18px;color:#64748b;text-align:center;background:#fff;border:1px dashed #cbd5e1;border-radius:16px}
.modal{position:fixed;inset:0;background:rgba(15,23,42,.45);backdrop-filter:blur(10px);display:none;align-items:center;justify-content:center;padding:20px;z-index:1000}
.modal.show{display:flex}
.modal-box{width:100%;max-width:760px;max-height:92vh;overflow:auto;background:rgba(255,255,255,.98);border-radius:26px;border:1px solid rgba(148,163,184,.2);box-shadow:0 30px 80px rgba(15,23,42,.22)}
.modal-head{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;padding:22px 22px 0}
.modal-close{border:0;background:#eff6ff;color:#1d4ed8;width:42px;height:42px;border-radius:14px;cursor:pointer}
.modal-body{padding:22px}
@media (max-width:900px){.hero{padding-right:28px}.hero-actions{position:static;margin-top:18px;justify-content:flex-start}.filter-row{grid-template-columns:1fr 1fr}.stats-grid{grid-template-columns:1fr}}
@media (max-width:640px){.page{padding:16px}.hero,.section,.modal-body{padding:20px}.form-row,.filter-row{grid-template-columns:1fr}}
</style>
</head>
<body>
<div class="page">
  <section class="hero">
    <div class="hero-actions">
      <button class="button primary" type="button" onclick="openModal()"><i class="fa-solid fa-circle-plus"></i> Add Data</button>
      <button class="button secondary" type="button" id="toggleMacBtn" onclick="toggleMacAddress()"><i class="fa-solid fa-table-list"></i> Show MAC Address</button>
    </div>
    <div class="hero-content">
      <div class="eyebrow"><i class="fa-solid fa-satellite-dish"></i> Water Flow Device Entry</div>
      <h1>Device Registration Panel</h1>
      <p>Add a MAC address and flat number for the Spice Garden water-flow device table. Use Add Data to insert records, Show MAC Address to view or hide them, and the report below to calculate pulse count and liters for the selected date range.</p>
    </div>
  </section>

  <div class="section" id="macListShell" style="<?php echo $show_table ? '' : 'display:none;'; ?>">
    <?php if ($message !== ''): ?><div class="alert <?php echo h($message_type); ?>"><?php echo h($message); ?></div><?php endif; ?>
    <h2 style="margin:0 0 14px;">Stored MAC Address Data</h2>
    <?php if (!empty($records)): ?>
    <div class="table-wrap">
      <table class="data-table">
        <thead><tr><th>ID</th><th>MAC Address</th><th>Flat Number</th><th>Action</th></tr></thead>
        <tbody>
        <?php foreach ($records as $row): ?>
          <tr>
            <td><?php echo h($row['id']); ?></td>
            <td><?php echo h($row['mac_address']); ?></td>
            <td><?php echo h($row['flat_number']); ?></td>
            <td>
              <form method="POST" action="" onsubmit="return confirm('Delete this device record?');" style="margin:0;">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="delete_id" value="<?php echo h($row['id']); ?>">
                <button type="submit" class="delete-btn"><i class="fa-solid fa-trash"></i> Delete</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php else: ?><div class="empty-state">No device data found yet.</div><?php endif; ?>
  </div>

  <div class="section">
    <h2 style="margin:0 0 8px;">Pulse Count Report</h2>
    <form method="POST" action="">
      <input type="hidden" name="action" value="report">
      <input type="hidden" name="show" value="1">
      <div class="filter-row">
        <div class="field"><label for="from_date">From</label><input class="input" type="date" id="from_date" name="from_date" value="<?php echo h($from_date); ?>" required></div>
        <div class="field"><label for="to_date">To</label><input class="input" type="date" id="to_date" name="to_date" value="<?php echo h($to_date); ?>" required></div>
        <div class="field"><label style="opacity:0;">Search</label><button class="button primary" type="submit" style="width:100%;"><i class="fa-solid fa-magnifying-glass"></i> Get Total Report</button></div>
      </div>
    </form>

    <?php if ($report_requested || $report_error !== ''): ?>
      <?php if ($report_error !== ''): ?><div class="alert error" style="margin-top:16px;"><?php echo h($report_error); ?></div><?php else: ?>
      <div class="stats-grid">
        <div class="stat"><div class="label">Total Devices</div><div class="value"><?php echo number_format(count($report_rows)); ?></div></div>
        <div class="stat"><div class="label">Total Pulse Count</div><div class="value"><?php echo number_format($report_total_pulse); ?></div></div>
        <div class="stat"><div class="label">Total Liters</div><div class="value"><?php echo number_format($report_total_liters,2); ?></div></div>
      </div>
      <?php if (!empty($report_rows)): ?>
      <div class="table-wrap">
        <table class="data-table" style="min-width:840px;">
          <thead><tr><th>MAC Address</th><th>Flat Number</th><th>Pulse Count</th><th>Liters</th><th></th></tr></thead>
          <tbody>
          <?php foreach ($report_rows as $row): ?>
            <?php $detail_key='device-'.$row['id']; $device_details=array_values(array_filter($report_detail_rows, function($detail_row) use ($row){ return (string)$detail_row['mac_address'] === (string)$row['mac_address']; })); ?>
            <tr>
              <td><?php echo h($row['mac_address']); ?></td>
              <td><?php echo h($row['flat_number']); ?></td>
              <td><?php echo h($row['total_pulsecount']); ?></td>
              <td><?php echo number_format((float)$row['total_liters'],2); ?></td>
              <td style="text-align:right;"><button type="button" class="button secondary" style="padding:10px 14px;" onclick="toggleDeviceDetails('<?php echo h($detail_key); ?>', this)"><i class="fa-solid fa-plus"></i></button></td>
            </tr>
            <tr id="<?php echo h($detail_key); ?>" style="display:none;">
              <td colspan="5" style="padding:0;background:#f8fbff;"><div style="padding:14px 16px;">
                <div style="font-weight:700;margin-bottom:10px;color:#0f172a;">Date-wise details for <?php echo h($row['mac_address']); ?></div>
                <?php if (!empty($device_details)): ?>
                <div class="table-wrap" style="border-radius:14px;">
                  <table class="data-table" style="min-width:520px;">
                    <thead><tr><th>Date</th><th>Pulse Count</th><th>Liters</th></tr></thead>
                    <tbody>
                      <?php foreach ($device_details as $detail_row): ?>
                      <tr><td><?php echo h($detail_row['reading_date']); ?></td><td><?php echo h($detail_row['total_pulsecount']); ?></td><td><?php echo number_format((float)$detail_row['total_liters'],2); ?></td></tr>
                      <?php endforeach; ?>
                    </tbody>
                  </table>
                </div>
                <?php else: ?><div class="empty-state">No date-wise data found for this device.</div><?php endif; ?>
              </div></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php else: ?><div class="empty-state">No pulse data found for the selected date range.</div><?php endif; ?>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</div>

<div class="modal" id="deviceModal" aria-hidden="true">
  <div class="modal-box">
    <div class="modal-head">
      <div>
        <div class="eyebrow" style="color:#0f172a;background:#eff6ff;border-color:#dbeafe;"><i class="fa-solid fa-circle-plus"></i> Add Device Data</div>
        <h2 style="margin:0 0 6px;">Device Form</h2>
        <p style="margin:0;color:#64748b;">Store new device details into <code>water_flow_mac_address_for_spice_garden</code>.</p>
      </div>
      <button class="modal-close" type="button" onclick="closeModal()" aria-label="Close form"><i class="fa-solid fa-xmark"></i></button>
    </div>
    <div class="modal-body">
      <?php if (!$show_table && $message !== ''): ?><div class="alert <?php echo h($message_type); ?>"><?php echo h($message); ?></div><?php endif; ?>
      <form id="deviceForm" method="POST" action="">
        <input type="hidden" name="action" value="save">
        <div class="form-row">
          <div class="field"><label for="mac_address">MAC Address</label><input class="input" type="text" id="mac_address" name="mac_address" placeholder="AA-BB-CC-DD-EE-FF" value="<?php echo h($prefill_mac); ?>" autocomplete="off" required></div>
          <div class="field"><label for="flat_number">Flat Number</label><input class="input" type="text" id="flat_number" name="flat_number" placeholder="A-101" value="<?php echo h($prefill_flat); ?>" required></div>
        </div>
        <div class="actions"><button type="button" class="button secondary" onclick="closeModal()">Cancel</button><button type="submit" class="button primary"><i class="fa-solid fa-floppy-disk"></i> Save Device</button></div>
      </form>
    </div>
  </div>
</div>

<script>
const deviceModal = document.getElementById('deviceModal');
function openModal(){ deviceModal.classList.add('show'); deviceModal.setAttribute('aria-hidden','false'); setTimeout(()=>document.getElementById('mac_address')?.focus(),50); }
function closeModal(){ deviceModal.classList.remove('show'); deviceModal.setAttribute('aria-hidden','true'); }
function toggleMacAddress(){ const listShell=document.getElementById('macListShell'); const btn=document.getElementById('toggleMacBtn'); const hidden=listShell.style.display==='none'||getComputedStyle(listShell).display==='none'; listShell.style.display=hidden?'block':'none'; btn.innerHTML=hidden?'<i class="fa-solid fa-table-list"></i> Hide MAC Address':'<i class="fa-solid fa-table-list"></i> Show MAC Address'; if(hidden) listShell.scrollIntoView({behavior:'smooth',block:'start'}); }
function toggleDeviceDetails(rowId, button){ const row=document.getElementById(rowId); if(!row) return; const hidden=row.style.display==='none'||getComputedStyle(row).display==='none'; row.style.display=hidden?'table-row':'none'; if(button) button.innerHTML=hidden?'<i class="fa-solid fa-minus"></i>':'<i class="fa-solid fa-plus"></i>'; }
deviceModal.addEventListener('click', function(event){ if(event.target===deviceModal) closeModal(); });
<?php if ($open_modal): ?>openModal();<?php endif; ?>
</script>
</body>
</html>
<?php $mysqli->close(); ?>
