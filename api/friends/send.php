<?php
header("Access-Control-Allow-Origin: http://localhost:8081");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Access-Control-Allow-Credentials: true");
header("Content-Type: application/json");

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}
require_once "../../config/db.php";
require_once "../../utils/helpers.php";
require_once "../../utils/auth.php";

$auth = requireAuth();

$input = json_decode(file_get_contents('php://input'), true);
$friendId = $input['friend_id'] ?? null;

if (!$friendId) {
    sendJSON(['status' => 'error', 'message' => 'Не указан ID друга']);
}

if ($friendId == $auth['id']) {
    sendJSON(['status' => 'error', 'message' => 'Нельзя отправить заявку самому себе']);
}

try {
    $stmt = $pdo->prepare("SELECT * FROM friends WHERE user_id = ? AND friend_id = ?");
    $stmt->execute([$auth['id'], $friendId]);
    $existing = $stmt->fetch();
    
    if ($existing) {
        sendJSON(['status' => 'error', 'message' => 'Заявка уже отправлена']);
    }
    
    $stmt = $pdo->prepare("INSERT INTO friends (user_id, friend_id, status) VALUES (?, ?, 'pending')");
    $stmt->execute([$auth['id'], $friendId]);
    
    $stmt = $pdo->prepare("SELECT username FROM users WHERE id = ?");
    $stmt->execute([$auth['id']]);
    $user = $stmt->fetch();
    
    $stmt = $pdo->prepare("INSERT INTO notifications (user_id, type, message) VALUES (?, 'friend_request', ?)");
    $message = "Пользователь {$user['username']} отправил вам заявку в друзья";
    $stmt->execute([$friendId, $message]);
    
    sendJSON(['status' => 'success', 'message' => 'Заявка отправлена']);
    
} catch (Exception $e) {
    sendJSON(['status' => 'error', 'message' => $e->getMessage()]);
}