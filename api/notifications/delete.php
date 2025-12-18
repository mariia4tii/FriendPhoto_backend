<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Content-Type: application/json");

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once "../../config/db.php";
require_once "../../utils/helpers.php";
require_once "../../utils/auth.php";

$auth = requireAuth();
$data = getJsonInput();
$notificationId = $data['notification_id'] ?? 0;

if (!$notificationId) {
    sendJSON(['status'=>'error','message'=>'Не указан ID уведомления'], 400);
}

try {
    $stmt = $pdo->prepare("DELETE FROM notifications WHERE id = ? AND user_id = ?");
    $stmt->execute([$notificationId, $auth['id']]);
    
    sendJSON(['status'=>'success','message'=>'Уведомление удалено']);
} catch (Exception $e) {
    sendJSON(['status'=>'error','message'=>$e->getMessage()], 500);
}