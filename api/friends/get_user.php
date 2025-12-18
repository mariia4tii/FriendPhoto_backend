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
$userId = $_GET['user_id'] ?? 0;

if (!$userId) sendJSON(['status'=>'error','message'=>'Не указан ID пользователя'], 400);

$stmt = $pdo->prepare("
    SELECT 
        id, 
        username, 
        avatar, 
        is_private,
        created_at as registration_date,
        (SELECT COUNT(*) FROM friends WHERE (user_id = u.id OR friend_id = u.id) AND status = 'accepted') as friends_count,
        (SELECT COUNT(*) FROM photos WHERE user_id = u.id) as photos_count
    FROM users u 
    WHERE id = ?
");
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user) sendJSON(['status'=>'error','message'=>'Пользователь не найден'], 404);

sendJSON(['status'=>'success','user'=>$user]);