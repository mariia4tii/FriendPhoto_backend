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
$data = getJsonInput();

$type = $data['type'] ?? ''; 
$targetId = $data['target_id'] ?? 0;
$text = $data['text'] ?? '';

if (!in_array($type, ['photo','comment','user']) || !$targetId || !$text) {
    sendJSON(['status'=>'error','message'=>'Неверные данные'], 400);
}

switch($type) {
    case 'photo':
        $table = 'photos';
        $column = 'id';
        break;
    case 'comment':
        $table = 'comments';
        $column = 'id';
        break;
    case 'user':
        $table = 'users';
        $column = 'id';
        break;
    default:
        sendJSON(['status'=>'error','message'=>'Неверный тип'], 400);
}

$stmt = $pdo->prepare("SELECT id FROM $table WHERE $column = ?");
$stmt->execute([$targetId]);
if (!$stmt->fetch()) {
    sendJSON(['status'=>'error','message'=>'Цель не найдена'], 404);
}

$stmt = $pdo->prepare("INSERT INTO reports (reporter_id, type, target_id, message, status, created_at) VALUES (?, ?, ?, ?, 'pending', NOW())");
$stmt->execute([$auth['id'], $type, $targetId, $text]);

sendJSON(['status'=>'success','message'=>'Жалоба отправлена']);