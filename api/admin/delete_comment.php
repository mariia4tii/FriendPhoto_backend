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
$commentId = intval($data['comment_id'] ?? 0);
$reason = $data['reason'] ?? '';

if (!$commentId) {
    sendJSON(['status' => 'error', 'message' => 'Не указан ID комментария'], 400);
}

$stmt = $pdo->prepare("DELETE FROM comments WHERE id = ?");
if ($stmt->execute([$commentId])) {

    $updateStmt = $pdo->prepare("UPDATE reports SET status = 'reviewed' WHERE target_id = ? AND type = 'comment'");
    $updateStmt->execute([$commentId]);
    
    $logStmt = $pdo->prepare("INSERT INTO admin_logs (admin_id, report_id, action_type, details, created_at) VALUES (?, (SELECT id FROM reports WHERE target_id = ? AND type = 'comment' LIMIT 1), 'delete_comment', ?, NOW())");
    $logStmt->execute([$admin['id'], $commentId, $reason]);
    
    sendJSON(['status' => 'success', 'message' => 'Комментарий удален']);
} else {
    sendJSON(['status' => 'error', 'message' => 'Ошибка удаления'], 500);
}
?>