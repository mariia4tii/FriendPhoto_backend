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

if (!$data) {
    sendJSON(['status' => 'error', 'message' => 'Нет данных'], 400);
}

$username = isset($data['username']) ? trim($data['username']) : null;
$isPrivate = isset($data['is_private']) ? (int)$data['is_private'] : null;

error_log("📝 Получены данные для обновления:");
error_log("📝 username: " . $username);
error_log("📝 is_private (raw): " . ($data['is_private'] ?? 'null'));
error_log("📝 is_private (int): " . $isPrivate);

try {
    if ($username) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
        $stmt->execute([$username, $auth['id']]);
        if ($stmt->fetch()) {
            sendJSON(['status' => 'error', 'message' => 'Это имя пользователя уже занято']);
        }
    }

    $updateFields = [];
    $params = [];

    if ($username) {
        $updateFields[] = "username = ?";
        $params[] = $username;
    }

    if ($isPrivate !== null) {
        $isPrivate = ($isPrivate == 1) ? 1 : 0;
        $updateFields[] = "is_private = ?";
        $params[] = $isPrivate;
    }

    if (empty($updateFields)) {
        sendJSON(['status' => 'error', 'message' => 'Нет данных для обновления']);
    }

    $params[] = $auth['id'];
    $sql = "UPDATE users SET " . implode(', ', $updateFields) . " WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    
    error_log("📝 SQL запрос: " . $sql);
    error_log("📝 Параметры: " . implode(', ', $params));
    
    $success = $stmt->execute($params);
    
    if (!$success) {
        error_log("❌ Ошибка выполнения запроса: " . implode(', ', $stmt->errorInfo()));
    }

    $stmt = $pdo->prepare("SELECT username, is_private FROM users WHERE id = ?");
    $stmt->execute([$auth['id']]);
    $updatedUser = $stmt->fetch();

    sendJSON([
        'status' => 'success',
        'message' => 'Профиль обновлен',
        'username' => $updatedUser['username'],
        'is_private' => (int)$updatedUser['is_private'],
        'updated_data' => [
            'username' => $username,
            'is_private' => $isPrivate
        ]
    ]);

} catch (Exception $e) {
    error_log("❌ Исключение: " . $e->getMessage());
    sendJSON(['status' => 'error', 'message' => $e->getMessage()]);
}