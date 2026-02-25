<?php
session_start();
header("Content-Type: application/json");
require "config.php";
require "middleware.php";

verifyToken();

// Only admin can update classes
if ($_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(["status" => "error", "message" => "Unauthorized"]);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);

$id = (int)($data['id'] ?? 0);
$name = trim($data['name'] ?? '');
$code = trim($data['code'] ?? '');
$department_id = (int)($data['department_id'] ?? 0);
$level = (int)($data['level'] ?? 0);
$description = trim($data['description'] ?? '');

if (!$id || empty($name) || empty($code) || !$department_id) {
    echo json_encode(["status" => "error", "message" => "Invalid data"]);
    exit;
}

// Check if class exists
$stmt = $pdo->prepare("SELECT id FROM classes WHERE id = ?");
$stmt->execute([$id]);
if (!$stmt->fetch()) {
    echo json_encode(["status" => "error", "message" => "Class not found"]);
    exit;
}

// Check for duplicate name in same department
$stmt = $pdo->prepare("SELECT id FROM classes WHERE name = ? AND department_id = ? AND id != ?");
$stmt->execute([$name, $department_id, $id]);
if ($stmt->fetch()) {
    echo json_encode(["status" => "error", "message" => "Class with this name already exists in the department"]);
    exit;
}

// Check for duplicate code
$stmt = $pdo->prepare("SELECT id FROM classes WHERE code = ? AND id != ?");
$stmt->execute([$code, $id]);
if ($stmt->fetch()) {
    echo json_encode(["status" => "error", "message" => "Class code already exists"]);
    exit;
}

$stmt = $pdo->prepare("UPDATE classes SET name = ?, code = ?, department_id = ?, level = ?, description = ? WHERE id = ?");
$success = $stmt->execute([$name, $code, $department_id, $level, $description, $id]);

if ($success) {
    echo json_encode(["status" => "success", "message" => "Class updated successfully"]);
} else {
    echo json_encode(["status" => "error", "message" => "Failed to update class"]);
}
?>