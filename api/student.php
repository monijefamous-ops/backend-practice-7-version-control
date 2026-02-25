<?php
session_start();
header("Content-Type: application/json");

require "middleware.php";
require "config.php";

verifyToken();

$sessionDuration = 300; // 5 mins

// CHECK ACTIVE SESSION
if (isset($_SESSION['start_time']) && isset($_SESSION['student'])) {

    $elapsed = time() - $_SESSION['start_time'];

    if ($elapsed < $sessionDuration) {
        echo json_encode([
            "status"=>"active",
            "remaining_time"=>$sessionDuration - $elapsed,
            "data"=>$_SESSION['student']
        ]);
        exit;
    } else {
        unset($_SESSION['start_time']);
        unset($_SESSION['student']);
        echo json_encode([
            "status"=>"expired",
            "message"=>"Session expired."
        ]);
        exit;
    }
}

// REQUIRE SEARCH
if (!isset($_GET['reg_number'])) {
    echo json_encode(["status"=>"error","message"=>"Registration number required"]);
    exit;
}

$reg = $_GET['reg_number'];

$stmt = $pdo->prepare("
    SELECT 
        u.id,
        u.first_name,
        u.middle_name,
        u.last_name,
        u.reg_number,
        u.age,
        u.sex,
        u.email,
        u.phone,
        u.image,
        d.name AS department,
        c.name AS class
    FROM users u
    LEFT JOIN user_academic ua ON u.id = ua.user_id
    LEFT JOIN departments d ON ua.department_id = d.id
    LEFT JOIN classes c ON ua.class_id = c.id
    WHERE u.reg_number = ?
");

$stmt->execute([$reg]);
$student = $stmt->fetch(PDO::FETCH_ASSOC);

if ($student) {

    $_SESSION['start_time'] = time();
    $_SESSION['student'] = $student;

    echo json_encode([
        "status"=>"success",
        "remaining_time"=>$sessionDuration,
        "data"=>$student
    ]);
    exit;
}

echo json_encode(["status"=>"error","message"=>"Student not found"]);