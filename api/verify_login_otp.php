<?php
// api/verify_login_otp.php - Verify OTP and complete login
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
include '../includes/db_connect.php';

$data = json_decode(file_get_contents('php://input'), true);
$identifier = $data['identifier'] ?? '';
$otp = $data['otp'] ?? '';
$userType = $data['user_type'] ?? '';

// Get user by identifier
$isEmail = filter_var($identifier, FILTER_VALIDATE_EMAIL);

if ($isEmail) {
    $stmt = $conn->prepare("SELECT * FROM users WHERE email = ? AND user_type = ?");
    $stmt->bind_param("ss", $identifier, $userType);
} else {
    $phone = cleanPhone($identifier);
    $stmt = $conn->prepare("SELECT * FROM users WHERE phone = ? AND user_type = ?");
    $stmt->bind_param("ss", $phone, $userType);
}

$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if (!$user) {
    echo json_encode(['success' => false, 'error' => 'User not found']);
    exit;
}

// Verify OTP
if (verifyOTP($user['email'], $otp, 'login', $conn)) {
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_name'] = $user['name'];
    $_SESSION['user_phone'] = $user['phone'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_type'] = $user['user_type'];
    
    logAction('login', $user['id'], "User logged in", $conn);
    
    echo json_encode([
        'success' => true,
        'user' => [
            'id' => $user['id'],
            'name' => $user['name'],
            'phone' => $user['phone'],
            'email' => $user['email'],
            'user_type' => $user['user_type']
        ]
    ]);
} else {
    echo json_encode(['success' => false, 'error' => 'Invalid or expired verification code']);
}
?>