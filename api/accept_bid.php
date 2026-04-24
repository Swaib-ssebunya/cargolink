<?php
// api/accept_bid.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
include '../includes/db_connect.php';

$data = json_decode(file_get_contents('php://input'), true);
$bidId = $data['bid_id'];

$bidStmt = $conn->prepare("SELECT b.*, c.customer_id, c.pickup_location, c.dropoff_location FROM bids b JOIN cargo_postings c ON b.cargo_id = c.id WHERE b.id = ?");
$bidStmt->bind_param("i", $bidId);
$bidStmt->execute();
$bid = $bidStmt->get_result()->fetch_assoc();

if (!$bid) {
    echo json_encode(['success' => false, 'error' => 'Bid not found']);
    exit;
}

// Update bid status
$conn->query("UPDATE bids SET status = 'accepted' WHERE id = $bidId");
$conn->query("UPDATE cargo_postings SET status = 'assigned' WHERE id = '{$bid['cargo_id']}'");
$conn->query("UPDATE assets SET status = 'on_trip' WHERE id = {$bid['asset_id']}");

// Generate release code
$releaseCode = generateReleaseCode();

// Create trip
$tripStmt = $conn->prepare("INSERT INTO trips (cargo_id, customer_id, asset_owner_id, asset_id, agreed_amount, release_code, status) VALUES (?, ?, ?, ?, ?, ?, 'escrow_pending')");
$tripStmt->bind_param("siiiss", $bid['cargo_id'], $bid['customer_id'], $bid['asset_owner_id'], $bid['asset_id'], $bid['amount'], $releaseCode);
$tripStmt->execute();
$tripId = $conn->insert_id;

logAction('accept_bid', $bid['customer_id'], "Accepted bid $bidId, trip $tripId", $conn);

echo json_encode(['success' => true, 'trip_id' => $tripId]);
?>