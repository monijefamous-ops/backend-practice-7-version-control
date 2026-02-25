<?php
session_start();
header("Content-Type: application/json");
require "config.php";
require "middleware.php";

verifyToken();

$userId = $_SESSION['user_id'];
$role = $_SESSION['role'];

// Get user info
$stmt = $pdo->prepare("
    SELECT u.*, ua.department_id, ua.class_id, d.name as department, c.name as class
    FROM users u
    LEFT JOIN user_academic ua ON u.id = ua.user_id
    LEFT JOIN departments d ON ua.department_id = d.id
    LEFT JOIN classes c ON ua.class_id = c.id
    WHERE u.id = ?
");
$stmt->execute([$userId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Get statistics based on role
$stats = [];

// Total users
$stmt = $pdo->query("SELECT COUNT(*) as count FROM users");
$stats['total_users'] = $stmt->fetchColumn();

// Total lecturers
$stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE role = 'lecturer'");
$stats['total_lecturers'] = $stmt->fetchColumn();

// Total students
$stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE role = 'student'");
$stats['total_students'] = $stmt->fetchColumn();

// Total departments
$stmt = $pdo->query("SELECT COUNT(*) as count FROM departments");
$stats['total_departments'] = $stmt->fetchColumn();

// Total classes
$stmt = $pdo->query("SELECT COUNT(*) as count FROM classes");
$stats['total_classes'] = $stmt->fetchColumn();

// Recent activities (you can implement this based on your needs)
$recent_activities = [];

echo json_encode([
    "status" => "success",
    "user" => $user,
    "stats" => $stats,
    "recent_activities" => $recent_activities
]);
?>