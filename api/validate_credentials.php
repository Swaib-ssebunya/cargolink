<?php
// api/validate_credentials.php - Validate user credentials before sending OTP
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
include '../includes/db_connect.php';

$data = json_decode(file_get_contents('php://input'), true);
$identifier = $data['identifier'] ?? '';
$password = $data['password'] ?? '';
$userType = $data['user_type'] ?? '';

// Check if identifier is email or phone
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
    echo json_encode(['success' => false, 'error' => 'User not found with these credentials']);
    exit;
}

// Verify password
if (!password_verify($password, $user['password_hash'])) {
    echo json_encode(['success' => false, 'error' => 'Incorrect password']);
    exit;
}

// Send OTP to user's email
$otp = generateOTP();
storeOTP($user['email'], $otp, 'login', $conn);
sendOTPEmail($user['email'], $otp, 'login');

echo json_encode([
    'success' => true,
    'email' => $user['email'],
    'user_id' => $user['id'],
    'message' => 'Verification code sent to your email'
]);
?>