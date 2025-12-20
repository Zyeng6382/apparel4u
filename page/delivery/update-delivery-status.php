<?php
require '../../_base.php';

$deliveryId = $_GET['delivery_id'] ?? '';

if (!$deliveryId) {
    die('Invalid delivery ID');
}

// Fetch current status
$stmt = $_db->prepare("
    SELECT status FROM delivery WHERE delivery_id = :id
");
$stmt->execute([':id' => $deliveryId]);
$current = $stmt->fetchColumn();

if (!$current) {
    die('Delivery not found');
}

$status = strtolower(trim($current));
$message = '';
$newStatus = '';

// ===== STATUS LOGIC =====
if ($status === 'Preparing') {
    // Allow change to Shipping
    $stmt = $_db->prepare("
        UPDATE delivery
        SET status = 'Shipping'
        WHERE delivery_id = :id
    ");
    $stmt->execute([':id' => $deliveryId]);
    $newStatus = 'Shipping';
    $message = "Delivery status updated to Shipping successfully.";
} else {
    // Other statuses cannot change
    $newStatus = ucfirst($status);
    $message = "Delivery status '{$newStatus}' cannot be changed.";
}
?>
<!DOCTYPE html>
<html>

<head>
    <title>Update Delivery Status</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            padding: 50px;
            background: #f7f7f7;
        }

        .box {
            background: #fff;
            padding: 20px;
            border-radius: 8px;
            max-width: 500px;
            margin: auto;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.1);
        }

        .success {
            color: green;
            font-weight: bold;
        }

        .error {
            color: red;
            font-weight: bold;
        }

        a {
            display: inline-block;
            margin-top: 15px;
            text-decoration: none;
            background: #5e3f44;
            color: #fff;
            padding: 6px 12px;
            border-radius: 4px;
        }
    </style>
</head>

<body>
    <div class="box">
        <?php if ($status === 'preparing'): ?>
            <p class="success"><?= htmlspecialchars($message) ?></p>
        <?php else: ?>
            <p class="error"><?= htmlspecialchars($message) ?></p>
        <?php endif; ?>
        <a href="admin-delivery.php">Back to Delivery List</a>
    </div>
</body>

</html>