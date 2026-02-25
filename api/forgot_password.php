<?php
header("Content-Type: application/json");

require "config.php"; // VERY IMPORTANT

$data = json_decode(file_get_contents("php://input"), true);

if (!isset($data['username']) || !isset($data['method'])) {
    echo json_encode(["status"=>"error","message"=>"Invalid request"]);
    exit;
}

$username = trim($data['username']);
$method   = $data['method'];

// ======================
// FETCH USER FROM DB
// ======================
$stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
$stmt->execute([$username]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    echo json_encode(["status"=>"error","message"=>"User not found"]);
    exit;
}

// ======================
// GENERATE TOKEN
// ======================
$token   = bin2hex(random_bytes(16));
$expires = time() + (5 * 60);

// ======================
// SAVE TO DATABASE
// ======================
$update = $pdo->prepare("
    UPDATE users 
    SET reset_token = ?, 
        reset_expires = ?, 
        reset_used = 0
    WHERE id = ?
");

$update->execute([$token, $expires, $user['id']]);

// ======================
// SEND EMAIL (BREVO)
// ======================
if ($method === "email") {

    require "email_config.php"; // store API key there

    $emailData = [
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
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "api-key: " . BREVO_API_KEY,
        "Content-Type: application/json"
    ]);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($emailData));
    curl_exec($ch);
    curl_close($ch);
}

// ======================
// SEND SMS (eBulkSMS)
// ======================
if ($method === "sms") {

    require "sms_config.php";

    $smsData = [
        "from" => "OTP",
        "to"   => $user['phone'],
        "body" => "Your reset token is: $token (expires in 5 mins)"
    ];

    $ch = curl_init("https://api.ebulksms.com/v3/sms/send");
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Authorization: Bearer " . SMS_API_KEY,
        "Content-Type: application/json"
    ]);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($smsData));
    curl_exec($ch);
    curl_close($ch);
}

echo json_encode([
    "status" => "success",
    "token" => $token
]);