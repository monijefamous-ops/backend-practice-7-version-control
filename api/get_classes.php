<?php
session_start();
header("Content-Type: application/json");
require "config.php";
require "middleware.php";

verifyToken();

$userId = $_SESSION['user_id'];
$role = $_SESSION['role'];
$departmentId = isset($_GET['department_id']) ? (int)$_GET['department_id'] : 0;

$query = "
    SELECT 
        c.*,
        d.name as department_name,
        d.code as department_code,
        (SELECT COUNT(*) FROM user_academic ua WHERE ua.class_id = c.id) as student_count
    FROM classes c
    LEFT JOIN departments d ON c.department_id = d.id
    WHERE 1=1
";

if ($departmentId > 0) {
    $query .= " AND c.department_id = $departmentId";
}

// Role-based filtering
if ($role === 'lecturer') {
    // Get classes assigned to lecturer
    $query .= " AND c.id IN (SELECT class_id FROM lecturer_assignments WHERE lecturer_id = $userId)";
} elseif ($role === 'course_rep') {
    // Get course rep's class
    $query .= " AND c.id IN (SELECT class_id FROM user_academic WHERE user_id = $userId)";
}

$query .= " ORDER BY d.name, c.level, c.name";

$stmt = $pdo->query($query);
$classes = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode([
    "status" => "success",
    "data" => $classes
]);
?>