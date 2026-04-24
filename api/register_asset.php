<?php
// api/register_asset.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
include '../includes/db_connect.php';

$data = json_decode(file_get_contents('php://input'), true);

$stmt = $conn->prepare("INSERT INTO assets (owner_id, asset_type, registration, capacity_kg, capacity_cubic_m, current_location, current_city, daily_rate, price_per_km, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'available')");
$stmt->bind_param("issiisssi", $data['owner_id'], $data['asset_type'], $data['registration'], $data['capacity_kg'], $data['capacity_cubic_m'], $data['current_location'], $data['current_city'], $data['daily_rate'], $data['price_per_km']);

if ($stmt->execute()) {
    logAction('register_asset', $data['owner_id'], "Registered asset {$data['registration']}", $conn);
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'error' => $conn->error]);
}
?>