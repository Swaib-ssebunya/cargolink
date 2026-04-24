<?php
// api/update_location.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
include '../includes/db_connect.php';

$data = json_decode(file_get_contents('php://input'), true);

$stmt = $conn->prepare("UPDATE assets SET current_location = ?, current_city = ?, is_returning = ?, intended_return_city = ?, last_location_update = NOW() WHERE id = ? AND owner_id = ?");
$isReturning = $data['is_returning'] ? 1 : 0;
$stmt->bind_param("ssisii", $data['current_location'], $data['current_city'], $isReturning, $data['intended_return_city'], $data['asset_id'], $data['owner_id']);

if ($stmt->execute()) {
    logAction('update_location', $data['owner_id'], "Updated location for asset {$data['asset_id']}", $conn);
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'error' => $conn->error]);
}
?>