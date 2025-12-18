<?php
require_once "../../config/db.php";
require_once "../../utils/helpers.php";
require_once "../../utils/auth.php";

$auth = requireAuth();
requireAdmin($auth);

$stmt = $pdo->query("SELECT r.*, u.username as reporter_username FROM reports r LEFT JOIN users u ON u.id = r.reporter_id ORDER BY r.created_at DESC");
$reports = $stmt->fetchAll();

sendJSON(['status'=>'success','reports'=>$reports]);
