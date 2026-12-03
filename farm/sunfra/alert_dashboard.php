<?php
session_start();
$session_lifetime = 172800; // 2 days in seconds

if (
    isset($_SESSION['login_time']) &&
    (time() - $_SESSION['login_time']) > $session_lifetime
) {
    session_unset();
    session_destroy();
    header("Location: login/login.php");
    exit;
}
date_default_timezone_set('Asia/Kolkata');

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("Location: login/login.php");
    exit;
}

$username  = $_SESSION['username'] ?? '';
$client_id = $_SESSION['client_id'] ?? 0;

if (empty($username) || !$client_id) {
    header("Location: login/login.php");
    exit;
}

$client_id = (int)$client_id;
$date = $_GET['date'] ?? date('Y-m-d');
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Shead Stock Match Dashboard</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
  <style>
    :root {
      --bg-1: #081120;
      --bg-2: #0f1b33;
      --card: rgba(255, 255, 255, 0.08);
      --card-border: rgba(255, 255, 255, 0.14);
      --text-soft: rgba(255, 255, 255, 0.76);
      --success-soft: #1ed760;
      --danger-soft: #ff5d6c;
      --warning-soft: #ffb020;
      --accent: #6ea8fe;
    }
    body {
      min-height: 100vh;
      background:
        radial-gradient(circle at top left, rgba(110, 168, 254, 0.25), transparent 30%),
        radial-gradient(circle at top right, rgba(30, 215, 96, 0.16), transparent 24%),
        linear-gradient(145deg, var(--bg-1), var(--bg-2));
      color: #fff;
    }
    .glass {
      background: var(--card);
      border: 1px solid var(--card-border);
      backdrop-filter: blur(16px);
      box-shadow: 0 18px 60px rgba(0, 0, 0, 0.24);
    }
    .hero-badge {
      background: linear-gradient(135deg, rgba(110,168,254,0.18), rgba(30,215,96,0.16));
      color: #dce8ff;
      border: 1px solid rgba(255,255,255,0.12);
    }
    .kpi {
      border-radius: 1.2rem;
      overflow: hidden;
      position: relative;
    }
    .kpi::after {
      content: "";
      position: absolute;
      inset: 0;
      background: linear-gradient(135deg, rgba(255,255,255,0.08), transparent 55%);
      pointer-events: none;
    }
    .kpi .icon-wrap {
      width: 52px;
      height: 52px;
      border-radius: 16px;
      display: grid;
      place-items: center;
      font-size: 1.15rem;
    }
    .soft-text { color: var(--text-soft); }
    .table-darkish {
      --bs-table-bg: transparent;
      --bs-table-striped-bg: rgba(255,255,255,0.03);
      --bs-table-color: #fff;
      --bs-table-border-color: rgba(255,255,255,0.09);
    }
    .status-dot {
      width: 10px;
      height: 10px;
      border-radius: 999px;
      display: inline-block;
      margin-right: 0.45rem;
    }
    .row-mismatch {
      background: linear-gradient(90deg, rgba(255,93,108,0.16), rgba(255,93,108,0.05));
    }
    .row-match {
      background: linear-gradient(90deg, rgba(30,215,96,0.12), rgba(30,215,96,0.03));
    }
    .badge-soft {
      border: 1px solid rgba(255,255,255,0.12);
      background: rgba(255,255,255,0.08);
      color: #fff;
    }
    .top-right-card {
      transform: scale(0.92);
      transform-origin: top right;
    }
    .hero {
      border-radius: 1.5rem;
      background:
        linear-gradient(135deg, rgba(255,255,255,0.12), rgba(255,255,255,0.05)),
        radial-gradient(circle at 20% 20%, rgba(110,168,254,0.24), transparent 28%),
        radial-gradient(circle at 80% 10%, rgba(30,215,96,0.22), transparent 24%);
    }
    .spinner-border {
      width: 3rem;
      height: 3rem;
    }
    .timeline {
      border-left: 2px solid rgba(255,255,255,0.15);
      padding-left: 1rem;
    }
    .timeline-item {
      position: relative;
      margin-bottom: 1rem;
    }
    .timeline-item::before {
      content: "";
      width: 12px;
      height: 12px;
      border-radius: 999px;
      position: absolute;
      left: -1.43rem;
      top: 0.35rem;
      background: var(--accent);
      box-shadow: 0 0 0 5px rgba(110,168,254,0.12);
    }
    .floating-glow {
      position: absolute;
      inset: auto 0 -90px auto;
      width: 220px;
      height: 220px;
      background: radial-gradient(circle, rgba(110,168,254,0.24), transparent 65%);
      pointer-events: none;
    }
  </style>
