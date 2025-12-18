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
$photoId = $_GET['photo_id'] ?? 0;

if (!$photoId) sendJSON(['status'=>'error','message'=>'Не указан ID фото'], 400);


$stmt = $pdo->prepare("
    SELECT p.*, u.is_private 
    FROM photos p 
    JOIN users u ON p.user_id = u.id 
    WHERE p.id = ?
");
$stmt->execute([$photoId]);
$photo = $stmt->fetch();

if (!$photo) sendJSON(['status'=>'error','message'=>'Фото не найдено'], 404);


if ($photo['is_private']) {
    $stmt = $pdo->prepare("
        SELECT id 
        FROM friends 
        WHERE ((user_id = ? AND friend_id = ?) OR (user_id = ? AND friend_id = ?)) 
        AND status = 'accepted'
    ");
    $stmt->execute([$auth['id'], $photo['user_id'], $photo['user_id'], $auth['id']]);
    $hasAccess = $stmt->fetch() ? true : false;
} else {
    $hasAccess = true;
}

sendJSON(['status'=>'success','has_access'=>$hasAccess]);