<?php
// api/get_trips.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
include '../includes/db_connect.php';

$userId = $_POST['user_id'] ?? '';
$tripId = $_POST['trip_id'] ?? '';
$status = $_POST['status'] ?? '';

$sql = "SELECT t.*, c.description as cargo_description, c.weight_kg, c.pickup_location, c.dropoff_location, u.name as customer_name, a.registration as asset_registration FROM trips t JOIN cargo_postings c ON t.cargo_id = c.id JOIN users u ON t.customer_id = u.id LEFT JOIN assets a ON t.asset_id = a.id WHERE 1=1";
$params = [];
$types = "";

if ($userId) {
    $sql .= " AND (t.customer_id = ? OR t.asset_owner_id = ?)";
    $params[] = $userId;
    $params[] = $userId;
    $types .= "ii";
}
if ($tripId) {
    $sql .= " AND t.id = ?";
    $params[] = $tripId;
    $types .= "i";
}
if ($status) {
    $sql .= " AND FIND_IN_SET(t.status, ?)";
    $params[] = $status;
    $types .= "s";
}

$sql .= " ORDER BY t.created_at DESC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$trips = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

echo json_encode(['success' => true, 'trips' => $trips]);
?>