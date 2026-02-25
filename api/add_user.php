<?php
session_start();
header("Content-Type: application/json");
require "config.php";
require "middleware.php";

verifyToken();

$currentUserId = $_SESSION['user_id'];
$currentRole = $_SESSION['role'];

$first_name = $_POST['first_name'] ?? '';
$last_name = $_POST['last_name'] ?? '';
$middle_name = $_POST['middle_name'] ?? '';
$email = $_POST['email'] ?? '';
$phone = $_POST['phone'] ?? '';
$username = $_POST['username'] ?? '';
$password = $_POST['password'] ?? '';
$role = $_POST['role'] ?? '';
$reg_number = $_POST['reg_number'] ?? '';
$age = $_POST['age'] ?? null;
$sex = $_POST['sex'] ?? '';
$department_id = $_POST['department_id'] ?? null;
$class_id = $_POST['class_id'] ?? null;

// Validate required fields
if (empty($first_name) || empty($last_name) || empty($email) || empty($username) || empty($password) || empty($role)) {
    echo json_encode(["status" => "error", "message" => "Required fields missing"]);
    exit;
}

// Check permissions
if ($currentRole === 'lecturer' && !in_array($role, ['course_rep', 'student'])) {
    echo json_encode(["status" => "error", "message" => "Lecturers can only add course reps and students"]);
    exit;
}

if ($currentRole === 'course_rep' && $role !== 'student') {
    echo json_encode(["status" => "error", "message" => "Course reps can only add students"]);
    exit;
}

// Check if username exists
$stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
$stmt->execute([$username]);
if ($stmt->fetch()) {
    echo json_encode(["status" => "error", "message" => "Username already exists"]);
    exit;
}

// Check if email exists
$stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
$stmt->execute([$email]);
if ($stmt->fetch()) {
    echo json_encode(["status" => "error", "message" => "Email already exists"]);
    exit;
}

// Check if reg number exists (if provided)
if (!empty($reg_number)) {
    $stmt = $pdo->prepare("SELECT id FROM users WHERE reg_number = ?");
    $stmt->execute([$reg_number]);
    if ($stmt->fetch()) {
        echo json_encode(["status" => "error", "message" => "Registration number already exists"]);
        exit;
    }
}

// Hash password
$hashedPassword = password_hash($password, PASSWORD_DEFAULT);

// Handle image upload
$imagePath = 'images/default.png';
if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
    $uploadDir = 'uploads/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }
    
    $extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
    $filename = 'user_' . time() . '_' . uniqid() . '.' . $extension;
    $targetPath = $uploadDir . $filename;
    
    if (move_uploaded_file($_FILES['image']['tmp_name'], $targetPath)) {
        $imagePath = $targetPath;
    }
}

// Start transaction
$pdo->beginTransaction();

try {
    // Insert user
    $stmt = $pdo->prepare("
        INSERT INTO users (first_name, last_name, middle_name, email, phone, username, password, role, reg_number, age, sex, image) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([$first_name, $last_name, $middle_name, $email, $phone, $username, $hashedPassword, $role, $reg_number, $age, $sex, $imagePath]);
    
    $newUserId = $pdo->lastInsertId();
    
    // Insert academic info if provided
    if ($department_id || $class_id) {
        $stmt = $pdo->prepare("INSERT INTO user_academic (user_id, department_id, class_id) VALUES (?, ?, ?)");
        $stmt->execute([$newUserId, $department_id, $class_id]);
    }
    
    // If lecturer, add assignments if provided
    if ($role === 'lecturer' && $department_id && $class_id) {
        $stmt = $pdo->prepare("INSERT INTO lecturer_assignments (lecturer_id, department_id, class_id) VALUES (?, ?, ?)");
        $stmt->execute([$newUserId, $department_id, $class_id]);
    }
    
    $pdo->commit();
    
    echo json_encode(["status" => "success", "message" => "User added successfully", "id" => $newUserId]);
    
} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(["status" => "error", "message" => "Failed to add user: " . $e->getMessage()]);
}
?>