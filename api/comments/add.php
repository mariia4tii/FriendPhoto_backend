<?php

header("Access-Control-Allow-Origin: *"); 
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once "../../config/db.php";
require_once "../../utils/helpers.php";
require_once "../../utils/auth.php";

$auth = requireAuth();
$data = getJsonInput();
$photo_id = isset($data['photo_id']) ? (int)$data['photo_id'] : 0;
$text = trim($data['text'] ?? '');

if (!$photo_id || $text === '') sendJSON(['status'=>'error','message'=>'Неверные данные'], 400);



$stmt = $pdo->prepare("INSERT INTO comments (user_id, photo_id, text, created_at) VALUES (?, ?, ?, NOW())");
$stmt->execute([$auth['id'], $photo_id, $text]);
$comment_id = (int)$pdo->lastInsertId();

$stmt = $pdo->prepare("SELECT user_id FROM photos WHERE id = ?");
$stmt->execute([$photo_id]);
$owner = $stmt->fetchColumn();
if ($owner && $owner != $auth['id']) {
    $msg = "Новый комментарий от {$auth['username']}";
    $stmt = $pdo->prepare("INSERT INTO notifications (user_id, type, message, created_at, is_read) VALUES (?, 'comment', ?, NOW(), 0)");
    $stmt->execute([$owner, $msg]);
}

sendJSON(['status'=>'success','comment_id'=>$comment_id]);
