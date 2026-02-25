<?php
session_start();
header("Content-Type: application/json");
require "config.php";
require "middleware.php";

verifyToken();

$stmt = $pdo->prepare("
    SELECT u.*, ua.department_id, ua.class_id, d.name as department, c.name as class
    FROM users u
    LEFT JOIN user_academic ua ON u.id = ua.user_id
    LEFT JOIN departments d ON ua.department_id = d.id
    LEFT JOIN classes c ON ua.class_id = c.id
    WHERE u.id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

echo json_encode([
    "status" => "success",
    "user" => $user
]);
?>