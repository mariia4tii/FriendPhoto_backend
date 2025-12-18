<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Content-Type: application/json");

require_once "../../config/db.php";
require_once "../../utils/helpers.php";
require_once "../../utils/auth.php";

$auth = requireAuth();

if ($auth['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Доступ только для администраторов']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$reportId = isset($input['report_id']) ? intval($input['report_id']) : 0;
$action = isset($input['action']) ? $input['action'] : '';
$targetId = isset($input['target_id']) ? intval($input['target_id']) : 0;
$targetType = isset($input['target_type']) ? $input['target_type'] : '';
$reason = isset($input['reason']) ? trim($input['reason']) : '';

if (!$reportId || !$action || !$targetId || !$targetType) {
    echo json_encode(['status' => 'error', 'message' => 'Неверные данные']);
    exit;
}

$response = ['status' => 'success', 'message' => 'Действие выполнено'];

try {
    switch($action) {
        case 'delete_photo':
            if ($targetType !== 'photo') {
                throw new Exception('Неверный тип цели для удаления фото');
            }
            
            $stmt = $conn->prepare("DELETE FROM photos WHERE id = ?");
            $stmt->bind_param("i", $targetId);
            if (!$stmt->execute()) {
                throw new Exception('Не удалось удалить фото');
            }
            $stmt->close();
            
            $response['message'] = 'Фото удалено';
            break;
            
        case 'delete_comment':
            if ($targetType !== 'comment') {
                throw new Exception('Неверный тип цели для удаления комментария');
            }
            
            $stmt = $conn->prepare("DELETE FROM comments WHERE id = ?");
            $stmt->bind_param("i", $targetId);
            if (!$stmt->execute()) {
                throw new Exception('Не удалось удалить комментарий');
            }
            $stmt->close();
            
            $response['message'] = 'Комментарий удален';
            break;
            
        case 'warn_user':
            $userId = 0;
            if ($targetType === 'photo') {
                $stmt = $conn->prepare("SELECT user_id FROM photos WHERE id = ?");
                $stmt->bind_param("i", $targetId);
                $stmt->execute();
                $result = $stmt->get_result();
                if ($row = $result->fetch_assoc()) {
                    $userId = $row['user_id'];
                }
                $stmt->close();
            } elseif ($targetType === 'comment') {
                $stmt = $conn->prepare("SELECT user_id FROM comments WHERE id = ?");
                $stmt->bind_param("i", $targetId);
                $stmt->execute();
                $result = $stmt->get_result();
                if ($row = $result->fetch_assoc()) {
                    $userId = $row['user_id'];
                }
                $stmt->close();
            }
            
            if ($userId) {
                $notification = "Администратор вынес предупреждение. Причина: $reason";
                $notifyStmt = $conn->prepare("INSERT INTO notifications (user_id, type, message, created_at) VALUES (?, 'admin_warning', ?, NOW())");
                $notifyStmt->bind_param("is", $userId, $notification);
                $notifyStmt->execute();
                $notifyStmt->close();
            }
            
            $response['message'] = 'Предупреждение отправлено';
            break;
            
        default:
            throw new Exception('Неизвестное действие');
    }
    
    $updateStmt = $conn->prepare("UPDATE reports SET status = 'reviewed' WHERE id = ?");
    $updateStmt->bind_param("i", $reportId);
    $updateStmt->execute();
    $updateStmt->close();

    $adminId = $auth['id'];
    $logStmt = $conn->prepare("INSERT INTO admin_logs (admin_id, report_id, action_type, details, created_at) VALUES (?, ?, ?, ?, NOW())");
    $logStmt->bind_param("iiss", $adminId, $reportId, $action, $reason);
    $logStmt->execute();
    $logStmt->close();
    
} catch (Exception $e) {
    $response = ['status' => 'error', 'message' => $e->getMessage()];
}

$conn->close();
echo json_encode($response);
?>