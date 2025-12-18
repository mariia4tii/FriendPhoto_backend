<?php

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Credentials: true");

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}
require_once "../../config/db.php";
require_once "../../utils/helpers.php";
require_once "../../utils/auth.php";

$auth = requireAuth();
$data = getJsonInput();

$friendId = $data['friend_id'] ?? ($data['from_user_id'] ?? 0);
$action = 'accept'; 

if (!$friendId) {
    sendJSON(['status'=>'error','message'=>'Не указан ID друга'], 400);
}

if ($friendId == $auth['id']) {
    sendJSON(['status'=>'error','message'=>'Неверный ID'], 400);
}

try {
    $stmt = $pdo->prepare("
        SELECT id 
        FROM friends 
        WHERE user_id = ? AND friend_id = ? AND status = 'pending'
    ");
    $stmt->execute([$friendId, $auth['id']]);
    $request = $stmt->fetch();

    if (!$request) {
        sendJSON(['status'=>'error','message'=>'Заявка не найдена или уже обработана'], 404);
    }

  
    $stmt = $pdo->prepare("
        UPDATE friends 
        SET status = 'accepted' 
        WHERE id = ?
    ");
    $stmt->execute([$request['id']]);


    $stmt = $pdo->prepare("
        SELECT id FROM friends 
        WHERE user_id = ? AND friend_id = ? AND status = 'accepted'
    ");
    $stmt->execute([$auth['id'], $friendId]);
    $reverseExists = $stmt->fetch();

    if (!$reverseExists) {
        $stmt = $pdo->prepare("
            INSERT INTO friends (user_id, friend_id, status, created_at) 
            VALUES (?, ?, 'accepted', NOW())
        ");
        $stmt->execute([$auth['id'], $friendId]);
    }


    $stmt = $pdo->prepare("
        SELECT username FROM users WHERE id = ?
    ");
    $stmt->execute([$friendId]);
    $sender = $stmt->fetch();

    if ($sender) {
        $stmt = $pdo->prepare("
            UPDATE notifications 
            SET is_read = 1 
            WHERE user_id = ? 
            AND type = 'friend_request' 
            AND message LIKE ?
        ");
        $searchTerm = "%" . $sender['username'] . "%";
        $stmt->execute([$auth['id'], $searchTerm]);
    }


    $stmt = $pdo->prepare("
        SELECT username FROM users WHERE id = ?
    ");
    $stmt->execute([$auth['id']]);
    $receiver = $stmt->fetch();

    if ($receiver) {
        $message = "Пользователь {$receiver['username']} принял вашу заявку в друзья";
        $stmt = $pdo->prepare("
            INSERT INTO notifications (user_id, type, message, created_at, is_read) 
            VALUES (?, 'friend_response', ?, NOW(), 0)
        ");
        $stmt->execute([$friendId, $message]);
    }

    sendJSON([
        'status' => 'success', 
        'message' => 'Заявка принята',
        'friend_id' => $friendId
    ]);

} catch (Exception $e) {
    sendJSON([
        'status' => 'error', 
        'message' => $e->getMessage()
    ], 500);
}