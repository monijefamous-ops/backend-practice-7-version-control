<?php
session_start();
header("Content-Type: application/json");
require "config.php";
require "middleware.php";

verifyToken();

$currentUserId = $_SESSION['user_id'];
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$id) {
    echo json_encode(["status" => "error", "message" => "User ID required"]);
    exit;
}

// Cannot delete yourself
if ($id === $currentUserId) {
    echo json_encode(["status" => "error", "message" => "Cannot delete your own account"]);
    exit;
}

// Check permissions
if (!canManage($pdo, $currentUserId, $id)) {
    echo json_encode(["status" => "error", "message" => "Unauthorized to delete this user"]);
    exit;
}

// Check if user exists
$stmt = $pdo->prepare("SELECT id FROM users WHERE id = ?");
$stmt->execute([$id]);
if (!$stmt->fetch()) {
    echo json_encode(["status" => "error", "message" => "User not found"]);
    exit;
}

// Start transaction
$pdo->beginTransaction();

try {
    // Delete from user_academic
    $stmt = $pdo->prepare("DELETE FROM user_academic WHERE user_id = ?");
    $stmt->execute([$id]);
    
    // Delete from lecturer_assignments
    $stmt = $pdo->prepare("DELETE FROM lecturer_assignments WHERE lecturer_id = ?");
    $stmt->execute([$id]);
    
    // Delete user
    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
    $stmt->execute([$id]);
    
    $pdo->commit();
    
    echo json_encode(["status" => "success", "message" => "User deleted successfully"]);
    
} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(["status" => "error", "message" => "Failed to delete user: " . $e->getMessage()]);
}
?>