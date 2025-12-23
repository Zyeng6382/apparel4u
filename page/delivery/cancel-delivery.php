<?php
require '../../_base.php';

auth('Customer');

header('Content-Type: application/json');

$deliveryId = $_POST['delivery_id'] ?? '';

if (!$deliveryId) {
    echo json_encode(['success' => false, 'message' => 'Invalid delivery ID.']);
    exit;
}

// Check current status
$stmt = $_db->prepare("SELECT status FROM delivery WHERE delivery_id = :id");
$stmt->execute([':id' => $deliveryId]);
$status = $stmt->fetchColumn();

if (!$status) {
    echo json_encode(['success' => false, 'message' => 'Delivery not found.']);
    exit;
}

if ($status !== 'Preparing') {
    echo json_encode(['success' => false, 'message' => 'Only deliveries with status Preparing can be cancelled.']);
    exit;
}

// Update status to Cancelled
$update = $_db->prepare("UPDATE delivery SET status = 'Cancelled' WHERE delivery_id = :id");
$update->execute([':id' => $deliveryId]);

echo json_encode([
    'success' => true,
    'message' => 'Successfully cancelled. Refund will be processed within 3 working days. Please check your email for updates.'
]);
