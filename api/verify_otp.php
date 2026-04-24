<?php
// api/verify_otp.php - Verify OTP for registration
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
include '../includes/db_connect.php';

$data = json_decode(file_get_contents('php://input'), true);
$email = $data['email'] ?? '';
$otp = $data['otp'] ?? '';
$purpose = $data['purpose'] ?? 'register';

if (verifyOTP($email, $otp, $purpose, $conn)) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'error' => 'Invalid or expired verification code']);
}
?>