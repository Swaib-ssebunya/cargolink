<?php
// api/get_user_email.php - Get user email by identifier
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
include '../includes/db_connect.php';

$data = json_decode(file_get_contents('php://input'), true);
$identifier = $data['identifier'] ?? '';

$isEmail = filter_var($identifier, FILTER_VALIDATE_EMAIL);

if ($isEmail) {
    $stmt = $conn->prepare("SELECT email FROM users WHERE email = ?");
    $stmt->bind_param("s", $identifier);
} else {
    $phone = cleanPhone($identifier);
    $stmt = $conn->prepare("SELECT email FROM users WHERE phone = ?");
    $stmt->bind_param("s", $phone);
}

$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if ($user) {
    echo json_encode(['success' => true, 'email' => $user['email']]);
} else {
    echo json_encode(['success' => false, 'error' => 'User not found']);
}
?>