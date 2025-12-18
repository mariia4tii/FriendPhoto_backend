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
$targetId = $_GET['target_id'] ?? 0;

if (!$targetId) sendJSON(['status'=>'error','message'=>'Не указан ID пользователя'], 400);

$stmt = $pdo->prepare("
    SELECT id 
    FROM friends 
    WHERE ((user_id = ? AND friend_id = ?) OR (user_id = ? AND friend_id = ?)) 
    AND status = 'accepted'
");
$stmt->execute([$auth['id'], $targetId, $targetId, $auth['id']]);
$isFriend = $stmt->fetch() ? true : false;

sendJSON(['status'=>'success','is_friend'=>$isFriend]);