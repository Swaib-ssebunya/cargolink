<?php
// api/get_bids.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
include '../includes/db_connect.php';

$cargoId = $_POST['cargo_id'] ?? '';
$ownerId = $_POST['owner_id'] ?? '';

$sql = "SELECT b.*, u.name as owner_name, c.description as cargo_description, c.pickup_city, c.dropoff_city FROM bids b JOIN users u ON b.asset_owner_id = u.id JOIN cargo_postings c ON b.cargo_id = c.id WHERE 1=1";
$params = [];
$types = "";

if ($cargoId) {
    $sql .= " AND b.cargo_id = ?";
    $params[] = $cargoId;
    $types .= "s";
}
if ($ownerId) {
    $sql .= " AND b.asset_owner_id = ?";
    $params[] = $ownerId;
    $types .= "i";
}

$sql .= " ORDER BY b.amount ASC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$bids = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

echo json_encode(['success' => true, 'bids' => $bids]);
?>