<?php
// api/flag_dispute.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
include '../includes/db_connect.php';

$data = json_decode(file_get_contents('php://input'), true);

$tripId = $data['trip_id'];
$action = $data['action'];
$reason = $data['reason'];
$adminId = $data['admin_id'];

if ($action == 'hold') {
    $conn->query("UPDATE trips SET status = 'flagged', dispute_reason = '$reason', flagged_by_admin = $adminId WHERE id = $tripId");
    $conn->query("UPDATE escrow_transactions SET status = 'held', held_by_admin = $adminId, hold_reason = '$reason' WHERE trip_id = $tripId");
} elseif ($action == 'release') {
    $conn->query("UPDATE trips SET status = 'completed', dispute_reason = NULL WHERE id = $tripId");
    $conn->query("UPDATE escrow_transactions SET status = 'released' WHERE trip_id = $tripId");
} elseif ($action == 'resolve') {
    $conn->query("UPDATE trips SET status = 'completed', dispute_reason = NULL WHERE id = $tripId");
}

logAction('flag_dispute', $adminId, "$action on trip $tripId: $reason", $conn);

echo json_encode(['success' => true]);
?>