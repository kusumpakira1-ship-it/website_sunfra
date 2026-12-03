<?php
/**
 * WhatsApp & System Alerts API
 * Path: api/alerts.php
 * Powered by MySQL database: u632391467_kusumpakira
 */
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/../config.php';

$pdo = getDbConnection();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 20;
    $stmt = $pdo->prepare("SELECT * FROM sunfra_water_alerts ORDER BY created_at DESC LIMIT :limit");
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    $alerts = $stmt->fetchAll();

    echo json_encode([
        'status' => 'success',
        'count' => count($alerts),
        'alerts' => $alerts
    ]);
} elseif ($method === 'DELETE') {
    $pdo->exec("DELETE FROM sunfra_water_alerts");
    echo json_encode([
        'status' => 'success',
        'message' => 'All alerts cleared successfully'
    ]);
} else {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
}
