<?php
session_start();
header("Content-Type: application/json");
require "config.php";
require "middleware.php";

verifyToken();

$userId = $_SESSION['user_id'];
$role = $_SESSION['role'];

// Get current user's academic info
$stmt = $pdo->prepare("SELECT department_id, class_id FROM user_academic WHERE user_id = ?");
$stmt->execute([$userId]);
$userAcademic = $stmt->fetch(PDO::FETCH_ASSOC);

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
$offset = ($page - 1) * $limit;

// Filters
$filters = [];
$where = ["1=1"];

// Role-based filtering
if ($role === 'lecturer') {
    // Lecturer can only see course reps and students in their assigned departments/classes
    $where[] = "u.role IN ('course_rep', 'student')";
    
    // Get lecturer's assignments
    $stmt = $pdo->prepare("SELECT department_id, class_id FROM lecturer_assignments WHERE lecturer_id = ?");
    $stmt->execute([$userId]);
    $assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (!empty($assignments)) {
        $deptIds = array_column($assignments, 'department_id');
        $classIds = array_column($assignments, 'class_id');
        $where[] = "(ua.department_id IN (" . implode(',', $deptIds) . ") OR ua.class_id IN (" . implode(',', $classIds) . "))";
    }
} elseif ($role === 'course_rep') {
    // Course rep can only see students in their department/class
    $where[] = "u.role = 'student'";
    if ($userAcademic) {
        $where[] = "ua.department_id = " . $userAcademic['department_id'];
        $where[] = "ua.class_id = " . $userAcademic['class_id'];
    }
}

// Apply filters from request
if (!empty($_GET['role'])) {
    $where[] = "u.role = '" . $pdo->quote($_GET['role']) . "'";
}

if (!empty($_GET['department'])) {
    $where[] = "ua.department_id = " . (int)$_GET['department'];
}

if (!empty($_GET['class'])) {
    $where[] = "ua.class_id = " . (int)$_GET['class'];
}

if (!empty($_GET['sex'])) {
    $where[] = "u.sex = '" . $pdo->quote($_GET['sex']) . "'";
}

if (!empty($_GET['min_age']) && !empty($_GET['max_age'])) {
    $where[] = "u.age BETWEEN " . (int)$_GET['min_age'] . " AND " . (int)$_GET['max_age'];
}

$whereClause = implode(" AND ", $where);

// Get total count
$countQuery = "
    SELECT COUNT(DISTINCT u.id) as total
    FROM users u
    LEFT JOIN user_academic ua ON u.id = ua.user_id
    WHERE $whereClause
";
$stmt = $pdo->query($countQuery);
$total = $stmt->fetchColumn();
$totalPages = ceil($total / $limit);

// Get users
$query = "
    SELECT 
        u.id,
        u.first_name,
        u.middle_name,
        u.last_name,
        u.email,
        u.phone,
        u.role,
        u.age,
        u.sex,
        u.reg_number,
        u.image,
        u.created_at,
        ua.department_id,
        ua.class_id,
        d.name as department,
        c.name as class
    FROM users u
    LEFT JOIN user_academic ua ON u.id = ua.user_id
    LEFT JOIN departments d ON ua.department_id = d.id
    LEFT JOIN classes c ON ua.class_id = c.id
    WHERE $whereClause
    ORDER BY u.id DESC
    LIMIT $limit OFFSET $offset
";

$stmt = $pdo->query($query);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode([
    "status" => "success",
    "data" => $users,
    "pagination" => [
        "current_page" => $page,
        "total_pages" => $totalPages,
        "total" => $total,
        "limit" => $limit
    ]
]);
?>