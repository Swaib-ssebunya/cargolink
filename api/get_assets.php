<?php
// api/get_assets.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
include '../includes/db_connect.php';

$ownerId = $_GET['owner_id'] ?? ($_POST['owner_id'] ?? '');
$assetType = $_GET['asset_type'] ?? ($_POST['asset_type'] ?? '');
$city = $_GET['city'] ?? ($_POST['city'] ?? '');
$status = $_GET['status'] ?? ($_POST['status'] ?? 'available');
$limit = $_GET['limit'] ?? ($_POST['limit'] ?? 100);

$sql = "SELECT a.*, u.name as owner_name, u.phone as owner_phone FROM assets a JOIN users u ON a.owner_id = u.id WHERE 1=1";
$params = [];
$types = "";

if ($ownerId) {
    $sql .= " AND a.owner_id = ?";
    $params[] = $ownerId;
    $types .= "i";
}
if ($assetType && $assetType != 'all') {
    $sql .= " AND a.asset_type = ?";
    $params[] = $assetType;
    $types .= "s";
}
if ($city) {
    $sql .= " AND a.current_city LIKE ?";
    $params[] = "%$city%";
    $types .= "s";
}
if ($status) {
    $sql .= " AND a.status = ?";
    $params[] = $status;
    $types .= "s";
}

$sql .= " ORDER BY a.is_returning DESC, a.daily_rate ASC LIMIT $limit";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$assets = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

echo json_encode(['success' => true, 'assets' => $assets]);
?>