<?php
// api/escrow_payment.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
include '../includes/db_connect.php';

$data = json_decode(file_get_contents('php://input'), true);
$tripId = $data['trip_id'];
$amount = $data['amount'];
$customerPhone = $data['customer_phone'];

$commission = round($amount * 5 / 100);
$assetOwnerPayout = $amount - $commission;

// Create escrow transaction
$escrowStmt = $conn->prepare("INSERT INTO escrow_transactions (trip_id, total_amount, commission_amount, asset_owner_payout, status, momo_payment_ref) VALUES (?, ?, ?, ?, 'paid', ?)");
$ref = 'ESCROW-' . time();
$escrowStmt->bind_param("iiiss", $tripId, $amount, $commission, $assetOwnerPayout, $ref);
$escrowStmt->execute();

// Update trip status
$conn->query("UPDATE trips SET status = 'escrow_paid', escrow_reference = '$ref' WHERE id = $tripId");

logAction('escrow_payment', 0, "Payment of UGX $amount for trip $tripId", $conn);

echo json_encode(['success' => true, 'message' => 'Payment successful', 'reference' => $ref]);
?>