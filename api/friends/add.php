<?php

require_once __DIR__ . "/../../config/db.php";
require_once __DIR__ . "/../../utils/helpers.php";
require_once __DIR__ . "/../../utils/auth.php";

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Authorization, Content-Type");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Content-Type: application/json; charset=utf-8");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

try {
    $auth = requireAuth();
    $data = getJsonInput();
    $friend_id = isset($data['friend_id']) ? (int)$data['friend_id'] : 0;

    if (!$friend_id || $friend_id === $auth['id']) {
        sendJSON(['status'=>'error','message'=>'Неверный friend_id'], 400);
    }

    $stmt = $pdo->prepare("SELECT id, status, user_id, friend_id FROM friends WHERE (user_id=? AND friend_id=?) OR (user_id=? AND friend_id=?)");
    $stmt->execute([$auth['id'], $friend_id, $friend_id, $auth['id']]);
    $exists = $stmt->fetch();

    if ($exists) {
        if ($exists['status'] === 'accepted') {
            sendJSON(['status'=>'error','message'=>'Вы уже в друзьях'], 400);
        }
        if ($exists['status'] === 'pending') {
            sendJSON(['status'=>'error','message'=>'Заявка уже отправлена или ожидает ответа'], 400);
        }
    }

    $stmt = $pdo->prepare("INSERT INTO friends (user_id, friend_id, status, created_at) VALUES (?, ?, 'pending', NOW())");
    $stmt->execute([$auth['id'], $friend_id]);

    $stmt = $pdo->prepare("INSERT INTO notifications (user_id, type, message, created_at, is_read) VALUES (?, 'friend_request', ?, NOW(), 0)");
    $msg = "Пользователь {$auth['username']} отправил вам заявку в друзья";
    $stmt->execute([$friend_id, $msg]);

    sendJSON(['status'=>'success','message'=>'Заявка отправлена']);

} catch (Exception $e) {
    sendJSON(['status'=>'error','message'=>'Ошибка сервера: ' . $e->getMessage()], 500);
}