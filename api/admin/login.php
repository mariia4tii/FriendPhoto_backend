<?php
require_once "../../config/db.php";
require_once "../../utils/helpers.php";
require_once "../../utils/auth.php";

$data = getJsonInput();
$username = trim($data['username'] ?? '');
$password = $data['password'] ?? '';

if ($username === '' || $password === '') {
    sendJSON(['status'=>'error','message'=>'Заполните все поля'], 400);
}

$stmt = $pdo->prepare("SELECT id, username, password, role FROM users WHERE username = ?");
$stmt->execute([$username]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password'])) {
    sendJSON(['status'=>'error','message'=>'Неверный логин или пароль'], 401);
}

if ($user['role'] !== 'admin') {
    sendJSON(['status'=>'error','message'=>'Доступ только для администраторов'], 403);
}

$token = createJWT($user);

$adminData = [
    'id' => (int)$user['id'],
    'username' => $user['username'],
    'role' => $user['role'],
    'permissions' => ['manage_reports', 'manage_users', 'view_stats']
];

sendJSON([
    'status'=>'success',
    'token'=>$token, 
    'user' => $adminData,
    'admin_panel_url' => '/admin/index.html'
]);