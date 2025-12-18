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
$status = $data['status'] ?? '';
$reason = $data['reason'] ?? '';

if (!$reportId || !in_array($status, ['pending', 'reviewed', 'dismissed'])) {
    sendJSON(['status' => 'error', 'message' => 'Неверные данные'], 400);
}

$stmt = $pdo->prepare("UPDATE reports SET status = ? WHERE id = ?");
$stmt->execute([$status, $reportId]);

if ($stmt->rowCount() > 0) {

    if ($reason) {
        $logStmt = $pdo->prepare("INSERT INTO admin_logs (admin_id, report_id, action_type, details, created_at) VALUES (?, ?, ?, ?, NOW())");
        $logStmt->execute([$admin['id'], $reportId, 'update_status', $reason]);
    }
    sendJSON(['status' => 'success', 'message' => 'Статус обновлен']);
} else {

    $checkStmt = $pdo->prepare("SELECT status FROM reports WHERE id = ?");
    $checkStmt->execute([$reportId]);
    $currentStatus = $checkStmt->fetchColumn();
    
    if ($currentStatus === $status) {
        sendJSON(['status' => 'success', 'message' => 'Статус уже установлен']);
    } else {
        sendJSON(['status' => 'error', 'message' => 'Жалоба не найдена или не удалось обновить'], 404);
    }
}
?>
