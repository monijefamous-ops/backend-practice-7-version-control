<?php
session_start();
header("Content-Type: application/json");
require "config.php";
require "middleware.php";

verifyToken();

// Only admin can delete departments
if ($_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(["status" => "error", "message" => "Unauthorized"]);
    exit;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$id) {
    echo json_encode(["status" => "error", "message" => "Department ID required"]);
    exit;
}

// Check if department has classes
$stmt = $pdo->prepare("SELECT COUNT(*) FROM classes WHERE department_id = ?");
$stmt->execute([$id]);
if ($stmt->fetchColumn() > 0) {
    echo json_encode(["status" => "error", "message" => "Cannot delete department with existing classes"]);
    exit;
}

// Check if department has users
$stmt = $pdo->prepare("SELECT COUNT(*) FROM user_academic WHERE department_id = ?");
$stmt->execute([$id]);
if ($stmt->fetchColumn() > 0) {
    echo json_encode(["status" => "error", "message" => "Cannot delete department with assigned users"]);
    exit;
}

$stmt = $pdo->prepare("DELETE FROM departments WHERE id = ?");
$success = $stmt->execute([$id]);

if ($success) {
    echo json_encode(["status" => "success", "message" => "Department deleted successfully"]);
} else {
    echo json_encode(["status" => "error", "message" => "Failed to delete department"]);
}
?>