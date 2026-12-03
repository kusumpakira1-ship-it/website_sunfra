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
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("Location: ../login/login.php");
    exit;
}

date_default_timezone_set('Asia/Kolkata');

$conn = new mysqli("localhost", "sunfra_farms", "sunfra_farms", "sunfra_farms");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");

$client_id = isset($_SESSION['client_id']) ? (int) $_SESSION['client_id'] : 0;

$sql = "SELECT id, shead_name, description
        FROM shead_status
        WHERE client_id = ?";
$sql .= " ORDER BY id ASC";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    die('Query preparation failed.');
}

$stmt->bind_param('i', $client_id);

$stmt->execute();
$result = $stmt->get_result();
$sheads = [];
while ($row = $result->fetch_assoc()) {
    $sheads[] = $row;
}

$total = count($sheads);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Shead Status Cards</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg1: #07111f;
            --bg2: #0f1f3a;
            --card: rgba(255, 255, 255, 0.08);
            --card-border: rgba(255, 255, 255, 0.12);
            --text: #eaf2ff;
            --muted: rgba(234, 242, 255, 0.72);
            --accent: #6ae4ff;
            --accent-2: #8b7dff;
        }

        body {
            font-family: 'Inter', sans-serif;
            background:
                radial-gradient(circle at top left, rgba(106, 228, 255, 0.18), transparent 30%),
                radial-gradient(circle at top right, rgba(139, 125, 255, 0.18), transparent 28%),
                linear-gradient(160deg, var(--bg1), var(--bg2));
            min-height: 100vh;
            color: var(--text);
        }

        .hero {
            background: linear-gradient(135deg, rgba(255,255,255,0.10), rgba(255,255,255,0.04));
            border: 1px solid var(--card-border);
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.25);
            backdrop-filter: blur(18px);
            border-radius: 22px;
        }

        .glass-card {
            background: var(--card);
            border: 1px solid var(--card-border);
            box-shadow: 0 16px 40px rgba(0,0,0,0.18);
            backdrop-filter: blur(18px);
            border-radius: 18px;
            transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
            min-height: 120px;
        }

        .glass-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 24px 50px rgba(0,0,0,0.26);
            border-color: rgba(106, 228, 255, 0.35);
        }

        .shead-badge {
            width: 46px;
            height: 46px;
            border-radius: 14px;
            display: grid;
            place-items: center;
            background: linear-gradient(135deg, rgba(106, 228, 255, 0.25), rgba(139, 125, 255, 0.28));
            border: 1px solid rgba(255, 255, 255, 0.14);
            color: white;
            font-weight: 800;
        }

        .section-label {
            letter-spacing: 0.12em;
            text-transform: uppercase;
            color: var(--accent);
            font-size: 0.72rem;
            font-weight: 700;
        }

        .search-box {
            background: rgba(255,255,255,0.08);
            border: 1px solid var(--card-border);
            color: var(--text);
            border-radius: 16px;
        }

        .search-box::placeholder {
            color: rgba(234, 242, 255, 0.5);
        }

        .stats-pill {
            background: rgba(255,255,255,0.08);
            border: 1px solid var(--card-border);
            border-radius: 14px;
        }

        .empty-state {
            border: 1px dashed rgba(255,255,255,0.18);
            background: rgba(255,255,255,0.05);
            border-radius: 24px;
        }
    </style>
</head>
<body>
    <div class="container py-5">
        <div class="hero p-3 p-md-4 mb-4">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                <div>
                    <div class="section-label mb-2">Shead Status</div>
                </div>
                <div class="stats-pill px-4 py-3 text-center">
                    <div class="fw-bold fs-4"><?= (int) $total ?></div>
                    <div class="text-white-50 small">Total Sheads</div>
                </div>
            </div>
        </div>

        <?php if ($total > 0): ?>
            <div class="row g-4">
                <?php foreach ($sheads as $index => $shead): ?>
                    <div class="col-12 col-sm-6 col-lg-4 col-xl-3">
                        <div class="glass-card p-4 h-100">
                            <div class="d-flex align-items-center gap-3">
                                <div class="shead-badge">
                                    <?= str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) ?>
                                </div>
                                <h5 class="mb-0 fw-semibold text-truncate flex-grow-1">
                                    <?= htmlspecialchars($shead['shead_name']) ?>
                                </h5>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state text-center p-5">
                <h4 class="mb-2">No sheads found</h4>
                <p class="text-white-50 mb-0">No records are available for this account.</p>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
