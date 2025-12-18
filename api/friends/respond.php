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
$data = getJsonInput();
$from_user_id = isset($data['from_user_id']) ? (int)$data['from_user_id'] : 0;
$action = $data['action'] ?? '';

if (!$from_user_id || !in_array($action, ['accept','decline'])) sendJSON(['status'=>'error','message'=>'Неверные данные'], 400);

$stmt = $pdo->prepare("SELECT id FROM friends WHERE user_id=? AND friend_id=? AND status='pending'");
$stmt->execute([$from_user_id, $auth['id']]);
$req = $stmt->fetch();

if (!$req) sendJSON(['status'=>'error','message'=>'Заявка не найдена'], 404);

$newStatus = ($action === 'accept') ? 'accepted' : 'declined';
$stmt = $pdo->prepare("UPDATE friends SET status=? WHERE id=?");
$stmt->execute([$newStatus, $req['id']]);

$msg = ($action === 'accept') ? "Ваша заявка принята" : "Ваша заявка отклонена";
$stmt = $pdo->prepare("INSERT INTO notifications (user_id, type, message, created_at, is_read) VALUES (?, 'friend_response', ?, NOW(), 0)");
$stmt->execute([$from_user_id, $msg]);

sendJSON(['status'=>'success','message'=>'Операция выполнена']);
