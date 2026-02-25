<?php
session_start();
header("Content-Type: application/json");
require "config.php";
require "middleware.php";

verifyToken();

$classId = isset($_GET['class_id']) ? (int)$_GET['class_id'] : 0;

if (!$classId) {
    echo json_encode(["status" => "error", "message" => "Class ID required"]);
    exit;
}

// Get class info
$stmt = $pdo->prepare("SELECT c.*, d.name as department_name FROM classes c LEFT JOIN departments d ON c.department_id = d.id WHERE c.id = ?");
$stmt->execute([$classId]);
$class = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$class) {
    echo json_encode(["status" => "error", "message" => "Class not found"]);
    exit;
}

// Get students
$stmt = $pdo->prepare("
    SELECT u.*
    FROM users u
    JOIN user_academic ua ON u.id = ua.user_id
    WHERE ua.class_id = ? AND u.role = 'student'
    ORDER BY u.first_name, u.last_name
");
$stmt->execute([$classId]);
$students = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode([
    "status" => "success",
    "class_name" => $class['name'],
    "department_name" => $class['department_name'],
    "students" => $students
]);
?>