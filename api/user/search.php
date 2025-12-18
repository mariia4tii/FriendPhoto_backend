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
    $query = trim($_GET['q'] ?? '');

    if (strlen($query) < 2) {
        sendJSON(['status'=>'error','message'=>'Введите минимум 2 символа'], 400);
    }

    $stmt = $pdo->prepare("
        SELECT id, username, avatar, is_private 
        FROM users 
        WHERE username LIKE ? AND id != ?
        LIMIT 20
    ");
    $searchTerm = "%{$query}%";
    $stmt->execute([$searchTerm, $auth['id']]);
    $users = $stmt->fetchAll();

    foreach ($users as &$user) {
        $stmt = $pdo->prepare("
            SELECT status FROM friends 
            WHERE (user_id = ? AND friend_id = ?) 
               OR (user_id = ? AND friend_id = ?)
        ");
        $stmt->execute([$auth['id'], $user['id'], $user['id'], $auth['id']]);
        $friendStatus = $stmt->fetch();
        
        $user['friend_status'] = $friendStatus ? $friendStatus['status'] : 'none';
    }

    sendJSON(['status'=>'success','users'=>$users]);

} catch (Exception $e) {
    sendJSON(['status'=>'error','message'=>'Ошибка сервера: ' . $e->getMessage()], 500);
}