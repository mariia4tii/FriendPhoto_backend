<?php
require_once "../../config/db.php";
require_once "../../utils/helpers.php";
require_once "../../utils/auth.php";

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Content-Type: application/json");

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJSON(['status' => 'error', 'message' => 'Метод не разрешен'], 405);
    exit();
}

try {
    $auth = requireAuth();
    $userId = $auth['id'];
    
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);
    
    error_log("Mark read request from user ID: $userId");
    error_log("Request data: " . print_r($data, true));
    
    if (!$data || !isset($data['notification_id'])) {
        sendJSON(['status' => 'error', 'message' => 'Не указан ID уведомления'], 400);
        exit();
    }
    
    $notificationId = (int)$data['notification_id'];
    
    if ($notificationId <= 0) {
        sendJSON(['status' => 'error', 'message' => 'Неверный ID уведомления'], 400);
        exit();
    }
    
    $stmt = $pdo->prepare("
        SELECT id, is_read 
        FROM notifications 
        WHERE id = ? AND user_id = ?
    ");
    $stmt->execute([$notificationId, $userId]);
    $notification = $stmt->fetch();
    
    if (!$notification) {
        sendJSON([
            'status' => 'error', 
            'message' => 'Уведомление не найдено или у вас нет к нему доступа'
        ], 404);
        exit();
    }
    
    if ($notification['is_read'] == 1) {
        sendJSON([
            'status' => 'success',
            'message' => 'Уведомление уже было прочитано',
            'notification_id' => $notificationId,
            'already_read' => true
        ]);
        exit();
    }
    
    $stmt = $pdo->prepare("
        UPDATE notifications 
        SET is_read = 1, 
            read_at = CURRENT_TIMESTAMP 
        WHERE id = ?
    ");
    $stmt->execute([$notificationId]);
    
    sendJSON([
        'status' => 'success',
        'message' => 'Уведомление успешно отмечено как прочитанное',
        'notification_id' => $notificationId,
        'user_id' => $userId
    ]);
    
} catch (Exception $e) {
    error_log("Error in mark_read.php: " . $e->getMessage());
    sendJSON([
        'status' => 'error',
        'message' => 'Внутренняя ошибка сервера'
    ], 500);
}