<?php
// /api/check_access.php
require_once "../config/db.php";
require_once "../utils/helpers.php";
require_once "../utils/auth.php";

$profile_id = $_GET['profile_id'] ?? null;
if (!$profile_id) sendJSON(['status'=>'error','message'=>'Не указан profile_id']);

$viewer = null;
if (isset($_SERVER['HTTP_AUTHORIZATION'])) {
    $token = trim(str_replace("Bearer", "", $_SERVER['HTTP_AUTHORIZATION']));
    $viewer = verifyJWT($token);
}

$stmt = $pdo->prepare("SELECT is_private FROM users WHERE id=?");
$stmt->execute([$profile_id]);
$is_private = $stmt->fetchColumn();
if ($is_private === false) sendJSON(['status'=>'error','message'=>'Профиль не найден']);

// Владелец
if ($viewer && $viewer['id'] == $profile_id) sendJSON(['status'=>'success','access'=>true]);

if ($is_private == 0) {
    sendJSON(['status'=>'success','access'=>true]);
} else {
    // проверяем дружбу
    if (!$viewer) sendJSON(['status'=>'success','access'=>false]);
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM friends WHERE ((user_id=? AND friend_id=?) OR (user_id=? AND friend_id=?)) AND status='accepted'");
    $stmt->execute([$profile_id, $viewer['id'], $viewer['id'], $profile_id]);
    $cnt = $stmt->fetchColumn();
    sendJSON(['status'=>'success','access'=>$cnt>0]);
}
