<?php

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Credentials: true");

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}
require_once "../../config/db.php";
require_once "../../utils/helpers.php";

$photo_id = isset($_GET['photo_id']) ? (int)$_GET['photo_id'] : 0;
if (!$photo_id) sendJSON(['status'=>'error','message'=>'Не указан photo_id'], 400);

$stmt = $pdo->prepare("
  SELECT c.id, c.user_id, u.username, u.avatar, c.text, c.created_at
  FROM comments c
  JOIN users u ON u.id = c.user_id
  WHERE c.photo_id = ?
  ORDER BY c.created_at ASC
");
$stmt->execute([$photo_id]);
$comments = $stmt->fetchAll();

sendJSON(['status'=>'success','comments'=>$comments]);
