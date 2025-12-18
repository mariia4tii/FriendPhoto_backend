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
if (!$auth) {
    sendJSON(['status' => 'error', 'message' => 'Неавторизован'], 401);
}

$data = getJsonInput();
$commentId = isset($data['comment_id']) ? (int)$data['comment_id'] : 0;

if (!$commentId) {
    sendJSON(['status' => 'error', 'message' => 'Не указан ID комментария'], 400);
}


$stmt = $pdo->prepare("SELECT id, user_id FROM comments WHERE id = ?");
$stmt->execute([$commentId]);
$comment = $stmt->fetch();

if (!$comment) {
    sendJSON(['status' => 'error', 'message' => 'Комментарий не найден'], 404);
}


if ($comment['user_id'] != $auth['id'] && $auth['role'] !== 'admin') {
    sendJSON(['status' => 'error', 'message' => 'Нет прав на удаление'], 403);
}

$stmt = $pdo->prepare("DELETE FROM comments WHERE id = ?");
$stmt->execute([$commentId]);

sendJSON(['status' => 'success', 'message' => 'Комментарий удален']);
?>




