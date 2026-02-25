<?php
session_start();
header("Content-Type: application/json");
require "config.php";
require "middleware.php";

verifyToken();

// Only admin can add departments
if ($_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(["status" => "error", "message" => "Unauthorized"]);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);

$name = trim($data['name'] ?? '');
$code = trim($data['code'] ?? '');
$description = trim($data['description'] ?? '');

if (empty($name) || empty($code)) {
    echo json_encode(["status" => "error", "message" => "Name and code are required"]);
    exit;
}

// Check if department already exists
$stmt = $pdo->prepare("SELECT id FROM departments WHERE name = ? OR code = ?");
$stmt->execute([$name, $code]);
if ($stmt->fetch()) {
    echo json_encode(["status" => "error", "message" => "Department with this name or code already exists"]);
    exit;
}

$stmt = $pdo->prepare("INSERT INTO departments (name, code, description) VALUES (?, ?, ?)");
$success = $stmt->execute([$name, $code, $description]);

if ($success) {
    echo json_encode([
        "status" => "success",
        "message" => "Department added successfully",
        "id" => $pdo->lastInsertId()
    ]);
} else {
    echo json_encode(["status" => "error", "message" => "Failed to add department"]);
}
?>