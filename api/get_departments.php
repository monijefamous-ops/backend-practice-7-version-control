<?php
session_start();
header("Content-Type: application/json");
require "config.php";
require "middleware.php";

verifyToken();

$userId = $_SESSION['user_id'];
$role = $_SESSION['role'];

$query = "
    SELECT d.*, 
           (SELECT COUNT(*) FROM classes WHERE department_id = d.id) as class_count,
           (SELECT COUNT(*) FROM user_academic ua WHERE ua.department_id = d.id) as user_count
    FROM departments d
";

// Role-based filtering
if ($role === 'lecturer') {
    // Get departments assigned to lecturer
    $query .= " JOIN lecturer_assignments la ON la.department_id = d.id WHERE la.lecturer_id = $userId";
} elseif ($role === 'course_rep') {
    // Get course rep's department
    $query .= " JOIN user_academic ua ON ua.department_id = d.id WHERE ua.user_id = $userId";
}

$query .= " ORDER BY d.name";

$stmt = $pdo->query($query);
$departments = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode([
    "status" => "success",
    "data" => $departments
]);
?>