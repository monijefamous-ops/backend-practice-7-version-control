<?php
session_start();
header("Content-Type: application/json");
require "config.php";
require "middleware.php";

verifyToken();

$currentUserId = $_SESSION['user_id'];
$currentRole = $_SESSION['role'];

$id = (int)($_POST['id'] ?? 0);
$first_name = $_POST['first_name'] ?? '';
$last_name = $_POST['last_name'] ?? '';
$middle_name = $_POST['middle_name'] ?? '';
$email = $_POST['email'] ?? '';
$phone = $_POST['phone'] ?? '';
$role = $_POST['role'] ?? '';
$reg_number = $_POST['reg_number'] ?? '';
$age = $_POST['age'] ?? null;
$sex = $_POST['sex'] ?? '';
$department_id = $_POST['department_id'] ?? null;
$class_id = $_POST['class_id'] ?? null;

if (!$id || empty($first_name) || empty($last_name) || empty($email)) {
    echo json_encode(["status" => "error", "message" => "Required fields missing"]);
    exit;
}

// Check permissions
if (!canManage($pdo, $currentUserId, $id)) {
    echo json_encode(["status" => "error", "message" => "Unauthorized to edit this user"]);
    exit;
}

// Get current user data
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$id]);
$targetUser = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$targetUser) {
    echo json_encode(["status" => "error", "message" => "User not found"]);
    exit;
}

// Check if email exists (excluding current user)
$stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
$stmt->execute([$email, $id]);
if ($stmt->fetch()) {
    echo json_encode(["status" => "error", "message" => "Email already exists"]);
    exit;
}

// Check if reg number exists (if provided and changed)
if (!empty($reg_number) && $reg_number !== $targetUser['reg_number']) {
    $stmt = $pdo->prepare("SELECT id FROM users WHERE reg_number = ? AND id != ?");
    $stmt->execute([$reg_number, $id]);
    if ($stmt->fetch()) {
        echo json_encode(["status" => "error", "message" => "Registration number already exists"]);
        exit;
    }
}

// Handle image upload
$imagePath = $targetUser['image'];
if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
    $uploadDir = 'uploads/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }
    
    $extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
    $filename = 'user_' . $id . '_' . time() . '.' . $extension;
    $targetPath = $uploadDir . $filename;
    
    if (move_uploaded_file($_FILES['image']['tmp_name'], $targetPath)) {
        $imagePath = $targetPath;
    }
}

// Start transaction
$pdo->beginTransaction();

try {
    // Update user
    $stmt = $pdo->prepare("
        UPDATE users 
        SET first_name = ?, last_name = ?, middle_name = ?, email = ?, phone = ?, role = ?, reg_number = ?, age = ?, sex = ?, image = ?
        WHERE id = ?
    ");
    $stmt->execute([$first_name, $last_name, $middle_name, $email, $phone, $role, $reg_number, $age, $sex, $imagePath, $id]);
    
    // Update academic info
    $stmt = $pdo->prepare("DELETE FROM user_academic WHERE user_id = ?");
    $stmt->execute([$id]);
    
    if ($department_id || $class_id) {
        $stmt = $pdo->prepare("INSERT INTO user_academic (user_id, department_id, class_id) VALUES (?, ?, ?)");
        $stmt->execute([$id, $department_id, $class_id]);
    }
    
    // Update lecturer assignments if role is lecturer
    if ($role === 'lecturer') {
        $stmt = $pdo->prepare("DELETE FROM lecturer_assignments WHERE lecturer_id = ?");
        $stmt->execute([$id]);
        
        if ($department_id && $class_id) {
            $stmt = $pdo->prepare("INSERT INTO lecturer_assignments (lecturer_id, department_id, class_id) VALUES (?, ?, ?)");
            $stmt->execute([$id, $department_id, $class_id]);
        }
    }
    
    $pdo->commit();
    
    echo json_encode(["status" => "success", "message" => "User updated successfully"]);
    
} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(["status" => "error", "message" => "Failed to update user: " . $e->getMessage()]);
}
?>