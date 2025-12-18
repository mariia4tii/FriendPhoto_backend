<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Access-Control-Allow-Credentials: true");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}
require_once "../../config/db.php";
require_once "../../utils/helpers.php";
require_once "../../utils/auth.php";

$auth = requireAuth();

$uploadDir = '../../uploads/avatars/';
if (!file_exists($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

try {
    if (isset($_POST['remove_avatar']) && $_POST['remove_avatar'] == 'true') {
        $stmt = $pdo->prepare("SELECT avatar FROM users WHERE id = ?");
        $stmt->execute([$auth['id']]);
        $user = $stmt->fetch();
        
        if ($user['avatar'] && $user['avatar'] !== 'false') {
            $oldAvatar = '../../uploads/avatars/' . basename($user['avatar']);
            if (file_exists($oldAvatar)) {
                unlink($oldAvatar);
            }
        }
        
        $stmt = $pdo->prepare("UPDATE users SET avatar = NULL WHERE id = ?");
        $stmt->execute([$auth['id']]);
        
        sendJSON(['status' => 'success', 'message' => 'Аватар удален']);
        exit();
    }

    if (!isset($_FILES['avatar'])) {
        sendJSON(['status' => 'error', 'message' => 'Файл не загружен']);
    }

    $file = $_FILES['avatar'];
    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $maxSize = 5 * 1024 * 1024; 

    if (!in_array($file['type'], $allowedTypes)) {
        sendJSON(['status' => 'error', 'message' => 'Неверный формат файла']);
    }

    if ($file['size'] > $maxSize) {
        sendJSON(['status' => 'error', 'message' => 'Файл слишком большой. Максимум 5MB']);
    }

    $stmt = $pdo->prepare("SELECT avatar FROM users WHERE id = ?");
    $stmt->execute([$auth['id']]);
    $user = $stmt->fetch();
    
    if ($user['avatar'] && $user['avatar'] !== 'false') {
        $oldAvatar = '../../uploads/avatars/' . basename($user['avatar']);
        if (file_exists($oldAvatar)) {
            unlink($oldAvatar);
        }
    }

    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = 'avatar_' . $auth['id'] . '_' . time() . '.' . $extension;
    $filepath = $uploadDir . $filename;

    if (!move_uploaded_file($file['tmp_name'], $filepath)) {
        sendJSON(['status' => 'error', 'message' => 'Ошибка загрузки файла']);
    }

    $avatarUrl = '/uploads/avatars/' . $filename;
    $stmt = $pdo->prepare("UPDATE users SET avatar = ? WHERE id = ?");
    $stmt->execute([$avatarUrl, $auth['id']]);

    sendJSON([
        'status' => 'success',
        'message' => 'Аватар успешно обновлен',
        'avatar_url' => $avatarUrl
    ]);

} catch (Exception $e) {
    sendJSON(['status' => 'error', 'message' => $e->getMessage()]);
}