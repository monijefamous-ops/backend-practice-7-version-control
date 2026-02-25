<?php
session_start();
header("Content-Type: application/json");
require "middleware.php";
verifyToken();

session_destroy();

echo json_encode(["status" => "logged_out"]);