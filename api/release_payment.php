<?php
// api/release_payment.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
include '../includes/db_connect.php';

$data = json_decode(file_get_contents('php://input'), true);
$tripId = $data['trip_id'];
$releaseCode = $data['release_code'];

$tripStmt = $conn->prepare("SELECT * FROM trips WHERE id = ? AND release_code = ?");
$tripStmt->bind_param("is", $tripId, $releaseCode);
$tripStmt->execute();
$trip = $tripStmt->get_result()->fetch_assoc();

if (!$trip) {
    echo json_encode(['success' => false, 'error' => 'Invalid release code']);
    exit;
}

// Update escrow to released
$conn->query("UPDATE escrow_transactions SET status = 'released', released_at = NOW() WHERE trip_id = $tripId");
$conn->query("UPDATE trips SET status = 'completed', completed_at = NOW() WHERE id = $tripId");
$conn->query("UPDATE cargo_postings SET status = 'delivered' WHERE id = '{$trip['cargo_id']}'");
$conn->query("UPDATE assets SET status = 'available' WHERE id = {$trip['asset_id']}");

logAction('release_payment', $trip['customer_id'], "Released payment for trip $tripId", $conn);

echo json_encode(['success' => true, 'message' => 'Payment released to transporter']);
?>