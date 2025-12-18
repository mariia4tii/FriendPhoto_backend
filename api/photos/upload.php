<?php

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once "../../config/db.php";
require_once "../../utils/helpers.php";
require_once "../../utils/auth.php";

$auth = requireAuth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') sendJSON(['status'=>'error','message'=>'Метод не поддерживается'], 405);
if (!isset($_FILES['photo'])) sendJSON(['status'=>'error','message'=>'Файл не передан'], 400);

$file = $_FILES['photo'];
$description = $_POST['description'] ?? null;

$allowed = ['jpg','jpeg','png','webp'];
$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
if (!in_array($ext, $allowed)) sendJSON(['status'=>'error','message'=>'Недопустимый формат файла'], 400);
if ($file['error'] !== UPLOAD_ERR_OK) sendJSON(['status'=>'error','message'=>'Ошибка загрузки файла'], 400);

$uploadDir = __DIR__ . '/../../uploads/photos/';
if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

$filename = 'photo_' . $auth['id'] . '_' . time() . '.' . $ext;
$dest = $uploadDir . $filename;

if (!move_uploaded_file($file['tmp_name'], $dest)) sendJSON(['status'=>'error','message'=>'Не удалось сохранить файл'], 500);

$stmt = $pdo->prepare("INSERT INTO photos (user_id, filename, description, created_at) VALUES (?, ?, ?, NOW())");
$stmt->execute([$auth['id'], $filename, $description]);
$photo_id = (int)$pdo->lastInsertId();

sendJSON(['status'=>'success','photo_id'=>$photo_id,'filename'=>$filename]);
