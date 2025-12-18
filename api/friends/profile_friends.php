<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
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

$viewer_id = $auth['id'];

if (!isset($_GET['user_id'])) {
    sendJSON(['status' => 'error', 'message' => 'Не указан user_id'], 400);
}

$user_id = (int)$_GET['user_id'];

try {
    $stmt = $pdo->prepare("SELECT is_private FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();

    if (!$user) {
        sendJSON(['status' => 'error', 'message' => 'Пользователь не найден'], 404);
    }

    if ($user['is_private']) {
        $stmt = $pdo->prepare("
            SELECT 1 FROM friends
            WHERE status = 'accepted'
            AND (
              (user_id = ? AND friend_id = ?) OR
              (user_id = ? AND friend_id = ?)
            )
        ");
        $stmt->execute([$viewer_id, $user_id, $user_id, $viewer_id]);

        if (!$stmt->fetch()) {
            sendJSON([
                'status' => 'error',
                'message' => 'Профиль закрыт'
            ], 403);
        }
    }

    $stmt = $pdo->prepare("
        SELECT DISTINCT 
            u.id,
            u.username,
            u.avatar,
            u.is_private,
            f.created_at AS friendship_date
        FROM friends f
        JOIN users u ON (
            (f.user_id = ? AND u.id = f.friend_id) OR
            (f.friend_id = ? AND u.id = f.user_id)
        )
        WHERE (f.user_id = ? OR f.friend_id = ?)
        AND f.status = 'accepted'
        ORDER BY friendship_date DESC
    ");

    $stmt->execute([$user_id, $user_id, $user_id, $user_id]);
    $friends = $stmt->fetchAll();

    sendJSON([
        'status' => 'success',
        'friends' => $friends,
        'count' => count($friends)
    ]);

} catch (Exception $e) {
    error_log("profile_friends error: " . $e->getMessage());
    sendJSON([
        'status' => 'error',
        'message' => 'Ошибка получения друзей'
    ]);
}
