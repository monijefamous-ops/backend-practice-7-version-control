<?php
// login.php - Add error reporting at the top
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
header("Content-Type: application/json");
require "config.php";

$data = json_decode(file_get_contents("php://input"), true);

if (!isset($data['username']) || !isset($data['password'])) {
    echo json_encode(["status"=>"error","message"=>"Username and password required"]);
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
$stmt->execute([$data['username']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if ($user && password_verify($data['password'], $user['password'])) {

    $token = bin2hex(random_bytes(32));

    $_SESSION['auth_token'] = $token;
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['logged_in'] = true;

    // Get user with academic info
    $stmt = $pdo->prepare("
        SELECT u.*, ua.department_id, ua.class_id, d.name as department_name, c.name as class_name
        FROM users u
        LEFT JOIN user_academic ua ON u.id = ua.user_id
        LEFT JOIN departments d ON ua.department_id = d.id
        LEFT JOIN classes c ON ua.class_id = c.id
        WHERE u.id = ?
    ");
    $stmt->execute([$user['id']]);
    $userData = $stmt->fetch(PDO::FETCH_ASSOC);

    echo json_encode([
        "status"=>"success",
        "token"=>$token,
        "user"=>$userData
    ]);
    exit;
}

echo json_encode(["status"=>"error","message"=>"Invalid credentials"]);
?>