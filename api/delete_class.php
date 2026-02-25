<?php
session_start();
header("Content-Type: application/json");
require "config.php";
require "middleware.php";

verifyToken();

// Only admin can delete classes
if ($_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(["status" => "error", "message" => "Unauthorized"]);
    exit;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$id) {
    echo json_encode(["status" => "error", "message" => "Class ID required"]);
    exit;
}

// Check if class has users
$stmt = $pdo->prepare("SELECT COUNT(*) FROM user_academic WHERE class_id = ?");
$stmt->execute([$id]);
if ($stmt->fetchColumn() > 0) {
    echo json_encode(["status" => "error", "message" => "Cannot delete class with assigned students"]);
    exit;
}

// Check if class has lecturer assignments
$stmt = $pdo->prepare("SELECT COUNT(*) FROM lecturer_assignments WHERE class_id = ?");
$stmt->execute([$id]);
if ($stmt->fetchColumn() > 0) {
    echo json_encode(["status" => "error", "message" => "Cannot delete class with assigned lecturers"]);
    exit;
}

$stmt = $pdo->prepare("DELETE FROM classes WHERE id = ?");
$success = $stmt->execute([$id]);

if ($success) {
    echo json_encode(["status" => "success", "message" => "Class deleted successfully"]);
} else {
    echo json_encode(["status" => "error", "message" => "Failed to delete class"]);
}
?>