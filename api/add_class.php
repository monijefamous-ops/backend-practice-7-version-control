<?php
session_start();
header("Content-Type: application/json");
require "config.php";
require "middleware.php";

verifyToken();

// Only admin can add classes
if ($_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(["status" => "error", "message" => "Unauthorized"]);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);

$name = trim($data['name'] ?? '');
$code = trim($data['code'] ?? '');
$department_id = (int)($data['department_id'] ?? 0);
$level = (int)($data['level'] ?? 0);
$description = trim($data['description'] ?? '');

if (empty($name) || empty($code) || !$department_id) {
    echo json_encode(["status" => "error", "message" => "Name, code and department are required"]);
    exit;
}

// Check if class already exists in department
$stmt = $pdo->prepare("SELECT id FROM classes WHERE name = ? AND department_id = ?");
$stmt->execute([$name, $department_id]);
if ($stmt->fetch()) {
    echo json_encode(["status" => "error", "message" => "Class already exists in this department"]);
    exit;
}

// Check if code is unique
$stmt = $pdo->prepare("SELECT id FROM classes WHERE code = ?");
$stmt->execute([$code]);
if ($stmt->fetch()) {
    echo json_encode(["status" => "error", "message" => "Class code already exists"]);
    exit;
}

$stmt = $pdo->prepare("INSERT INTO classes (name, code, department_id, level, description) VALUES (?, ?, ?, ?, ?)");
$success = $stmt->execute([$name, $code, $department_id, $level, $description]);

if ($success) {
    echo json_encode([
        "status" => "success",
        "message" => "Class added successfully",
        "id" => $pdo->lastInsertId()
    ]);
} else {
    echo json_encode(["status" => "error", "message" => "Failed to add class"]);
}
?>