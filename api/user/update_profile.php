<?php

require_once "../../config/db.php";
require_once "../../utils/auth.php";
require_once "../../utils/helpers.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    sendJSON(["status" => "error", "message" => "Метод не поддерживается"]);
}

$authUser = requireAuth();
$user_id = $authUser["id"];

$data = json_decode(file_get_contents("php://input"), true);
if (!$data) $data = $_POST;


if (isset($data["username"])) {
    $new_username = trim($data["username"]);
    if ($new_username !== "") {

        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
        $stmt->execute([$new_username, $user_id]);
        if ($stmt->fetch()) {
            sendJSON(['status' => 'error', 'message' => 'Это имя пользователя уже занято']);
        }
        
        $stmt = $pdo->prepare("UPDATE users SET username=? WHERE id=?");
        $stmt->execute([$new_username, $user_id]);
    }
}


if (isset($data["is_private"])) {
    $is_private = (int)$data["is_private"];
    $stmt = $pdo->prepare("UPDATE users SET is_private=? WHERE id=?");
    $stmt->execute([$is_private, $user_id]);
}

sendJSON([
    "status" => "success",
    "message" => "Профиль обновлён"
]);