</head>
<body>
  <div class="container py-4 py-lg-5">
    <div class="hero glass p-4 p-lg-5 position-relative overflow-hidden mb-4">
      <div class="floating-glow"></div>
      <div class="d-flex flex-column flex-lg-row justify-content-between align-items-start align-items-lg-center gap-3">
        <div>
          <span class="badge hero-badge rounded-pill px-3 py-2 mb-3">
            <i class="fa-solid fa-layer-group me-2"></i> Production vs Godown Stock
          </span>
          <h1 class="fw-bold mb-2">Shead Stock Match Dashboard</h1>
          <p class="soft-text mb-0 fs-5">
            Beautifully compare production stock and godown stock, spot mismatches instantly, and guide the user with clear alerts.
          </p>
        </div>
        <div class="d-flex flex-wrap gap-2 top-right-card">
          <span class="badge badge-soft rounded-pill px-2 py-2 small">
            <i class="fa-regular fa-calendar me-2"></i><span id="selectedDateLabel"><?= htmlspecialchars($date) ?></span>
          </span>
          <span class="badge badge-soft rounded-pill px-2 py-2 small">
            <i class="fa-solid fa-building me-2"></i>Client ID: <span id="selectedClientLabel"><?= (int)$client_id ?></span>
          </span>
        </div>
      </div>
    </div>

    <div class="glass p-3 p-lg-4 mb-4">
      <div class="row g-3 align-items-end">
        <div class="col-md-4">
          <label class="form-label soft-text">Client ID</label>
          <input id="clientIdInput" type="number" class="form-control form-control-lg bg-dark text-white border-0" value="<?= (int)$client_id ?>" min="1">
        </div>
        <div class="col-md-4">
          <label class="form-label soft-text">Date</label>
          <input id="dateInput" type="date" class="form-control form-control-lg bg-dark text-white border-0" value="<?= htmlspecialchars($date) ?>">
        </div>
        <div class="col-md-4 d-grid">
          <button id="loadBtn" class="btn btn-lg btn-primary">
            <i class="fa-solid fa-magnifying-glass me-2"></i>Check Stock Matching
          </button>
        </div>
      </div>
    </div>

    <div id="alertArea" class="mb-4"></div>

    <div id="loadingState" class="glass p-5 text-center mb-4 d-none">
      <div class="spinner-border text-info mb-3" role="status"></div>
      <h4 class="mb-2">Checking the stock match</h4>
      <p class="soft-text mb-0">We are comparing each shed location carefully. Please wait a moment.</p>
    </div>

    <div id="dashboardContent" class="d-none">
      <div class="row g-3 mb-4">
        <div class="col-md-3">
          <div class="glass kpi p-3 p-lg-4 h-100">
            <div class="d-flex align-items-center justify-content-between">
              <div>
                <div class="soft-text">Total Locations</div>
                <h2 class="fw-bold mb-0" id="totalLocations">0</h2>
              </div>
              <div class="icon-wrap bg-primary-subtle text-primary">
                <i class="fa-solid fa-map-location-dot"></i>
              </div>
            </div>
          </div>
        </div>
        <div class="col-md-3">
          <div class="glass kpi p-3 p-lg-4 h-100">
            <div class="d-flex align-items-center justify-content-between">
              <div>
                <div class="soft-text">Matched</div>
                <h2 class="fw-bold mb-0 text-success" id="matchedLocations">0</h2>
              </div>
              <div class="icon-wrap bg-success-subtle text-success">
                <i class="fa-solid fa-circle-check"></i>
              </div>
            </div>
          </div>
        </div>
        <div class="col-md-3">
          <div class="glass kpi p-3 p-lg-4 h-100">
            <div class="d-flex align-items-center justify-content-between">
              <div>
                <div class="soft-text">Mismatched</div>
                <h2 class="fw-bold mb-0 text-danger" id="mismatchedLocations">0</h2>
              </div>
              <div class="icon-wrap bg-danger-subtle text-danger">
                <i class="fa-solid fa-triangle-exclamation"></i>
              </div>
            </div>
          </div>
        </div>
        <div class="col-md-3">
          <div class="glass kpi p-3 p-lg-4 h-100">
            <div class="d-flex align-items-center justify-content-between">
              <div>
                <div class="soft-text">Match Rate</div>
                <h2 class="fw-bold mb-0 text-warning" id="matchRate">0%</h2>
              </div>
              <div class="icon-wrap bg-warning-subtle text-warning">
                <i class="fa-solid fa-bolt"></i>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="row g-4 mb-4">
        <div class="col-lg-7">
          <div class="glass p-3 p-lg-4 h-100">
            <div class="d-flex align-items-center justify-content-between mb-3">
              <div>
                <h4 class="mb-1">Overall Status</h4>
                <p class="soft-text mb-0">Instant status card for easy understanding.</p>
              </div>
              <span id="statusChip" class="badge rounded-pill px-3 py-2 fs-6"></span>
            </div>
            <div id="statusBox" class="rounded-4 p-4">
              <h3 id="alertTitle" class="mb-2">Loading...</h3>
              <p id="alertMessage" class="mb-0 fs-5"></p>
            </div>
            <div class="mt-4">
              <div class="d-flex justify-content-between mb-2">
                <span class="soft-text">Match progress</span>
                <span id="progressText" class="soft-text">0%</span>
              </div>
              <div class="progress" style="height: 14px; background: rgba(255,255,255,0.08);">
                <div id="progressBar" class="progress-bar bg-success rounded-pill" style="width: 0%"></div>
              </div>
            </div>
          </div>
        </div>
        <div class="col-lg-5">
          <div class="glass p-3 p-lg-4 h-100">
            <h4 class="mb-3">Quick Summary</h4>
            <div class="timeline">
              <div class="timeline-item">
                <div class="soft-text">Production eggs</div>
                <div class="fs-4 fw-semibold" id="productionTotal">0</div>
              </div>
              <div class="timeline-item">
                <div class="soft-text">Godown eggs</div>
                <div class="fs-4 fw-semibold" id="godownTotal">0</div>
              </div>
              <div class="timeline-item">
                <div class="soft-text">Total difference</div>
                <div class="fs-4 fw-semibold" id="totalDifference">0</div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="glass p-3 p-lg-4">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-3">
          <div>
            <h4 class="mb-1">Location Breakdown</h4>
            <p class="soft-text mb-0">Each row shows whether a shed location is perfectly matched.</p>
          </div>
          <div class="d-flex gap-2">
            <input id="searchInput" type="search" class="form-control bg-dark text-white border-0" placeholder="Search location...">
            <select id="filterSelect" class="form-select bg-dark text-white border-0" style="max-width: 180px;">
              <option value="all">All</option>
              <option value="matched">Matched</option>
              <option value="mismatched">Mismatched</option>
            </select>
          </div>
        </div>
        <div class="table-responsive">
          <table class="table table-darkish align-middle mb-0">
            <thead>
              <tr>
                <th>Location</th>
                <th class="text-end">Production</th>
                <th class="text-end">Godown</th>
                <th class="text-end">Difference</th>
                <th>Status</th>
                <th>Message</th>
              </tr>
            </thead>
            <tbody id="dataRows"></tbody>
          </table>
        </div>
      </div>
    </div>

    <div id="emptyState" class="glass p-5 text-center">
      <i class="fa-solid fa-egg fa-3x mb-3 text-info"></i>
      <h3 class="mb-2">Ready to compare stock</h3>
      <p class="soft-text mb-0">Press the button above to see whether each shed location is matching or not.</p>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    const state = {
      rows: [],
      summary: null,
      alert: null
    };

    const el = (id) => document.getElementById(id);

    function moneyLike(value) {
      return new Intl.NumberFormat('en-IN').format(Number(value || 0));
    }

    function escapeHtml(text) {
      return String(text ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#39;');
    }

    function setLoading(isLoading) {
      el('loadingState').classList.toggle('d-none', !isLoading);
      el('dashboardContent').classList.toggle('d-none', isLoading);
      el('emptyState').classList.toggle('d-none', isLoading || state.rows.length > 0);
      el('loadBtn').disabled = isLoading;
      el('loadBtn').innerHTML = isLoading
        ? '<span class="spinner-border spinner-border-sm me-2"></span>Checking...'
        : '<i class="fa-solid fa-magnifying-glass me-2"></i>Check Stock Matching';
    }

    function renderAlert(alert) {
      if (!alert) {
        el('alertArea').innerHTML = '';
        return;
      }
      const isSuccess = alert.type === 'success';
      el('alertArea').innerHTML = `
        <div class="alert ${isSuccess ? 'alert-success' : 'alert-danger'} border-0 shadow-lg rounded-4 p-4 mb-0">
          <div class="d-flex align-items-start gap-3">
            <div class="fs-3">
              <i class="fa-solid ${isSuccess ? 'fa-circle-check' : 'fa-triangle-exclamation'}"></i>
            </div>
            <div>
              <h4 class="alert-heading mb-2">${escapeHtml(alert.title)}</h4>
              <div class="fs-5">${escapeHtml(alert.message)}</div>
            </div>
          </div>
        </div>
      `;
    }

    function renderSummary(summary) {
      const total = Number(summary?.total_locations || 0);
      const matched = Number(summary?.matched_locations || 0);
      const mismatched = Number(summary?.mismatched_locations || 0);
      const rate = total ? Math.round((matched / total) * 100) : 0;
      el('totalLocations').textContent = moneyLike(total);
      el('matchedLocations').textContent = moneyLike(matched);
      el('mismatchedLocations').textContent = moneyLike(mismatched);
      el('matchRate').textContent = `${rate}%`;
      el('progressText').textContent = `${rate}% matched`;
      el('progressBar').style.width = `${rate}%`;
      el('progressBar').className = `progress-bar rounded-pill ${rate === 100 ? 'bg-success' : 'bg-warning'}`;
      el('productionTotal').textContent = moneyLike(state.rows.reduce((sum, row) => sum + Number(row.production_total_eggs || 0), 0));
      el('godownTotal').textContent = moneyLike(state.rows.reduce((sum, row) => sum + Number(row.godown_total_eggs || 0), 0));
      el('totalDifference').textContent = moneyLike(state.rows.reduce((sum, row) => sum + Number(row.difference || 0), 0));
    }

    function renderStatusBox(alert) {
      const success = alert?.type === 'success';
      el('statusChip').className = `badge rounded-pill px-3 py-2 fs-6 ${success ? 'text-bg-success' : 'text-bg-danger'}`;
      el('statusChip').textContent = success ? 'All Good' : 'Attention Needed';
      el('statusBox').className = `rounded-4 p-4 ${success ? 'bg-success bg-opacity-25 border border-success' : 'bg-danger bg-opacity-25 border border-danger'}`;
      el('alertTitle').textContent = alert?.title || 'Loading...';
      el('alertMessage').textContent = alert?.message || 'Please wait while we fetch the latest stock comparison.';
    }

    function renderRows() {
      const search = el('searchInput').value.trim().toLowerCase();
      const filter = el('filterSelect').value;
      const filtered = state.rows.filter(row => {
        const matchesSearch = row.location_name.toLowerCase().includes(search);
        const matchesFilter =
          filter === 'all' ||
          (filter === 'matched' && row.status === 'Matched') ||
          (filter === 'mismatched' && row.status !== 'Matched');
        return matchesSearch && matchesFilter;
      });

      if (!filtered.length) {
        el('dataRows').innerHTML = `
          <tr>
            <td colspan="6" class="text-center py-5 soft-text">No locations match your filters.</td>
          </tr>
        `;
        return;
      }

      el('dataRows').innerHTML = filtered.map(row => {
        const isMatch = row.status === 'Matched';
        const diff = Number(row.difference || 0);
        const diffClass = diff === 0 ? 'text-success' : 'text-danger';
        return `
          <tr class="${isMatch ? 'row-match' : 'row-mismatch'}">
            <td>
              <div class="fw-semibold">${escapeHtml(row.location_name)}</div>
              <div class="small soft-text">Shed location comparison</div>
            </td>
            <td class="text-end">
              <div class="fw-semibold">${moneyLike(row.production_total_eggs)}</div>
              <div class="small soft-text">${moneyLike(row.production_trays)} trays · ${moneyLike(row.production_loose_eggs)} loose · ${moneyLike(row.production_damaged_eggs)} damaged</div>
            </td>
            <td class="text-end">
              <div class="fw-semibold">${moneyLike(row.godown_total_eggs)}</div>
              <div class="small soft-text">${moneyLike(row.good_eggs)} good · ${moneyLike(row.small_eggs)} small · ${moneyLike(row.big_eggs)} big · ${moneyLike(row.godown_damaged_eggs)} damaged</div>
            </td>
            <td class="text-end ${diffClass} fw-bold">${diff > 0 ? '+' : ''}${moneyLike(diff)}</td>
            <td>
              <span class="badge rounded-pill ${isMatch ? 'text-bg-success' : 'text-bg-danger'} px-3 py-2">
                <i class="fa-solid ${isMatch ? 'fa-check' : 'fa-triangle-exclamation'} me-1"></i>${escapeHtml(row.status)}
              </span>
            </td>
            <td style="min-width: 320px;">
              <div class="small">${escapeHtml(row.message)}</div>
            </td>
          </tr>
        `;
      }).join('');
    }

    async function loadComparison() {
      const clientId = el('clientIdInput').value || 1;
      const date = el('dateInput').value || '<?= htmlspecialchars($date) ?>';
      setLoading(true);
      try {
        const response = await fetch(`alert_json.php?client_id=${encodeURIComponent(clientId)}&date=${encodeURIComponent(date)}`);
        const data = await response.json();

        if (data.status !== 'success') {
          throw new Error(data.message || 'Failed to load data');
        }

        state.rows = Array.isArray(data.data) ? data.data : [];
        state.summary = data.summary;
        state.alert = data.alert;

        el('selectedDateLabel').textContent = date;
        el('selectedClientLabel').textContent = clientId;

        renderAlert(state.alert);
        renderSummary(state.summary);
        renderStatusBox(state.alert);
        renderRows();
        el('emptyState').classList.add('d-none');
        el('dashboardContent').classList.remove('d-none');
      } catch (error) {
        el('alertArea').innerHTML = `
          <div class="alert alert-danger border-0 rounded-4 p-4">
            <h4 class="alert-heading">Could not load comparison</h4>
            <p class="mb-0">${escapeHtml(error.message)}</p>
          </div>
        `;
        el('dashboardContent').classList.add('d-none');
        el('emptyState').classList.remove('d-none');
      } finally {
        setLoading(false);
      }
    }

    el('loadBtn').addEventListener('click', loadComparison);
    el('searchInput').addEventListener('input', renderRows);
    el('filterSelect').addEventListener('change', renderRows);

    loadComparison();
  </script>
</body>
</html>
