<?php
header("Content-Type: application/json");

require "config.php";

$data = json_decode(file_get_contents("php://input"), true);

if (!isset($data['username']) || !isset($data['method'])) {
    echo json_encode(["status"=>"error","message"=>"Invalid request"]);
    exit;
}

$username = trim($data['username']);
$method   = $data['method'];

/* =========================
   FETCH USER
========================= */
$stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
$stmt->execute([$username]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    echo json_encode(["status"=>"error","message"=>"User not found"]);
    exit;
}

/* =========================
   GENERATE TOKEN
========================= */
$token   = bin2hex(random_bytes(16));
$expires = time() + (5 * 60);

$update = $pdo->prepare("
    UPDATE users 
    SET reset_token = ?, 
        reset_expires = ?, 
        reset_used = 0
    WHERE id = ?
");
$update->execute([$token, $expires, $user['id']]);


/* =========================
   SEND VIA BREVO (EMAIL)
========================= */
if ($method === "email") {

    require "email_config.php";

    $payload = [
        "sender" => [
            "name"  => "Student Portal",
            "email" => SENDER_EMAIL
        ],
        "to" => [
            [
                "email" => $user['email'],
                "name"  => $user['username']
            ]
        ],
        "subject" => "Password Reset Token",
        "htmlContent" => "
            <h2>Password Reset</h2>
            <p>Your reset token is:</p>
            <h1>$token</h1>
            <p>This token expires in 5 minutes.</p>
        "
    ];

    $ch = curl_init("https://api.brevo.com/v3/smtp/email");
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => [
            "api-key: " . BREVO_API_KEY,
            "Content-Type: application/json"
        ],
        CURLOPT_POSTFIELDS => json_encode($payload)
    ]);

    $response = curl_exec($ch);
    $status   = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $result = json_decode($response, true);

    if ($status == 201 && isset($result['messageId'])) {
        echo json_encode([
    "status" => "success",
    "delivery" => "email",
    "token" => $token,
    "api_status" => $status,
    "api_message_id" => $result['messageId'],
    "api_full_response" => $result
]);
    } else {
        echo json_encode([
    "status" => "error",
    "delivery" => "email",
    "api_status" => $status,
    "api_full_response" => $result
]);
    }

    exit;
}


/* =========================
   SEND VIA eBulkSMS
========================= */
if ($method === "sms") {

    require "sms_config.php";

    $payload = [
        "sender" => "OTP",
        "messagetext" => "Your reset token is: $token (expires in 5 mins)",
        "flash" => 0,
        "recipients" => [
            ["mobilenumber" => $user['phone']]
        ]
    ];

    $ch = curl_init("https://api.ebulksms.com/v3/sms/send");
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => [
            "Authorization: Bearer " . SMS_API_KEY,
            "Content-Type: application/json"
        ],
        CURLOPT_POSTFIELDS => json_encode($payload)
    ]);

    $response = curl_exec($ch);
    $status   = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $result = json_decode($response, true);

    if ($status == 200 && isset($result['data']['message_id'])) {
        echo json_encode([
    "status" => "success",
    "delivery" => "sms",
    "token" => $token,
    "api_status" => $status,
    "api_message_id" => $result['data']['message_id'] ?? null,
    "api_full_response" => $result
]);
    } else {
        echo json_encode([
    "status" => "error",
    "delivery" => "sms",
    "api_status" => $status,
    "api_full_response" => $result
]);
    }

    exit;
}