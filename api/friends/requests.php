<?php
header("Access-Control-Allow-Origin: http://localhost:8081");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Access-Control-Allow-Credentials: true");
header("Content-Type: application/json");


if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}
require_once "../../config/db.php";
require_once "../../utils/helpers.php";
require_once "../../utils/auth.php";

$auth = requireAuth();

$stmt = $pdo->prepare("
    SELECT f.*, u.username, u.avatar 
    FROM friends f 
    JOIN users u ON f.user_id = u.id 
    WHERE f.friend_id = ? AND f.status = 'pending'
    ORDER BY f.created_at DESC
");
$stmt->execute([$auth['id']]);
$requests = $stmt->fetchAll();

$formattedRequests = array_map(function($request) {
    return [
        'id' => $request['id'],
        'user_id' => $request['user_id'],
        'username' => $request['username'],
        'avatar' => $request['avatar'],
        'status' => $request['status'],
        'created_at' => $request['created_at']
    ];
}, $requests);

sendJSON(['status' => 'success', 'requests' => $formattedRequests]);