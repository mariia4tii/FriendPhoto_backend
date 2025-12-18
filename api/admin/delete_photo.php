<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: *");
header("Access-Control-Allow-Headers: *");
header("Content-Type: application/json");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once "../../config/db.php";
require_once "../../utils/helpers.php";
require_once "../../utils/auth.php";

$admin = requireAdminAuth();

$data = getJsonInput();
$photoId = intval($data['photo_id'] ?? 0);
$reason = $data['reason'] ?? '';

if (!$photoId) {
    sendJSON(['status' => 'error', 'message' => 'Не указан ID фото'], 400);
}

$stmt = $pdo->prepare("SELECT filename FROM photos WHERE id = ?");
$stmt->execute([$photoId]);
$photo = $stmt->fetch();

if (!$photo) {
    sendJSON(['status' => 'error', 'message' => 'Фото не найдено'], 404);
}

$filename = $photo['filename'];

$deleteStmt = $pdo->prepare("DELETE FROM photos WHERE id = ?");
if ($deleteStmt->execute([$photoId])) {
    $filePath = __DIR__ . '/../../uploads/photos/' . $filename;
    if (file_exists($filePath)) {
        unlink($filePath);
    }

    $commentsStmt = $pdo->prepare("DELETE FROM comments WHERE photo_id = ?");
    $commentsStmt->execute([$photoId]);
    
    $reportsStmt = $pdo->prepare("UPDATE reports SET status = 'reviewed' WHERE target_id = ? AND type = 'photo'");
    $reportsStmt->execute([$photoId]);

    $logStmt = $pdo->prepare("INSERT INTO admin_logs (admin_id, report_id, action_type, details, created_at) VALUES (?, (SELECT id FROM reports WHERE target_id = ? AND type = 'photo' LIMIT 1), 'delete_photo', ?, NOW())");
    $logStmt->execute([$admin['id'], $photoId, $reason]);
    
    sendJSON(['status' => 'success', 'message' => 'Фото удалено']);
} else {
    sendJSON(['status' => 'error', 'message' => 'Ошибка удаления'], 500);
}
?>