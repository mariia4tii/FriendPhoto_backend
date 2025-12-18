<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Credentials: true");
header("Content-Type: application/json; charset=utf-8");

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once "../../config/db.php";
require_once "../../utils/helpers.php";
require_once "../../utils/auth.php";

$auth = requireAdminAuth();

try {

    $reportsQuery = "SELECT 
                        COUNT(*) as total,
                        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                        SUM(CASE WHEN status = 'reviewed' THEN 1 ELSE 0 END) as reviewed,
                        SUM(CASE WHEN status = 'dismissed' THEN 1 ELSE 0 END) as dismissed,
                        SUM(CASE WHEN DATE(created_at) = CURDATE() THEN 1 ELSE 0 END) as today,
                        SUM(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) THEN 1 ELSE 0 END) as last_7_days
                     FROM reports";
    
    $stmt = $pdo->query($reportsQuery);
    $reportsStats = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$reportsStats) {
        $reportsStats = [
            'total' => 0,
            'pending' => 0,
            'reviewed' => 0,
            'dismissed' => 0,
            'today' => 0,
            'last_7_days' => 0
        ];
    }

    $usersQuery = "SELECT 
                        COUNT(*) as total,
                        SUM(CASE WHEN role = 'admin' THEN 1 ELSE 0 END) as admins,
                        SUM(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) THEN 1 ELSE 0 END) as new_users_7_days
                   FROM users";
    
    $stmt = $pdo->query($usersQuery);
    $usersStats = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$usersStats) {
        $usersStats = [
            'total' => 0,
            'admins' => 0,
            'new_users_7_days' => 0
        ];
    }

    $photosQuery = "SELECT COUNT(*) as total_photos FROM photos";
    $stmt = $pdo->query($photosQuery);
    $photosStats = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$photosStats) {
        $photosStats = ['total_photos' => 0];
    }

    $commentsQuery = "SELECT COUNT(*) as total_comments FROM comments";
    $stmt = $pdo->query($commentsQuery);
    $commentsStats = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$commentsStats) {
        $commentsStats = ['total_comments' => 0];
    }

    $recentQuery = "SELECT 
                        r.*,
                        u.username as reporter_username
                     FROM reports r
                     LEFT JOIN users u ON r.reporter_id = u.id
                     ORDER BY r.created_at DESC
                     LIMIT 10";
    
    $stmt = $pdo->query($recentQuery);
    $recentReports = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (!$recentReports) {
        $recentReports = [];
    }

    $typeQuery = "SELECT type, COUNT(*) as count FROM reports GROUP BY type";
    $stmt = $pdo->query($typeQuery);
    $typeRows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $typeStats = [];
    foreach ($typeRows as $row) {
        $typeStats[$row['type']] = (int)$row['count'];
    }
    $response = [
        'status' => 'success',
        'stats' => [
            'reports' => [
                'total' => (int)($reportsStats['total'] ?? 0),
                'pending' => (int)($reportsStats['pending'] ?? 0),
                'reviewed' => (int)($reportsStats['reviewed'] ?? 0),
                'dismissed' => (int)($reportsStats['dismissed'] ?? 0),
                'today' => (int)($reportsStats['today'] ?? 0),
                'last_7_days' => (int)($reportsStats['last_7_days'] ?? 0),
                'by_type' => $typeStats
            ],
            'users' => [
                'total' => (int)($usersStats['total'] ?? 0),
                'admins' => (int)($usersStats['admins'] ?? 0),
                'new_users_7_days' => (int)($usersStats['new_users_7_days'] ?? 0)
            ],
            'content' => [
                'photos' => (int)($photosStats['total_photos'] ?? 0),
                'comments' => (int)($commentsStats['total_comments'] ?? 0)
            ],
            'recent_reports' => $recentReports
        ]
    ];

    echo json_encode($response, JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    error_log("Ошибка в get_stats.php: " . $e->getMessage());
    
    echo json_encode([
        'status' => 'error',
        'message' => 'Ошибка сервера при получении статистики: ' . $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
?>