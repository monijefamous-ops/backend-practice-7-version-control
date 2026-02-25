<?php
session_start();
header("Content-Type: application/json");
require "config.php";
require "middleware.php";

verifyToken();

$departmentId = isset($_GET['department_id']) ? (int)$_GET['department_id'] : 0;

if (!$departmentId) {
    echo json_encode(["status" => "error", "message" => "Department ID required"]);
    exit;
}

// Get department info
$stmt = $pdo->prepare("SELECT * FROM departments WHERE id = ?");
$stmt->execute([$departmentId]);
$department = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$department) {
    echo json_encode(["status" => "error", "message" => "Department not found"]);
    exit;
}

// Get classes
$stmt = $pdo->prepare("
    SELECT c.*, 
           (SELECT COUNT(*) FROM user_academic ua WHERE ua.class_id = c.id) as student_count
    FROM classes c
    WHERE c.department_id = ?
    ORDER BY c.level, c.name
");
$stmt->execute([$departmentId]);
$classes = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode([
    "status" => "success",
    "department_name" => $department['name'],
    "classes" => $classes
]);
?>