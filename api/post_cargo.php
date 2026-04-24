<?php
// api/post_cargo.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
include '../includes/db_connect.php';

$data = json_decode(file_get_contents('php://input'), true);
$cargoId = generateUUID();

$stmt = $conn->prepare("INSERT INTO cargo_postings (id, customer_id, cargo_type, description, weight_kg, dimensions, pickup_location, pickup_city, dropoff_location, dropoff_city, pickup_deadline, preferred_asset_type, budget, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'open')");
$stmt->bind_param("sissssssssssi", $cargoId, $data['customer_id'], $data['cargo_type'], $data['description'], $data['weight_kg'], $data['dimensions'], $data['pickup_location'], $data['pickup_city'], $data['dropoff_location'], $data['dropoff_city'], $data['pickup_deadline'], $data['preferred_asset_type'], $data['budget']);

if ($stmt->execute()) {
    logAction('post_cargo', $data['customer_id'], "Posted cargo $cargoId", $conn);
    echo json_encode(['success' => true, 'cargo_id' => $cargoId]);
} else {
    echo json_encode(['success' => false, 'error' => $conn->error]);
}
?>