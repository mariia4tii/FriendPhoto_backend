<?php


function sendJSON($data, $code = 200) {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function getJsonInput() {
    $raw = file_get_contents("php://input");
    if (!$raw) return [];
    $json = json_decode($raw, true);
    return $json ?: [];
}

function getBearerToken() {
    if (isset($_SERVER['HTTP_AUTHORIZATION'])) {
        $h = trim($_SERVER['HTTP_AUTHORIZATION']);
        if (stripos($h, 'Bearer ') === 0) return trim(substr($h, 7));
    }
    if (function_exists('apache_request_headers')) {
        $headers = apache_request_headers();
        if (!empty($headers['Authorization'])) {
            $h = trim($headers['Authorization']);
            if (stripos($h, 'Bearer ') === 0) return trim(substr($h, 7));
        }
    }
    return null;
}