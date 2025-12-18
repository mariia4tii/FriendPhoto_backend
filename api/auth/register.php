<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");

    if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
        http_response_code(200);
        exit();
    }
require_once "../../config/db.php";
require_once "../../utils/helpers.php";

$data = getJsonInput();
$username = trim($data['username'] ?? '');
$password = $data['password'] ?? '';

if ($username === '' || $password === '') sendJSON(['status'=>'error','message'=>'Заполните все поля'], 400);

$stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
$stmt->execute([$username]);
if ($stmt->fetch()) sendJSON(['status'=>'error','message'=>'Имя пользователя занято'], 400);


$hash = password_hash($password, PASSWORD_BCRYPT);

$stmt = $pdo->prepare("INSERT INTO users (username, password, avatar, is_private, role, created_at) VALUES (?, ?, NULL, 0, 'user', NOW())");
$stmt->execute([$username, $hash]);

sendJSON(['status'=>'success','message'=>'Регистрация прошла успешно']);
