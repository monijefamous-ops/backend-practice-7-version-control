<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
header("Content-Type: application/json");
function verifyToken() {
    if (!isset($_SESSION['auth_token'])) {
        http_response_code(401);
        echo json_encode(["status"=>"unauthorized", "message"=>"Not authenticated"]);
        exit;
    }

    $headers = getallheaders();
    
    if (!isset($headers['Authorization'])) {
        http_response_code(401);
        echo json_encode(["status"=>"token_required", "message"=>"Authorization header required"]);
        exit;
    }

    $token = str_replace("Bearer ", "", $headers['Authorization']);

    if ($token !== $_SESSION['auth_token']) {
        http_response_code(403);
        echo json_encode(["status"=>"invalid_token", "message"=>"Invalid token"]);
        exit;
    }
}

function canManage($pdo, $currentUserId, $targetUserId) {
    // Get current user
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$currentUserId]);
    $currentUser = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Get target user
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$targetUserId]);
    $targetUser = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$currentUser || !$targetUser) return false;
    
    // Admin can manage everyone
    if ($currentUser['role'] === 'admin') return true;
    
    // Lecturer can manage course reps and students
    if ($currentUser['role'] === 'lecturer') {
        if (!in_array($targetUser['role'], ['course_rep', 'student'])) return false;
        
        // Check if lecturer is assigned to the same department/class
        $stmt = $pdo->prepare("
            SELECT la.* FROM lecturer_assignments la
            JOIN user_academic ua ON ua.department_id = la.department_id 
                AND ua.class_id = la.class_id
            WHERE la.lecturer_id = ? AND ua.user_id = ?
        ");
        $stmt->execute([$currentUserId, $targetUserId]);
        return $stmt->fetch() ? true : false;
    }
    
    // Course rep can manage students in same class
    if ($currentUser['role'] === 'course_rep') {
        if ($targetUser['role'] !== 'student') return false;
        
        // Check if same department and class
        $stmt = $pdo->prepare("
            SELECT ua1.* FROM user_academic ua1
            JOIN user_academic ua2 ON ua2.department_id = ua1.department_id 
                AND ua2.class_id = ua1.class_id
            WHERE ua1.user_id = ? AND ua2.user_id = ?
        ");
        $stmt->execute([$currentUserId, $targetUserId]);
        return $stmt->fetch() ? true : false;
    }
    
    return false;
}
?>