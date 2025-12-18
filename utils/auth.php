<?php
require_once __DIR__ . "/../config/jwt.php";
require_once __DIR__ . "/helpers.php";

function base64UrlEncode($data) {
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function base64UrlDecode($data) {
    $remainder = strlen($data) % 4;
    if ($remainder) $data .= str_repeat('=', 4 - $remainder);
    return base64_decode(strtr($data, '-_', '+/'));
}

function createJWT($user) {
    global $JWT_SECRET, $JWT_EXPIRE;
    $header = base64UrlEncode(json_encode(['alg'=>'HS256','typ'=>'JWT']));
    $payloadArr = [
        'id' => (int)$user['id'],
        'username' => $user['username'],
        'role' => $user['role'],
        'exp' => time() + $JWT_EXPIRE
    ];
    $payload = base64UrlEncode(json_encode($payloadArr));
    $signature = hash_hmac('sha256', "$header.$payload", $JWT_SECRET, true);
    $signature = base64UrlEncode($signature);
    return "$header.$payload.$signature";
}

function verifyJWT($token) {
    global $JWT_SECRET;
    
    if (!$token) {
        return null;
    }
    
    $parts = explode('.', $token);
    if (count($parts) !== 3) {
        return null;
    }
    
    list($headerB64, $payloadB64, $sigB64) = $parts;
    
    $calcSig = base64UrlEncode(hash_hmac('sha256', $headerB64 . '.' . $payloadB64, $JWT_SECRET, true));
    if (!hash_equals($calcSig, $sigB64)) {
        return null;
    }
    
    $payloadJson = base64UrlDecode($payloadB64);
    $payload = json_decode($payloadJson, true);
    
    if (!$payload || !isset($payload['id']) || !isset($payload['username']) || !isset($payload['role'])) {
        return null;
    }
    
    if (isset($payload['exp']) && $payload['exp'] < time()) {
        return null;
    }
    
    return $payload;
}

function requireAuth() {
    $token = getBearerToken();
    
    if (!$token) {
        return null;
    }
    
    $payload = verifyJWT($token);
    
    if (!$payload) {
        return null;
    }
    
    require_once __DIR__ . "/../config/db.php";
    
    global $pdo; 
    
    try {
        $stmt = $pdo->prepare("SELECT id, username, role FROM users WHERE id = ?");
        $stmt->execute([$payload['id']]);
        $user = $stmt->fetch();
        
        if (!$user) {
            return null;
        }
        
        return $user;
    } catch (PDOException $e) {
        error_log("Database error in requireAuth: " . $e->getMessage());
        return null;
    }
}

function requireAdmin($user) {
    if (!$user || !isset($user['role']) || $user['role'] !== 'admin') {
        sendJSON(['status'=>'error','message'=>'Недостаточно прав'], 403);
        exit;
    }
}

function requireAdminAuth() {
    $user = requireAuth();
    
    if (!$user) {
        sendJSON(['status'=>'error','message'=>'Неавторизован'], 401);
        exit;
    }
    
    if ($user['role'] !== 'admin') {
        sendJSON(['status'=>'error','message'=>'Доступ только для администраторов'], 403);
        exit;
    }
    
    return $user;
}

function optionalAuth() {
    return requireAuth();
}

function legacyRequireAuth() {
    return null;
}
?>