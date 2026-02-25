<?php
header("Content-Type: application/json");
require "config.php";

if (!isset($_GET['token'])) {
    echo json_encode(["status" => "invalid"]);
    exit;
}

$token = trim($_GET['token']);

$stmt = $pdo->prepare("
    SELECT id FROM users 
    WHERE reset_token = ?
    AND reset_expires >= ?
    AND reset_used = 0
");

$stmt->execute([$token, time()]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if ($user) {
    echo json_encode(["status" => "valid"]);
} else {
    echo json_encode(["status" => "invalid"]);
}