<?php
require '../../_base.php'; // your PDO connection

auth('Admin', 'Customer');

header('Content-Type: application/json');

if (!isset($_POST['delivery_id']) || !isset($_POST['action'])) {
    echo json_encode(['success' => false, 'message' => 'Missing parameters']);
    exit;
}

$deliveryId = $_POST['delivery_id'];
$action = $_POST['action'];

// Determine user role
$isAdmin = isset($_SESSION['admin_id']);
$isCustomer = isset($_SESSION['customer_id']);

// --- SECURITY CHECK ---
// Optional: for customer, ensure they own the delivery
if ($isCustomer) {
    $stmt = $_db->prepare("
        SELECT c.customer_id, d.status 
        FROM delivery d
        INNER JOIN `order` o ON d.order_id = o.order_id
        INNER JOIN cart c ON o.cart_id = c.cart_id
        WHERE d.delivery_id = ?
    ");
    $stmt->execute([$deliveryId]);
    $row = $stmt->fetch();
    if (!$row || $row['customer_id'] != $_SESSION['customer_id']) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }
    $currentStatus = $row['status'];
}

try {
    if ($isAdmin) {
        // Admin can update status to any valid value
        if (!isset($_POST['new_status'])) {
            echo json_encode(['success' => false, 'message' => 'Missing new status for admin']);
            exit;
        }
        $newStatus = $_POST['new_status'];
        $stmt = $_db->prepare("UPDATE delivery SET status = ? WHERE delivery_id = ?");
        $stmt->execute([$newStatus, $deliveryId]);
        $message = $stmt->rowCount() > 0 ? 'Status updated successfully!' : 'No change made.';
        echo json_encode(['success' => $stmt->rowCount() > 0, 'message' => $message]);
    } elseif ($isCustomer) {
        // Customer allowed actions
        if ($action === 'cancel') {
            if ($currentStatus !== 'Preparing') {
                echo json_encode(['success' => false, 'message' => 'Cannot cancel this delivery.']);
                exit;
            }
            $stmt = $_db->prepare("UPDATE delivery SET status = 'Cancelled' WHERE delivery_id = ?");
            $stmt->execute([$deliveryId]);
            $message = $stmt->rowCount() > 0 ? 'Delivery cancelled successfully!' : 'Cannot cancel this delivery.';
            echo json_encode(['success' => $stmt->rowCount() > 0, 'message' => $message]);
        } elseif ($action === 'complete') {
            if ($currentStatus !== 'Shipping') {
                echo json_encode(['success' => false, 'message' => 'Cannot complete this delivery.']);
                exit;
            }
            $stmt = $_db->prepare("UPDATE delivery SET status = 'Completed' WHERE delivery_id = ?");
            $stmt->execute([$deliveryId]);
            $message = $stmt->rowCount() > 0 ? 'Delivery marked as completed!' : 'Cannot complete this delivery.';
            echo json_encode(['success' => $stmt->rowCount() > 0, 'message' => $message]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
