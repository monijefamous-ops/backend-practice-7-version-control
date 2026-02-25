<?php
session_start();
header("Content-Type: application/json");
require "config.php";
require "middleware.php";

verifyToken();

$userId = $_SESSION['user_id'];

$first_name = $_POST['first_name'] ?? '';
$last_name = $_POST['last_name'] ?? '';
$middle_name = $_POST['middle_name'] ?? '';
$email = $_POST['email'] ?? '';
$phone = $_POST['phone'] ?? '';
$age = $_POST['age'] ?? null;
$sex = $_POST['sex'] ?? '';

// Handle image upload
$imagePath = null;
if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
    $uploadDir = 'uploads/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }
    
    $extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
    $filename = 'profile_' . $userId . '_' . time() . '.' . $extension;
    $targetPath = $uploadDir . $filename;
    
    if (move_uploaded_file($_FILES['image']['tmp_name'], $targetPath)) {
        $imagePath = $targetPath;
    }
}

// Update user
$sql = "UPDATE users SET first_name = ?, last_name = ?, middle_name = ?, email = ?, phone = ?, age = ?, sex = ?";
$params = [$first_name, $last_name, $middle_name, $email, $phone, $age, $sex];

if ($imagePath) {
    $sql .= ", image = ?";
    $params[] = $imagePath;
}

$sql .= " WHERE id = ?";
$params[] = $userId;

$stmt = $pdo->prepare($sql);
$success = $stmt->execute($params);

if ($success) {
    echo json_encode(["status" => "success", "message" => "Profile updated successfully"]);
} else {
    echo json_encode(["status" => "error", "message" => "Failed to update profile"]);
}
?>