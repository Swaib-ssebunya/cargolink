<?php
// api/register.php - Complete registration after OTP verified
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
include '../includes/db_connect.php';

$data = json_decode(file_get_contents('php://input'), true);

$phone = cleanPhone($data['phone'] ?? '');
$name = $data['name'] ?? '';
$email = $data['email'] ?? '';
$password = $data['password'] ?? '';
$userType = $data['user_type'] ?? 'customer';
$companyName = $data['company_name'] ?? '';
$location = $data['location'] ?? '';

// Check if user already exists
$check = $conn->prepare("SELECT id FROM users WHERE phone = ? OR email = ?");
$check->bind_param("ss", $phone, $email);
$check->execute();

if ($check->get_result()->num_rows > 0) {
    echo json_encode(['success' => false, 'error' => 'Phone or email already registered']);
    exit;
}

// Hash password
$passwordHash = password_hash($password, PASSWORD_DEFAULT);

$stmt = $conn->prepare("INSERT INTO users (phone, name, email, password_hash, user_type, company_name, location, email_verified) VALUES (?, ?, ?, ?, ?, ?, ?, 1)");
$stmt->bind_param("sssssss", $phone, $name, $email, $passwordHash, $userType, $companyName, $location);

if ($stmt->execute()) {
    logAction('register', $conn->insert_id, "User registered as $userType", $conn);
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'error' => $conn->error]);
}
?>