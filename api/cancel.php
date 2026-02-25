<?php
session_start();
header("Content-Type: application/json");

require "middleware.php";
verifyToken();

// Only remove search session
unset($_SESSION['start_time']);
unset($_SESSION['student']);

echo json_encode([
    "status" => "cancelled"
]);