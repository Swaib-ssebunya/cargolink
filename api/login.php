<?php
// api/login.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
include '../includes/db_connect.php';

$data = json_decode(file_get_contents('php://input'), true);
$phone = cleanPhone($data['phone'] ?? '');
$userType = $data['user_type'] ?? '';

$stmt = $conn->prepare("SELECT * FROM users WHERE phone = ? AND user_type = ?");
$stmt->bind_param("ss", $phone, $userType);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if ($user) {
    $_SESSION['user_id'] = $user['id'];
    echo json_encode([
        'success' => true,
        'user' => [
            'id' => $user['id'],
            'name' => $user['name'],
            'phone' => $user['phone'],
            'user_type' => $user['user_type'],
            'email' => $user['email']
        ]
    ]);
} else {
    echo json_encode(['success' => false, 'error' => 'User not found. Please register first.']);
}
?>