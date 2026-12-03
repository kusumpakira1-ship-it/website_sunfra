<?php
date_default_timezone_set("Asia/Kolkata");
$mysqli = new mysqli("localhost", "sunfra_farms", "sunfra_farms", "sunfra_farms");
if ($mysqli->connect_error) {
    die("Database connection failed: " . htmlspecialchars($mysqli->connect_error));
}
$mysqli->set_charset("utf8mb4");

session_start();
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = '';
$messageType = 'success';
$editRow = [
    'id' => '',
    'client_id' => '',
    'mac_address' => '',
    'created_at' => '',
    'last_seen_at' => '',
];

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function normalize_mac($mac) {
    $mac = strtoupper(trim($mac));
    return preg_replace('/[^0-9A-F]/', '', $mac);
}

function format_mac($mac) {
    $mac = normalize_mac($mac);
    if (strlen($mac) !== 12) {
        return $mac;
    }
    return implode(':', str_split($mac, 2));
}

function valid_mac($mac) {
    return (bool)preg_match('/^([0-9A-F]{2}:){5}[0-9A-F]{2}$/', $mac);
}

function fetch_edit_row($mysqli, $id) {
    $stmt = $mysqli->prepare("SELECT id, client_id, mac_address, created_at, last_seen_at FROM dosing_clients WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        $message = 'Invalid request token. Please refresh and try again.';
        $messageType = 'error';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'save') {
            $id = trim($_POST['id'] ?? '');
            $clientId = trim($_POST['client_id'] ?? '');
            $macAddress = format_mac($_POST['mac_address'] ?? '');

            if ($clientId === '' || $macAddress === '') {
                $message = 'Client ID and MAC Address are required.';
                $messageType = 'error';
            } elseif (!valid_mac($macAddress)) {
                $message = 'Please enter a valid MAC address like AA:BB:CC:DD:EE:FF.';
                $messageType = 'error';
            } else {
                try {
                    if ($id !== '') {
                        $stmt = $mysqli->prepare("UPDATE dosing_clients SET client_id = ?, mac_address = ?, last_seen_at = NOW() WHERE id = ?");
                        $stmt->bind_param("ssi", $clientId, $macAddress, $id);
                        $stmt->execute();
                        $message = 'Client record updated successfully.';
                    } else {
                        $stmt = $mysqli->prepare("INSERT INTO dosing_clients (client_id, mac_address, created_at, last_seen_at) VALUES (?, ?, NOW(), NOW())");
                        $stmt->bind_param("ss", $clientId, $macAddress);
                        $stmt->execute();
                        $message = 'Client registered successfully.';
                    }
                } catch (Throwable $e) {
                    $message = 'Database error: ' . $e->getMessage();
                    $messageType = 'error';
                }
            }
        }

        if ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            if ($id > 0) {
                try {
                    $stmt = $mysqli->prepare("DELETE FROM dosing_clients WHERE id = ?");
                    $stmt->bind_param("i", $id);
                    $stmt->execute();
                    $message = 'Client deleted successfully.';
                } catch (Throwable $e) {
                    $message = 'Database error: ' . $e->getMessage();
                    $messageType = 'error';
                }
            }
        }
    }
}

if (isset($_GET['edit'])) {
    $candidate = fetch_edit_row($mysqli, (int)$_GET['edit']);
    if ($candidate) {
        $editRow = $candidate;
    } else {
        $message = 'Requested record was not found.';
        $messageType = 'error';
    }
}

$search = trim($_GET['search'] ?? '');
$sql = "SELECT id, client_id, mac_address, created_at, last_seen_at FROM dosing_clients";
if ($search !== '') {
    $sql .= " WHERE client_id LIKE ? OR mac_address LIKE ?";
    $like = '%' . $search . '%';
}
$sql .= " ORDER BY id DESC";

