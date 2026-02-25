<?php
header("Content-Type: application/json");
require "config.php";

$data = json_decode(file_get_contents("php://input"), true);

if (!isset($data['token']) || !isset($data['new_password'])) {
    echo json_encode(["status" => "error"]);
    exit;
}

$token = $data['token'];
$newPassword = password_hash($data['new_password'], PASSWORD_DEFAULT);

// Check token
$stmt = $pdo->prepare("
    SELECT id FROM users 
    WHERE reset_token = ?
    AND reset_expires >= ?
    AND reset_used = 0
");

$stmt->execute([$token, time()]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    echo json_encode(["status" => "invalid_or_expired"]);
    exit;
}

// Update password + invalidate token
$update = $pdo->prepare("
    UPDATE users 
    SET password = ?,
        reset_token = NULL,
        reset_expires = NULL,
        reset_used = 1
    WHERE id = ?
");

$update->execute([$newPassword, $user['id']]);

echo json_encode(["status" => "success"]);