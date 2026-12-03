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
$clientName = $_SESSION['client_name'] ?? 'Your Company';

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
$response = @file_get_contents($api_url);

if ($response === false) {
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
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Register User - <?= htmlspecialchars($clientName) ?></title>
  <style>
    :root {
      --bg-1: #07111f;
      --bg-2: #0b1f33;
      --surface: rgba(10, 21, 38, 0.78);
      --surface-strong: rgba(13, 26, 47, 0.96);
      --line: rgba(255, 255, 255, 0.12);
      --text: #eaf2ff;
      --muted: #a7b6cc;
      --accent: #6ae4ff;
      --accent-3: #29d3a6;
      --danger: #ff768f;
      --shadow: 0 24px 80px rgba(0, 0, 0, 0.35);
    }

    * {
      box-sizing: border-box;
    }

    body {
      margin: 0;
      min-height: 100vh;
      font-family: "Segoe UI", Tahoma, Arial, sans-serif;
      color: var(--text);
      background:
        radial-gradient(circle at top left, rgba(106, 228, 255, 0.18), transparent 32%),
        radial-gradient(circle at top right, rgba(124, 141, 255, 0.22), transparent 34%),
        radial-gradient(circle at bottom center, rgba(41, 211, 166, 0.14), transparent 28%),
        linear-gradient(135deg, var(--bg-1), var(--bg-2));
      overflow-x: hidden;
    }

    body::before,
    body::after {
      content: "";
      position: fixed;
      width: 340px;
      height: 340px;
      border-radius: 50%;
      filter: blur(30px);
      opacity: 0.35;
      pointer-events: none;
      z-index: 0;
    }

    body::before {
      top: -120px;
      left: -100px;
      background: rgba(106, 228, 255, 0.35);
    }

    body::after {
      right: -120px;
      bottom: -120px;
      background: rgba(124, 141, 255, 0.28);
    }

    .page {
      position: relative;
      z-index: 1;
      width: min(1440px, calc(100% - 24px));
      margin: 12px auto;
    }

    .topbar {
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 12px;
      flex-wrap: wrap;
      margin-bottom: 14px;
    }

    .brand h1 {
      margin: 0;
      font-size: clamp(24px, 2.8vw, 34px);
      letter-spacing: -0.04em;
    }

    .brand p {
      margin: 4px 0 0;
      color: var(--muted);
      font-size: 14px;
    }

    .tag {
      display: inline-flex;
      align-items: center;
      padding: 8px 12px;
      border-radius: 999px;
      background: rgba(255, 255, 255, 0.08);
      border: 1px solid rgba(255, 255, 255, 0.1);
      color: var(--accent);
      font-size: 13px;
      font-weight: 700;
    }

    .dashboard-btn {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 11px 16px;
      border-radius: 14px;
      background: linear-gradient(135deg, rgba(106, 228, 255, 0.18), rgba(124, 141, 255, 0.18));
      border: 1px solid rgba(255, 255, 255, 0.14);
      color: #f3f9ff;
      text-decoration: none;
      font-size: 14px;
      font-weight: 800;
      box-shadow: 0 12px 28px rgba(0, 0, 0, 0.18);
      transition: transform .18s ease, background .18s ease, border-color .18s ease;
      white-space: nowrap;
    }

    .dashboard-btn::before {
      content: "←";
      font-size: 16px;
      line-height: 1;
    }

    .dashboard-btn:hover {
      transform: translateY(-1px);
      background: linear-gradient(135deg, rgba(106, 228, 255, 0.24), rgba(124, 141, 255, 0.24));
      border-color: rgba(255, 255, 255, 0.22);
    }

    .layout {
      display: grid;
      grid-template-columns: 0.95fr 1.05fr;
      gap: 14px;
      align-items: stretch;
    }

    .card {
      background: var(--surface);
      border: 1px solid var(--line);
      border-radius: 24px;
      box-shadow: var(--shadow);
      backdrop-filter: blur(16px);
      -webkit-backdrop-filter: blur(16px);
      display: flex;
      flex-direction: column;
      min-height: 72vh;
    }

    .card-head {
      padding: 18px 18px 12px;
      border-bottom: 1px solid rgba(255, 255, 255, 0.08);
    }

    .card-head h2,
    .card-head h3 {
      margin: 0;
      letter-spacing: -0.03em;
    }

    .card-head p {
      margin: 6px 0 0;
      color: var(--muted);
      font-size: 14px;
      line-height: 1.5;
    }

    .card-body {
      padding: 18px;
      flex: 1;
      display: flex;
      flex-direction: column;
    }

    .form-shell {
      background: var(--surface-strong);
      border: 1px solid rgba(255, 255, 255, 0.09);
      border-radius: 20px;
      padding: 16px;
      height: 100%;
    }

    .form-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 12px;
    }

    .field.full {
      grid-column: 1 / -1;
    }

    .field label {
      display: block;
      margin-bottom: 8px;
      color: #c5d5ea;
      font-size: 12px;
      font-weight: 700;
      letter-spacing: 0.08em;
      text-transform: uppercase;
    }

    .field input {
      width: 100%;
      border: 1px solid rgba(255, 255, 255, 0.12);
      background: rgba(255, 255, 255, 0.06);
      color: var(--text);
      border-radius: 14px;
      padding: 13px 14px;
      font-size: 15px;
      outline: none;
    }

    .field input:focus {
      border-color: rgba(106, 228, 255, 0.7);
      box-shadow: 0 0 0 4px rgba(106, 228, 255, 0.12);
    }

    .actions {
      display: flex;
      gap: 12px;
      margin-top: 16px;
    }

    .btn {
      appearance: none;
      border: 0;
      border-radius: 14px;
      padding: 13px 18px;
      font-size: 14px;
      font-weight: 800;
      cursor: pointer;
      transition: transform .2s ease, opacity .2s ease;
    }

    .btn-primary {
      color: #04101d;
      background: linear-gradient(135deg, var(--accent), #b5f4ff);
      box-shadow: 0 14px 30px rgba(106, 228, 255, 0.22);
      width: 100%;
    }

    .btn:hover {
      transform: translateY(-1px);
    }

    .message {
      display: none;
      margin-top: 14px;
      padding: 13px 14px;
      border-radius: 14px;
      font-weight: 700;
      line-height: 1.5;
    }

    .message.success {
      display: block;
      background: rgba(41, 211, 166, 0.12);
      color: #8ef2cf;
      border: 1px solid rgba(41, 211, 166, 0.35);
    }

    .message.error {
      display: block;
      background: rgba(255, 118, 143, 0.12);
      color: #ffbac7;
      border: 1px solid rgba(255, 118, 143, 0.35);
    }

    .table-panel {
      background: var(--surface);
      border: 1px solid var(--line);
      border-radius: 24px;
      box-shadow: var(--shadow);
      backdrop-filter: blur(16px);
      -webkit-backdrop-filter: blur(16px);
      display: flex;
      flex-direction: column;
      min-height: 72vh;
    }

    .table-head {
      padding: 18px 18px 12px;
      border-bottom: 1px solid rgba(255, 255, 255, 0.08);
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 12px;
    }

    .table-head h3 {
      margin: 0;
      font-size: 20px;
      letter-spacing: -0.03em;
    }

    .table-head span {
      display: block;
      margin-top: 4px;
      color: var(--muted);
      font-size: 13px;
    }

    .table-wrap {
      padding: 0 18px;
      flex: 1;
      display: flex;
      align-items: stretch;
    }

    table {
      width: 100%;
      border-collapse: collapse;
      table-layout: fixed;
    }

    th, td {
      padding: 13px 12px;
      border-bottom: 1px solid rgba(255, 255, 255, 0.08);
      text-align: left;
      font-size: 14px;
      word-break: break-word;
    }

    th {
      color: #cfe0f4;
      text-transform: uppercase;
      letter-spacing: 0.08em;
      font-size: 12px;
    }

    tbody tr:hover td {
      background: rgba(255, 255, 255, 0.03);
    }

    .empty {
      padding: 22px 10px;
      color: var(--muted);
      text-align: center;
    }

    .pagination {
      padding: 14px 18px 18px;
      border-top: 1px solid rgba(255, 255, 255, 0.08);
      display: flex;
      justify-content: space-between;
      gap: 12px;
      flex-wrap: wrap;
      align-items: center;
    }

    .pagination-info {
      color: var(--muted);
      font-size: 13px;
    }

    .pagination-actions {
      display: flex;
      gap: 8px;
      flex-wrap: wrap;
    }

    .page-btn {
      border: 1px solid rgba(255, 255, 255, 0.12);
      background: rgba(255, 255, 255, 0.06);
      color: var(--text);
      border-radius: 12px;
      padding: 10px 14px;
      font-size: 13px;
      font-weight: 700;
      cursor: pointer;
    }

    .page-btn.active {
      background: linear-gradient(135deg, var(--accent), #b5f4ff);
      color: #04101d;
      border-color: transparent;
    }

    .page-btn:disabled {
      opacity: 0.45;
      cursor: not-allowed;
    }

    @media (max-width: 1100px) {
      .layout {
        grid-template-columns: 1fr;
      }
      .card,
      .table-panel {
        min-height: auto;
      }
    }

    @media (max-width: 720px) {
      .page {
        width: min(100% - 12px, 1440px);
      }
      .form-grid {
        grid-template-columns: 1fr;
      }
      .actions {
        flex-direction: column;
      }
      .table-head,
      .pagination {
        align-items: flex-start;
      }
    }
  </style>
</head>
<body>
  <div class="page">
    <div class="topbar">
      <div class="brand">
        <h1>User Registration</h1>
        <p><?= htmlspecialchars($clientName) ?> admin portal</p>
      </div>
      <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
        <span class="tag"><?= htmlspecialchars($username) ?></span>
        <a class="dashboard-btn" href="http://localhost/farm/sunfra/index.php">Go to Dashboard</a>
      </div>
    </div>

    <div class="layout">
      <section class="card">
        <div class="card-head">
          <h2>Register New User</h2>
          <p>Create a new user account for this client.</p>
        </div>
        <div class="card-body">
          <div class="form-shell">
            <form id="userForm" autocomplete="off">
              <input type="hidden" name="client_id" value="<?= htmlspecialchars((string)$client_id) ?>">
              <input type="hidden" name="client_name" value="<?= htmlspecialchars($clientName) ?>">

              <div class="form-grid">
                <div class="field full">
                  <label for="username">Username</label>
                  <input type="text" name="username" id="username" placeholder="Enter username" required>
                </div>

                <div class="field">
                  <label for="password">Password</label>
                  <input type="password" name="password" id="password" placeholder="Enter password" required>
                </div>

                <div class="field">
                  <label for="confirm_password">Confirm Password</label>
                  <input type="password" name="confirm_password" id="confirm_password" placeholder="Re-enter password" required>
                </div>
              </div>

              <div class="actions">
                <button class="btn btn-primary" type="submit">Create User</button>
              </div>

              <div id="msg" class="message" aria-live="polite"></div>
            </form>
          </div>
        </div>
      </section>

      <section class="table-panel">
        <div class="table-head">
          <div>
            <h3>Registered Users</h3>
            <span><?= htmlspecialchars($clientName) ?> account list</span>
          </div>
          <span class="tag" id="userCountTag">0 users</span>
        </div>

        <div class="table-wrap">
          <table id="usersTable">
            <thead>
              <tr>
                <th>Username</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              <tr>
                <td colspan="2" class="empty">Users will appear here after loading.</td>
              </tr>
            </tbody>
          </table>
        </div>

        <div class="pagination">
          <div class="pagination-info" id="paginationInfo">No data loaded yet.</div>
          <div class="pagination-actions" id="paginationControls"></div>
        </div>
      </section>
    </div>
  </div>

  <script>
    const client_id = <?= json_encode($client_id) ?>;
    const state = {
      users: [],
      currentPage: 1,
      pageSize: 5
    };

    document.getElementById("userForm").addEventListener("submit", async function (e) {
      e.preventDefault();
      const form = e.target;
      const data = Object.fromEntries(new FormData(form).entries());

      if (data.password !== data.confirm_password) {
        showMessage("Passwords do not match. Please re-check both fields.", "error");
        return;
      }

      try {
        const res = await fetch("http://localhost/farm/sunfra/login/client_user_save.php", {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({
            username: data.username,
            password: data.password,
            client_id: data.client_id,
            client_name: data.client_name
          })
        });

        const result = await res.json();
        if (result.status === "success") {
          form.reset();
          showMessage(result.message || "User created successfully.", "success");
          loadUsers();
        } else {
          showMessage(result.message || "Could not create user.", "error");
        }
      } catch (err) {
        showMessage("Server error. Please try again.", "error");
      }
    });

    function showMessage(message, type) {
      const msg = document.getElementById("msg");
      msg.textContent = message;
      msg.className = "message " + type;
      msg.style.display = "block";
      clearTimeout(window.__msgTimer);
      window.__msgTimer = setTimeout(() => {
        msg.style.display = "none";
      }, 4500);
    }

    function getFilteredUsers() {
      return state.users.filter(user => String(user.client_id) == String(client_id));
    }

    function getTotalPages(totalItems) {
      return Math.max(1, Math.ceil(totalItems / state.pageSize));
    }

    function renderPagination(totalItems) {
      const controls = document.getElementById("paginationControls");
      const info = document.getElementById("paginationInfo");
      const totalPages = getTotalPages(totalItems);

      state.currentPage = Math.max(1, Math.min(state.currentPage, totalPages));

      const start = totalItems === 0 ? 0 : ((state.currentPage - 1) * state.pageSize) + 1;
      const end = Math.min(state.currentPage * state.pageSize, totalItems);
      info.textContent = totalItems === 0
        ? "No users available for this client."
        : `Showing ${start}-${end} of ${totalItems} users.`;

      controls.innerHTML = "";

      const makeButton = (label, page, disabled = false, active = false) => {
        const btn = document.createElement("button");
        btn.type = "button";
        btn.className = `page-btn${active ? " active" : ""}`;
        btn.textContent = label;
        btn.disabled = disabled;
        btn.addEventListener("click", () => {
          state.currentPage = page;
          renderTable();
        });
        return btn;
      };

      controls.appendChild(makeButton("Prev", state.currentPage - 1, state.currentPage === 1));

      const maxButtons = 5;
      let startPage = Math.max(1, state.currentPage - Math.floor(maxButtons / 2));
      let endPage = Math.min(totalPages, startPage + maxButtons - 1);
      startPage = Math.max(1, endPage - maxButtons + 1);

      if (startPage > 1) {
        controls.appendChild(makeButton("1", 1, false, state.currentPage === 1));
        if (startPage > 2) {
          const dots = document.createElement("span");
          dots.className = "pagination-info";
          dots.textContent = "...";
          dots.style.alignSelf = "center";
          controls.appendChild(dots);
        }
      }

      for (let page = startPage; page <= endPage; page++) {
        if (page !== 1 && page !== totalPages) {
          controls.appendChild(makeButton(String(page), page, false, page === state.currentPage));
        }
      }

      if (endPage < totalPages) {
        if (endPage < totalPages - 1) {
          const dots = document.createElement("span");
          dots.className = "pagination-info";
          dots.textContent = "...";
          dots.style.alignSelf = "center";
          controls.appendChild(dots);
        }
        controls.appendChild(makeButton(String(totalPages), totalPages, false, state.currentPage === totalPages));
      }

      controls.appendChild(makeButton("Next", state.currentPage + 1, state.currentPage === totalPages));
    }

    function renderTable() {
      const tbody = document.querySelector("#usersTable tbody");
      const filteredUsers = getFilteredUsers();
      const totalItems = filteredUsers.length;
      const totalPages = getTotalPages(totalItems);

      if (state.currentPage > totalPages) {
        state.currentPage = totalPages;
      }

      tbody.innerHTML = "";
      document.getElementById("userCountTag").textContent = `${totalItems} user${totalItems === 1 ? "" : "s"}`;

      if (totalItems === 0) {
        tbody.innerHTML = `<tr><td colspan="2" class="empty">No users found for this client.</td></tr>`;
        renderPagination(0);
        return;
      }

      const startIndex = (state.currentPage - 1) * state.pageSize;
      const pageUsers = filteredUsers.slice(startIndex, startIndex + state.pageSize);

      pageUsers.forEach(user => {
        const row = document.createElement("tr");
        row.innerHTML = `<td>${escapeHtml(user.username ?? "")}</td><td><span class="tag">${escapeHtml(user.status ?? "")}</span></td>`;
        tbody.appendChild(row);
      });

      renderPagination(totalItems);
    }

    async function loadUsers() {
      try {
        const res = await fetch("http://localhost/farm/sunfra/login/farm_users_json.php");
        const data = await res.json();

        if (data.status === "success" && Array.isArray(data.users)) {
          state.users = data.users;
          state.currentPage = 1;
          renderTable();
        } else {
          document.getElementById("userCountTag").textContent = "0 users";
          document.querySelector("#usersTable tbody").innerHTML = `<tr><td colspan="2" class="empty">Failed to fetch users.</td></tr>`;
          document.getElementById("paginationInfo").textContent = "No data loaded yet.";
          document.getElementById("paginationControls").innerHTML = "";
        }
      } catch (err) {
        document.getElementById("userCountTag").textContent = "0 users";
        document.querySelector("#usersTable tbody").innerHTML = `<tr><td colspan="2" class="empty">Error fetching user data.</td></tr>`;
        document.getElementById("paginationInfo").textContent = "No data loaded yet.";
        document.getElementById("paginationControls").innerHTML = "";
      }
    }

    function escapeHtml(value) {
      return String(value)
        .replaceAll("&", "&amp;")
        .replaceAll("<", "&lt;")
        .replaceAll(">", "&gt;")
        .replaceAll('"', "&quot;")
        .replaceAll("'", "&#039;");
    }

    loadUsers();
  </script>
</body>
</html>
