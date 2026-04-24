<?php
// api/send_otp.php - Send OTP to email
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
include '../includes/db_connect.php';

$data = json_decode(file_get_contents('php://input'), true);
$email = $data['email'] ?? '';
$purpose = $data['purpose'] ?? 'login';

if (empty($email)) {
    echo json_encode(['success' => false, 'error' => 'Email is required']);
    exit;
}

// Generate 6-digit OTP
$otp = generateOTP();

// Store in database
if (storeOTP($email, $otp, $purpose, $conn)) {
    // Send email
    if (sendOTPEmail($email, $otp, $purpose)) {
        echo json_encode(['success' => true, 'message' => 'Verification code sent to your email']);
    } else {
        // For demo, show OTP in response (remove in production)
        echo json_encode(['success' => true, 'message' => 'Verification code sent', 'demo_otp' => $otp]);
    }
} else {
    echo json_encode(['success' => false, 'error' => 'Failed to generate verification code']);
}
?>