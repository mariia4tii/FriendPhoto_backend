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

$reportId = intval($_GET['report_id'] ?? 0);

if (!$reportId) {
    sendJSON(['status' => 'error', 'message' => 'Не указан ID жалобы'], 400);
}

$stmt = $pdo->prepare("SELECT * FROM reports WHERE id = ?");
$stmt->execute([$reportId]);
$report = $stmt->fetch();

if (!$report) {
    sendJSON(['status' => 'error', 'message' => 'Жалоба не найдена'], 404);
}

$response = ['status' => 'success', 'type' => $report['type']];

if ($report['type'] === 'comment') {
    $stmt = $pdo->prepare("SELECT c.*, u.username 
                   FROM comments c 
                   LEFT JOIN users u ON c.user_id = u.id 
                   WHERE c.id = ?");
    $stmt->execute([$report['target_id']]);
    $comment = $stmt->fetch();
    
    if ($comment) {
        $response['comment'] = $comment;
        if (isset($comment['photo_id'])) {
            $photoStmt = $pdo->prepare("SELECT filename FROM photos WHERE id = ?");
            $photoStmt->execute([$comment['photo_id']]);
            $photo = $photoStmt->fetch();
            if ($photo) {
                $response['comment']['image_url'] = "/uploads/photos/" . $photo['filename'];
            }
        }
    }
    
} elseif ($report['type'] === 'photo') {
    $stmt = $pdo->prepare("SELECT p.*, u.username 
                 FROM photos p 
                 LEFT JOIN users u ON p.user_id = u.id 
                 WHERE p.id = ?");
    $stmt->execute([$report['target_id']]);
    $photo = $stmt->fetch();
    
    if ($photo) {
        $response['photo'] = $photo;
        $response['photo']['image_url'] = "/uploads/photos/" . $photo['filename'];
    }
} elseif ($report['type'] === 'user') {
    $stmt = $pdo->prepare("SELECT u.* 
                 FROM users u 
                 WHERE u.id = ?");
    $stmt->execute([$report['target_id']]);
    $user = $stmt->fetch();
    
    if ($user) {
        $response['user'] = $user;
    }
}

sendJSON($response);
?>