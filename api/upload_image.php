<?php
session_start();
header("Content-Type: application/json");
require "config.php";
require "middleware.php";

verifyToken();

$userId = $_SESSION['user_id'];

if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(["status" => "error", "message" => "No image uploaded"]);
    exit;
}

$uploadDir = 'uploads/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

$extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
$filename = 'profile_' . $userId . '_' . time() . '.' . $extension;
$targetPath = $uploadDir . $filename;

if (move_uploaded_file($_FILES['image']['tmp_name'], $targetPath)) {
    // Update user image
    $stmt = $pdo->prepare("UPDATE users SET image = ? WHERE id = ?");
    $stmt->execute([$targetPath, $userId]);
    
    echo json_encode(["status" => "success", "image" => $targetPath]);
} else {
    echo json_encode(["status" => "error", "message" => "Failed to upload image"]);
}
?>