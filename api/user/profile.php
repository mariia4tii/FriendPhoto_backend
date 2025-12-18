<?php

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Access-Control-Allow-Credentials: true");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}
require_once "../../config/db.php";
require_once "../../utils/helpers.php";
require_once "../../utils/auth.php";

$auth = requireAuth(); 
$user_id = $auth['id'];

$stmt = $pdo->prepare("
    SELECT 
        u.id, 
        u.username, 
        u.avatar, 
        u.role, 
        u.is_private, 
        u.created_at,
        (SELECT COUNT(*) FROM friends WHERE (user_id = u.id) AND status = 'accepted') as friends_count,
        (SELECT COUNT(*) FROM photos WHERE user_id = u.id) as photos_count
    FROM users u 
    WHERE u.id = ?
");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    sendJSON(['status'=>'error','message'=>'Пользователь не найден'], 404);
}

sendJSON([
    'status'=>'success',
    'user'=>$user
]);