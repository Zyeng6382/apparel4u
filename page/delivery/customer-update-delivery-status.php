<?php
require '../../_base.php';

auth('Customer');

header('Content-Type: application/json');

$deliveryId = $_POST['delivery_id'] ?? null;
$action = $_POST['action'] ?? null;

if (!$deliveryId || !$action) {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

$stmt = $_db->prepare("SELECT status FROM delivery WHERE delivery_id=?");
$stmt->execute([$deliveryId]);
$d = $stmt->fetch();

if (!$d) {
    echo json_encode(['success' => false, 'message' => 'Delivery not found']);
    exit;
}

if ($action === 'cancel' && $d->status === 'Preparing') {
    $newStatus = 'Cancelled';
} elseif ($action === 'complete' && $d->status === 'Shipping') {
    $newStatus = 'Completed';
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid status action']);
    exit;
}

$upd = $_db->prepare("UPDATE delivery SET status=? WHERE delivery_id=?");
$upd->execute([$newStatus, $deliveryId]);

echo json_encode([
    'success' => true,
    'message' => "Delivery marked as $newStatus"
]);
