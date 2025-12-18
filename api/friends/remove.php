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
$friendId = isset($data['friend_id']) ? (int)$data['friend_id'] : 0;

if (!$friendId) {
    sendJSON(['status' => 'error', 'message' => 'Не указан ID друга'], 400);
}

$stmt = $pdo->prepare("
    DELETE FROM friends 
    WHERE ((user_id = ? AND friend_id = ?) OR (user_id = ? AND friend_id = ?))
    AND status = 'accepted'
");
$stmt->execute([$auth['id'], $friendId, $friendId, $auth['id']]);

if ($stmt->rowCount() > 0) {
    sendJSON(['status' => 'success', 'message' => 'Друг удален']);
} else {
    sendJSON(['status' => 'error', 'message' => 'Дружба не найдена'], 404);
}
?>




