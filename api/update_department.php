<?php
session_start();
header("Content-Type: application/json");
require "config.php";
require "middleware.php";

verifyToken();

// Only admin can update departments
if ($_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(["status" => "error", "message" => "Unauthorized"]);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);

$id = (int)($data['id'] ?? 0);
$name = trim($data['name'] ?? '');
$code = trim($data['code'] ?? '');
$description = trim($data['description'] ?? '');

if (!$id || empty($name) || empty($code)) {
    echo json_encode(["status" => "error", "message" => "Invalid data"]);
    exit;
}

// Check if department exists
$stmt = $pdo->prepare("SELECT id FROM departments WHERE id = ?");
$stmt->execute([$id]);
if (!$stmt->fetch()) {
    echo json_encode(["status" => "error", "message" => "Department not found"]);
    exit;
}

// Check for duplicate name/code
$stmt = $pdo->prepare("SELECT id FROM departments WHERE (name = ? OR code = ?) AND id != ?");
$stmt->execute([$name, $code, $id]);
if ($stmt->fetch()) {
    echo json_encode(["status" => "error", "message" => "Department with this name or code already exists"]);
    exit;
}

$stmt = $pdo->prepare("UPDATE departments SET name = ?, code = ?, description = ? WHERE id = ?");
$success = $stmt->execute([$name, $code, $description, $id]);

if ($success) {
    echo json_encode(["status" => "success", "message" => "Department updated successfully"]);
} else {
    echo json_encode(["status" => "error", "message" => "Failed to update department"]);
}
?>