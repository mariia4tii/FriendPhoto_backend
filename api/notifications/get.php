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
require_once "../../utils/auth.php";

$auth = requireAuth();

try {
    $stmt = $pdo->prepare("
        SELECT n.*, 
               CASE 
                   WHEN n.type = 'friend_request' THEN 
                       (SELECT username FROM users u 
                        JOIN friends f ON f.user_id = u.id 
                        WHERE f.friend_id = n.user_id 
                        AND f.status = 'pending' 
                        ORDER BY f.created_at DESC LIMIT 1)
                   ELSE NULL 
               END as sender_username,
               CASE 
                   WHEN n.type = 'friend_request' THEN 
                       (SELECT user_id FROM friends f 
                        WHERE f.friend_id = n.user_id 
                        AND f.status = 'pending' 
                        ORDER BY f.created_at DESC LIMIT 1)
                   ELSE NULL 
               END as sender_id
        FROM notifications n 
        WHERE n.user_id = ? 
        ORDER BY n.created_at DESC
        LIMIT 100
    ");
    $stmt->execute([$auth['id']]);
    $notifications = $stmt->fetchAll();

    $formattedNotifications = [];
    foreach ($notifications as $notification) {
        $formatted = [
            'id' => $notification['id'],
            'type' => $notification['type'],
            'message' => $notification['message'],
            'is_read' => $notification['is_read'],
            'created_at' => $notification['created_at']
        ];
        
        if ($notification['type'] === 'friend_request' && $notification['sender_id']) {
            $formatted['data'] = json_encode([
                'sender_id' => $notification['sender_id'],
                'sender_username' => $notification['sender_username']
            ]);
            $formatted['friend_id'] = $notification['sender_id'];
        }
        
        $formattedNotifications[] = $formatted;
    }

    sendJSON([
        'status' => 'success',
        'notifications' => $formattedNotifications
    ]);

} catch (Exception $e) {
    sendJSON([
        'status' => 'error',
        'message' => $e->getMessage(),
        'notifications' => []
    ], 500);
}