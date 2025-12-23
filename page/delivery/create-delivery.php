<?php

/**
 * Auto-create delivery records for orders without delivery
 * Delivery status: Preparing
 * Delivery ID format: DEL-001, DEL-002, ...
 */

require '../../_base.php'; // adjust path if needed

auth('Customer');

try {
    // 1. Default admin (must exist in admin table)
    $defaultAdminId = 'ADMN-01'; // change if needed

    // 2. Get all orders that do NOT have a delivery
    $stmt = $_db->prepare("
        SELECT o.order_id
        FROM `order` o
        LEFT JOIN delivery d ON o.order_id = d.order_id
        WHERE d.order_id IS NULL
    ");
    $stmt->execute();
    $ordersWithoutDelivery = $stmt->fetchAll(PDO::FETCH_COLUMN);

    if (empty($ordersWithoutDelivery)) {
        echo "✅ All orders already have delivery records.";
        exit;
    }

    // 3. Get the current max delivery number
    $stmtMax = $_db->query("SELECT MAX(CAST(SUBSTRING(delivery_id, 5) AS UNSIGNED)) AS max_id FROM delivery");
    $row = $stmtMax->fetch(PDO::FETCH_ASSOC);
    $currentMax = $row['max_id'] ?? 0;

    // 4. Prepare insert statement
    $insert = $_db->prepare("
        INSERT INTO delivery (
            delivery_id,
            delivery_date,
            status,
            admin_id,
            order_id
        ) VALUES (
            :delivery_id,
            :delivery_date,
            'Preparing',
            :admin_id,
            :order_id
        )
    ");

    $count = 0;

    foreach ($ordersWithoutDelivery as $orderId) {
        $currentMax++;
        $deliveryId = 'DEL-' . str_pad($currentMax, 3, '0', STR_PAD_LEFT);
        $deliveryDate = date('Y-m-d');

        $insert->execute([
            ':delivery_id'   => $deliveryId,
            ':delivery_date' => $deliveryDate,
            ':admin_id'      => $defaultAdminId,
            ':order_id'      => $orderId
        ]);

        $count++;
    }

    echo "✅ $count delivery record(s) created successfully.";
} catch (PDOException $e) {
    echo "❌ Error: " . $e->getMessage();
}
