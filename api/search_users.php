<?php
session_start();
header("Content-Type: application/json");
require "config.php";
require "middleware.php";

verifyToken();

$query = isset($_GET['q']) ? trim($_GET['q']) : '';

if (empty($query)) {
    echo json_encode(["status" => "error", "message" => "Search query required"]);
    exit;
}

$searchTerm = "%$query%";

$stmt = $pdo->prepare("
    SELECT 
        u.id,
        u.first_name,
        u.middle_name,
        u.last_name,
        u.email,
        u.phone,
        u.role,
        u.reg_number,
        u.age,
        u.sex,
        u.image,
        d.name as department,
        c.name as class
    FROM users u
    LEFT JOIN user_academic ua ON u.id = ua.user_id
    LEFT JOIN departments d ON ua.department_id = d.id
    LEFT JOIN classes c ON ua.class_id = c.id
    WHERE 
        u.first_name LIKE ? OR
        u.last_name LIKE ? OR
        u.middle_name LIKE ? OR
        u.email LIKE ? OR
        u.phone LIKE ? OR
        u.reg_number LIKE ? OR
        CONCAT(u.first_name, ' ', u.last_name) LIKE ?
    ORDER BY 
        CASE 
            WHEN u.role = 'admin' THEN 1
            WHEN u.role = 'lecturer' THEN 2
            WHEN u.role = 'course_rep' THEN 3
            ELSE 4
        END,
        u.first_name
    LIMIT 50
");

$stmt->execute([$searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm]);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode([
    "status" => "success",
    "data" => $users
]);
?>