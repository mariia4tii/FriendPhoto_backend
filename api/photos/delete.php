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

$photo_id = isset($_GET['id']) ? (int)$_GET['id'] : (isset($_POST['id']) ? (int)$_POST['id'] : null);
if (!$photo_id) sendJSON(['status'=>'error','message'=>'Не указан id'], 400);

$stmt = $pdo->prepare("SELECT id, user_id, filename FROM photos WHERE id = ?");
$stmt->execute([$photo_id]);
$photo = $stmt->fetch();
if (!$photo) sendJSON(['status'=>'error','message'=>'Фото не найдено'], 404);


if ($photo['user_id'] != $auth['id'] && $auth['role'] !== 'admin') {
    sendJSON(['status'=>'error','message'=>'Нет прав на удаление'], 403);
}


$stmt = $pdo->prepare("DELETE FROM comments WHERE photo_id = ?");
$stmt->execute([$photo_id]);


$stmt = $pdo->prepare("UPDATE reports SET status = 'reviewed' WHERE target_id = ? AND type = 'photo'");
$stmt->execute([$photo_id]);


$stmt = $pdo->prepare("DELETE FROM photos WHERE id = ?");
$stmt->execute([$photo_id]);

$path = __DIR__ . '/../../uploads/photos/' . $photo['filename'];
if (file_exists($path)) {
    @unlink($path);
}

sendJSON(['status'=>'success','message'=>'Фото удалено']);
