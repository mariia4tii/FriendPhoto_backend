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

$data = getJsonInput();
$reportId = intval($data['report_id'] ?? 0);

if (!$reportId) {
    sendJSON(['status' => 'error', 'message' => 'Не указан ID жалобы'], 400);
}


$stmt = $pdo->prepare("DELETE FROM reports WHERE id = ?");
$stmt->execute([$reportId]);


if ($stmt->rowCount() > 0) {
    $logStmt = $pdo->prepare("INSERT INTO admin_logs (admin_id, report_id, action_type, details, created_at) VALUES (?, ?, 'delete_report', 'Жалоба удалена', NOW())");
    $logStmt->execute([$admin['id'], $reportId]);
    
    sendJSON(['status' => 'success', 'message' => 'Жалоба удалена']);
} else {
    sendJSON(['status' => 'error', 'message' => 'Жалоба не найдена'], 404);
}
?>

