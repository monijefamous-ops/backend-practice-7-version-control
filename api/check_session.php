<?php
session_start();
header("Content-Type: application/json");
require "config.php";
require "middleware.php";

verifyToken();

$sessionDuration = 300; // 5 mins

if (isset($_SESSION['start_time']) && isset($_SESSION['student'])) {
    $elapsed = time() - $_SESSION['start_time'];
    
    if ($elapsed < $sessionDuration) {
        echo json_encode([
            "status" => "active",
            "remaining_time" => $sessionDuration - $elapsed,
            "data" => $_SESSION['student']
        ]);
        exit;
    } else {
        unset($_SESSION['start_time']);
        unset($_SESSION['student']);
        echo json_encode(["status" => "expired"]);
        exit;
    }
}

echo json_encode(["status" => "inactive"]);
?>