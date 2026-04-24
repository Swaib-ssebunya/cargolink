<?php
// api/get_stats.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
include '../includes/db_connect.php';

$userId = $_POST['user_id'] ?? '';

$stats = [];

// User-specific stats
if ($userId) {
    $stmt = $conn->prepare("SELECT COUNT(*) as trips FROM trips WHERE customer_id = ? OR asset_owner_id = ?");
    $stmt->bind_param("ii", $userId, $userId);
    $stmt->execute();
    $stats['totalTrips'] = $stmt->get_result()->fetch_assoc()['trips'];
    
    $stmt2 = $conn->prepare("SELECT SUM(agreed_amount) as earnings FROM trips WHERE asset_owner_id = ? AND status = 'completed'");
    $stmt2->bind_param("i", $userId);
    $stmt2->execute();
    $stats['totalEarnings'] = $stmt2->get_result()->fetch_assoc()['earnings'] ?? 0;
    
    $stmt3 = $conn->prepare("SELECT COUNT(*) as active FROM trips WHERE (customer_id = ? OR asset_owner_id = ?) AND status NOT IN ('completed', 'delivered')");
    $stmt3->bind_param("ii", $userId, $userId);
    $stmt3->execute();
    $stats['activeTrips'] = $stmt3->get_result()->fetch_assoc()['active'];
} else {
    // Admin stats
    $stats['total_users'] = $conn->query("SELECT COUNT(*) as count FROM users WHERE user_type != 'admin'")->fetch_assoc()['count'];
    $stats['total_assets'] = $conn->query("SELECT COUNT(*) as count FROM assets")->fetch_assoc()['count'];
    $stats['total_trips'] = $conn->query("SELECT COUNT(*) as count FROM trips")->fetch_assoc()['count'];
    $stats['total_revenue'] = $conn->query("SELECT SUM(commission_amount) as total FROM escrow_transactions WHERE status = 'released'")->fetch_assoc()['total'] ?? 0;
    $stats['pending_disputes'] = $conn->query("SELECT COUNT(*) as count FROM trips WHERE status IN ('disputed', 'flagged')")->fetch_assoc()['count'];
    $stats['escrow_held'] = $conn->query("SELECT SUM(total_amount) as total FROM escrow_transactions WHERE status IN ('paid', 'held')")->fetch_assoc()['total'] ?? 0;
}

echo json_encode(['success' => true, 'stats' => $stats]);
?>