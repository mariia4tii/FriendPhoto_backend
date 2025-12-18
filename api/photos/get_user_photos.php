<?php

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Credentials: true");


if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit(0); 
}
require_once "../../config/db.php";
require_once "../../utils/helpers.php";
require_once "../../utils/auth.php";

$viewer = null;
$token = getBearerToken();
if ($token) $viewer = verifyJWT($token);

$profile_id = isset($_GET['user_id']) ? (int)$_GET['user_id'] : null;
if (!$profile_id) sendJSON(['status'=>'error','message'=>'Не указан user_id'], 400);

$stmt = $pdo->prepare("SELECT id, username, avatar, is_private FROM users WHERE id = ?");
$stmt->execute([$profile_id]);
$profile = $stmt->fetch();
if (!$profile) sendJSON(['status'=>'error','message'=>'Пользователь не найден'], 404);

$canView = false;

if ($profile['is_private'] == 0) {
    $canView = true;
}

elseif ($viewer && $viewer['id'] == $profile_id) {
    $canView = true;
}

else {
    if ($viewer) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM friends WHERE ((user_id=? AND friend_id=?) OR (user_id=? AND friend_id=?)) AND status='accepted'");
        $stmt->execute([$profile_id, $viewer['id'], $viewer['id'], $profile_id]);
        $cnt = (int)$stmt->fetchColumn();
        if ($cnt > 0) $canView = true;
    }
}

if (!$canView) sendJSON(['status'=>'error','message'=>'Профиль закрыт','photos'=>[]], 403);

$stmt = $pdo->prepare("
    SELECT 
        p.id, 
        p.filename, 
        p.description, 
        p.created_at,
        (SELECT COUNT(*) FROM comments WHERE photo_id = p.id) as comments_count
    FROM photos p 
    WHERE p.user_id = ? 
    ORDER BY p.created_at DESC
");
$stmt->execute([$profile_id]);
$photos = $stmt->fetchAll();

sendJSON(['status'=>'success','photos'=>$photos]);
