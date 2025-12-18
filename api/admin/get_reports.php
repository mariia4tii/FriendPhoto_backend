<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: *");
header("Access-Control-Allow-Headers: *");
header("Content-Type: application/json");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once "../../config/db.php";
require_once "../../utils/helpers.php";
require_once "../../utils/auth.php";

$admin = requireAdminAuth();

$stmt = $pdo->prepare("SELECT 
            r.*,
            u.username as reporter_username
        FROM reports r
        LEFT JOIN users u ON r.reporter_id = u.id
        ORDER BY r.created_at DESC");
$stmt->execute();
$reports = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT status, COUNT(*) as count FROM reports GROUP BY status");
$stmt->execute();
$statsRows = $stmt->fetchAll();

$stats = ['pending' => 0, 'reviewed' => 0, 'dismissed' => 0];
foreach ($statsRows as $row) {
    $stats[$row['status']] = (int)$row['count'];
}

sendJSON([
    'status' => 'success',
    'reports' => $reports,
    'stats' => array_merge($stats, ['total' => count($reports)])
]);
?>