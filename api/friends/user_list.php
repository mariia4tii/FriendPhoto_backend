<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once "../../config/db.php";
require_once "../../utils/helpers.php";
require_once "../../utils/auth.php";

$auth = requireAuth();
if (!$auth) {
    sendJSON(['status' => 'error', 'message' => 'Неавторизован'], 401);
}

$user_id = $auth['id'];

try {
    $stmt = $pdo->prepare("
        SELECT DISTINCT 
            u.id,
            u.username,
            u.avatar,
            u.is_private,
            MAX(f.status) as status,
            MAX(f.created_at) as friendship_date
        FROM friends f
        JOIN users u ON (
            (f.user_id = ? AND u.id = f.friend_id) OR
            (f.friend_id = ? AND u.id = f.user_id)
        )
        WHERE (f.user_id = ? OR f.friend_id = ?)
        AND f.status = 'accepted'
        GROUP BY u.id, u.username, u.avatar, u.is_private
        ORDER BY friendship_date DESC
    ");
    
    $stmt->execute([$user_id, $user_id, $user_id, $user_id]);
    $friends = $stmt->fetchAll();
    
    $formattedFriends = array_map(function($friend) {
        return [
            'id' => $friend['id'],
            'username' => $friend['username'],
            'avatar' => $friend['avatar'],
            'is_private' => $friend['is_private'],
            'status' => $friend['status'],
            'friendship_date' => $friend['friendship_date']
        ];
    }, $friends);
    
    sendJSON([
        'status' => 'success',
        'friends' => $formattedFriends,
        'count' => count($formattedFriends)
    ]);
    
} catch (Exception $e) {
    error_log("Friends user_list error: " . $e->getMessage());
    sendJSON([
        'status' => 'error',
        'message' => 'Ошибка получения списка друзей'
    ]);
}
?>
