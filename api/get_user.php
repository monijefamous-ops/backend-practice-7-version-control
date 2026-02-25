<?php
session_start();
header("Content-Type: application/json");
require "config.php";
require "middleware.php";

verifyToken();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$id) {
    echo json_encode(["status" => "error", "message" => "User ID required"]);
    exit;
}

$stmt = $pdo->prepare("
    SELECT u.*, ua.department_id, ua.class_id, d.name as department, c.name as class
    FROM users u
    LEFT JOIN user_academic ua ON u.id = ua.user_id
    LEFT JOIN departments d ON ua.department_id = d.id
    LEFT JOIN classes c ON ua.class_id = c.id
    WHERE u.id = ?
");
$stmt->execute([$id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    echo json_encode(["status" => "error", "message" => "User not found"]);
    exit;
}

echo json_encode([
    "status" => "success",
    "user" => $user
]);
?>