$stmt = $mysqli->prepare($sql);
if ($search !== '') {
    $stmt->bind_param('ss', $like, $like);
}
$stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$totalCount = count($rows);
$todayCountStmt = $mysqli->query("SELECT COUNT(*) AS total FROM dosing_clients WHERE DATE(created_at) = CURDATE()");
$todayCount = (int)($todayCountStmt ? $todayCountStmt->fetch_assoc()['total'] : 0);
$uniqueMacStmt = $mysqli->query("SELECT COUNT(DISTINCT mac_address) AS total FROM dosing_clients");
$uniqueMacCount = (int)($uniqueMacStmt ? $uniqueMacStmt->fetch_assoc()['total'] : 0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dosing Pump Client Manager</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <style>
    :root {
      --bg-1: #07111f;
      --bg-2: #0f172a;
      --panel: rgba(255,255,255,.92);
      --panel-border: rgba(148,163,184,.18);
      --text: #0f172a;
      --muted: #64748b;
      --primary: #2563eb;
      --primary-2: #7c3aed;
      --success: #15803d;
      --danger: #b91c1c;
      --warning: #b45309;
      --shadow: 0 20px 60px rgba(2,6,23,.18);
      --radius: 24px;
    }
    * { box-sizing: border-box; }
    body {
      margin: 0;
      font-family: Inter, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
      color: var(--text);
      min-height: 100vh;
      background:
        radial-gradient(circle at top left, rgba(37,99,235,.18), transparent 30%),
        radial-gradient(circle at top right, rgba(124,58,237,.14), transparent 26%),
        linear-gradient(180deg, #f8fbff 0%, #eef2ff 50%, #f8fafc 100%);
    }
    .content { padding: 24px; }
    .page { max-width: 1400px; margin: 0 auto; }
    .hero {
      position: relative;
      overflow: hidden;
      border-radius: 30px;
      padding: 28px;
      color: #fff;
      background: linear-gradient(135deg, var(--bg-1), #1d4ed8 48%, #7c3aed 100%);
      box-shadow: var(--shadow);
      border: 1px solid rgba(255,255,255,.12);
    }
    .hero::after {
      content: "";
      position: absolute;
      width: 280px;
      height: 280px;
      border-radius: 50%;
      right: -80px;
      bottom: -110px;
      background: rgba(255,255,255,.08);
      filter: blur(2px);
    }
    .hero-top {
      position: relative;
      z-index: 1;
      display: flex;
      gap: 16px;
      align-items: flex-start;
      justify-content: space-between;
      flex-wrap: wrap;
    }
    .eyebrow {
      display: inline-flex;
      gap: 8px;
      align-items: center;
      padding: 8px 12px;
      border-radius: 999px;
      background: rgba(255,255,255,.12);
      border: 1px solid rgba(255,255,255,.14);
      font-size: 13px;
      margin-bottom: 12px;
    }
    .hero h1 {
      margin: 0 0 10px;
      font-size: clamp(30px, 4vw, 46px);
      line-height: 1.04;
      letter-spacing: -.04em;
    }
    .hero p {
      margin: 0;
      max-width: 850px;
      color: rgba(255,255,255,.82);
      font-size: 15px;
      line-height: 1.6;
    }
    .hero-actions {
      display: flex;
      gap: 10px;
      flex-wrap: wrap;
      align-items: center;
      position: relative;
      z-index: 1;
    }
    .button, .link-button {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      appearance: none;
      border: 0;
      border-radius: 14px;
      padding: 12px 16px;
      font-weight: 700;
      font-size: 14px;
      cursor: pointer;
      text-decoration: none;
      transition: transform .16s ease, box-shadow .16s ease, background .16s ease, opacity .16s ease;
    }
    .button:hover, .link-button:hover { transform: translateY(-1px); }
    .button:active, .link-button:active { transform: translateY(0); }
    .button.primary, .link-button.primary {
      color: #fff;
      background: linear-gradient(135deg, #22c55e 0%, #16a34a 100%);
      box-shadow: 0 12px 26px rgba(22,163,74,.28);
    }
    .button.secondary {
      color: #e2e8f0;
      background: rgba(255,255,255,.12);
      border: 1px solid rgba(255,255,255,.16);
    }
    .button.ghost {
      color: #0f172a;
      background: #fff;
      border: 1px solid #dbe3f1;
    }
    .button.danger {
      color: #fff;
      background: linear-gradient(135deg, #ef4444, #b91c1c);
      box-shadow: 0 12px 26px rgba(185,28,28,.18);
    }
    .button.small {
      padding: 9px 12px;
      border-radius: 12px;
      font-size: 13px;
    }
    .metrics {
      position: relative;
      z-index: 1;
      display: grid;
      grid-template-columns: repeat(4, minmax(0, 1fr));
      gap: 14px;
      margin-top: 16px;
    }
    .metric {
      padding: 16px;
      border-radius: 20px;
      background: rgba(255,255,255,.12);
      border: 1px solid rgba(255,255,255,.14);
      backdrop-filter: blur(12px);
    }
    .metric .label {
      display: block;
      text-transform: uppercase;
      letter-spacing: .08em;
      font-size: 12px;
      color: rgba(226,232,240,.78);
      margin-bottom: 8px;
    }
    .metric .value {
      font-size: 24px;
      font-weight: 800;
      line-height: 1;
    }
    .metric .note {
      margin-top: 6px;
      font-size: 13px;
      color: rgba(226,232,240,.78);
    }
    .grid {
      display: grid;
      grid-template-columns: 380px minmax(0, 1fr);
      gap: 18px;
      margin-top: 18px;
      align-items: start;
    }
    .panel {
      background: var(--panel);
      border: 1px solid var(--panel-border);
      border-radius: var(--radius);
      box-shadow: var(--shadow);
      backdrop-filter: blur(14px);
    }
    .panel-head { padding: 20px 20px 0; }
    .panel-head h2 {
      margin: 0 0 6px;
      font-size: 20px;
      letter-spacing: -.02em;
    }
    .panel-head p {
      margin: 0;
      color: var(--muted);
      font-size: 14px;
      line-height: 1.5;
    }
    .panel-body { padding: 20px; }
    .stack { display: grid; gap: 14px; }
    .field label {
      display: flex;
      justify-content: space-between;
      gap: 10px;
      font-size: 13px;
      font-weight: 700;
      color: #334155;
      margin-bottom: 7px;
    }
    .field input {
      width: 100%;
      padding: 13px 14px;
      border-radius: 14px;
      border: 1px solid #d9e1ef;
      background: #fff;
      outline: none;
      font-size: 14px;
      transition: border .15s ease, box-shadow .15s ease, transform .15s ease;
    }
    .field input:focus {
      border-color: rgba(37,99,235,.65);
      box-shadow: 0 0 0 4px rgba(37,99,235,.12);
    }
    .hint {
      margin-top: 6px;
      font-size: 12px;
      color: var(--muted);
      line-height: 1.4;
    }
    .form-actions, .toolbar {
      display: flex;
      gap: 10px;
      flex-wrap: wrap;
      align-items: center;
    }
    .form-actions { margin-top: 4px; }
    .toolbar { justify-content: space-between; }
    .search-box {
      display: flex;
      gap: 10px;
      align-items: center;
      width: 100%;
    }
    .search-box input {
      flex: 1;
      min-width: 320px;
      padding: 14px 16px;
      border-radius: 16px;
      font-size: 15px;
    }
    .alert {
      margin-bottom: 16px;
      padding: 14px 16px;
      border-radius: 16px;
      font-weight: 600;
      border: 1px solid transparent;
    }
    .alert.success {
      background: #ecfdf5;
      color: var(--success);
      border-color: #bbf7d0;
    }
    .alert.error {
      background: #fef2f2;
      color: var(--danger);
      border-color: #fecaca;
    }
    .table-wrap {
      overflow: auto;
      border-radius: 22px;
      border: 1px solid #e5eaf3;
      background: rgba(255,255,255,.72);
    }
    table {
      width: 100%;
      border-collapse: collapse;
      min-width: 820px;
    }
    thead th {
      text-align: left;
      padding: 15px 16px;
      font-size: 12px;
      text-transform: uppercase;
      letter-spacing: .08em;
      color: #475569;
      background: #f8fafc;
      border-bottom: 1px solid #e5eaf3;
      position: sticky;
      top: 0;
      z-index: 1;
    }
    tbody td {
      padding: 14px 16px;
      border-bottom: 1px solid #eef2f7;
      vertical-align: top;
      font-size: 14px;
    }
    tbody tr:hover { background: #f8fbff; }
    .mono {
      font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", monospace;
      font-size: 13px;
    }
    .status-chip {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 6px 10px;
      border-radius: 999px;
      background: #eff6ff;
      color: #1d4ed8;
      font-size: 12px;
      font-weight: 700;
    }
    .action-group {
      display: flex;
      gap: 8px;
      flex-wrap: wrap;
    }
    .empty-state {
      padding: 30px 20px;
      text-align: center;
      color: var(--muted);
    }
    .footer-note {
      margin-top: 12px;
      font-size: 12px;
      color: var(--muted);
      line-height: 1.5;
    }
    @media (max-width: 1120px) {
      .grid { grid-template-columns: 1fr; }
      .metrics { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 720px) {
      .content { padding: 14px; }
      .hero { padding: 20px; border-radius: 24px; }
      .metrics { grid-template-columns: 1fr; }
      .panel-head, .panel-body { padding: 16px; }
      .toolbar, .search-box, .form-actions { flex-direction: column; align-items: stretch; }
      .button, .link-button { width: 100%; }
    }
  </style>
</head>
<body>
  <div class="content">
    <div class="page">
      <div class="hero">
        <div class="hero-top">
          <div>
            <div class="eyebrow"><i class="fa-solid fa-screwdriver-wrench"></i> Dosing Pump Registration Manager</div>
            <h1>Manage dosing pump client registrations</h1>
          </div>
          <div class="hero-actions">
            <a class="button secondary" href="http://localhost/farm/sunfra/login/sunfra_client_registration_to_web.php">
              <i class="fa-solid fa-arrow-left"></i> Back to Registration
            </a>
            <a class="link-button primary" href="?">
              <i class="fa-solid fa-rotate-right"></i> Reload
            </a>
          </div>
        </div>
        <div class="metrics">
          <div class="metric">
            <span class="label">Total Records</span>
            <div class="value"><?= h($totalCount) ?></div>
            <div class="note">All dosing pump clients</div>
          </div>
          <div class="metric">
            <span class="label">Today Added</span>
            <div class="value"><?= h($todayCount) ?></div>
            <div class="note">Created today</div>
          </div>
          <div class="metric">
            <span class="label">Unique MACs</span>
            <div class="value"><?= h($uniqueMacCount) ?></div>
            <div class="note">Distinct device addresses</div>
          </div>
          <div class="metric">
            <span class="label">Server Time</span>
            <div class="value"><?= h(date('h:i A')) ?></div>
            <div class="note"><?= h(date('d M Y')) ?></div>
          </div>
        </div>
      </div>

      <?php if ($message !== ''): ?>
        <div class="alert <?= h($messageType) ?>"><?= h($message) ?></div>
      <?php endif; ?>

      <div class="grid">
        <div class="panel">
          <div class="panel-head">
            <h2><?= $editRow['id'] ? 'Edit Registration' : 'New Registration' ?></h2>
          </div>
          <div class="panel-body">
            <form method="post" class="stack" autocomplete="off">
              <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">
              <input type="hidden" name="action" value="save">
              <input type="hidden" name="id" value="<?= h($editRow['id']) ?>">
              <div class="field">
                <label for="client_id">Client ID <span>Required</span></label>
                <input id="client_id" name="client_id" value="<?= h($editRow['client_id']) ?>" placeholder="Example: DMP-001" required>
              </div>
              <div class="field">
                <label for="mac_address">MAC Address <span>Required</span></label>
                <input id="mac_address" name="mac_address" value="<?= h($editRow['mac_address']) ?>" placeholder="AA:BB:CC:DD:EE:FF" required>
                <div class="hint">You can enter with or without separators. It will be saved in uppercase as <span class="mono">AA:BB:CC:DD:EE:FF</span>.</div>
              </div>
              <?php if ($editRow['id']): ?>
                <div class="field">
                  <label>Created At</label>
                  <input value="<?= h($editRow['created_at']) ?>" disabled>
                </div>
                <div class="field">
                  <label>Last Seen At</label>
                  <input value="<?= h($editRow['last_seen_at']) ?>" disabled>
                </div>
              <?php endif; ?>
              <div class="form-actions">
                <button type="submit" class="button primary">
                  <i class="fa-solid fa-floppy-disk"></i>
                  <?= $editRow['id'] ? 'Update Record' : 'Save Record' ?>
                </button>
                <?php if ($editRow['id']): ?>
                  <a class="button ghost" href="?">
                    <i class="fa-solid fa-xmark"></i> Cancel Edit
                  </a>
                <?php else: ?>
                  <button type="reset" class="button ghost">
                    <i class="fa-solid fa-eraser"></i> Clear
                  </button>
                <?php endif; ?>
              </div>
            </form>
          </div>
        </div>

        <div class="panel">
          <div class="panel-head">
            <div class="toolbar">
              <div>
                <h2>Registered Clients</h2>
              </div>
              <form class="search-box" method="get">
                <input type="text" name="search" value="<?= h($search) ?>" placeholder="Search client or MAC...">
                <button type="submit" class="button secondary"><i class="fa-solid fa-magnifying-glass"></i> Search</button>
                <?php if ($search !== ''): ?>
                  <a class="button ghost" href="?"><i class="fa-solid fa-broom"></i> Clear</a>
                <?php endif; ?>
              </form>
            </div>
          </div>
          <div class="panel-body">
            <div class="table-wrap">
              <table>
                <thead>
                  <tr>
                    <th>ID</th>
                    <th>Client ID</th>
                    <th>MAC Address</th>
                    <th>Created At</th>
                    <th>Last Seen</th>
                    <th>Actions</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (!$rows): ?>
                    <tr>
                      <td colspan="6">
                        <div class="empty-state">
                          <div class="status-chip"><i class="fa-regular fa-folder-open"></i> No records found</div>
                          <div style="margin-top: 10px;">Add a new client from the form on the left.</div>
                        </div>
                      </td>
                    </tr>
                  <?php else: ?>
                    <?php foreach ($rows as $row): ?>
                      <tr>
                        <td class="mono"><?= h($row['id']) ?></td>
                        <td><strong><?= h($row['client_id']) ?></strong></td>
                        <td class="mono"><?= h($row['mac_address']) ?></td>
                        <td><?= h($row['created_at']) ?></td>
                        <td><?= h($row['last_seen_at']) ?></td>
                        <td>
                          <div class="action-group">
                            <a class="button small ghost" href="?edit=<?= h($row['id']) ?>">
                              <i class="fa-solid fa-pen-to-square"></i> Edit
                            </a>
                            <form method="post" onsubmit="return confirm('Delete this registration?');" style="margin:0;">
                              <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">
                              <input type="hidden" name="action" value="delete">
                              <input type="hidden" name="id" value="<?= h($row['id']) ?>">
                              <button type="submit" class="button small danger">
                                <i class="fa-solid fa-trash"></i> Delete
                              </button>
                            </form>
                          </div>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</body>
</html>
