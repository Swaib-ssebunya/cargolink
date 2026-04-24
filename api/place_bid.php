<?php
// api/place_bid.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
include '../includes/db_connect.php';

$data = json_decode(file_get_contents('php://input'), true);

// Get asset owner's asset
$assetStmt = $conn->prepare("SELECT id FROM assets WHERE owner_id = ? LIMIT 1");
$assetStmt->bind_param("i", $data['asset_owner_id']);
$assetStmt->execute();
$asset = $assetStmt->get_result()->fetch_assoc();

if (!$asset) {
    echo json_encode(['success' => false, 'error' => 'No registered asset found']);
    exit;
}

$stmt = $conn->prepare("INSERT INTO bids (cargo_id, asset_owner_id, asset_id, amount) VALUES (?, ?, ?, ?)");
$stmt->bind_param("siii", $data['cargo_id'], $data['asset_owner_id'], $asset['id'], $data['amount']);

if ($stmt->execute()) {
    logAction('place_bid', $data['asset_owner_id'], "Bid on cargo {$data['cargo_id']}", $conn);
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'error' => $conn->error]);
}
?>