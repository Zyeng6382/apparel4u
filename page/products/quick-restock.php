<?php
require '../../_base.php';

auth('Admin');

// 1. Get JSON Input
$input = json_decode(file_get_contents('php://input'), true);
$sku = $input['sku'] ?? '';
$addQty = intval($input['qty'] ?? 0);

if (empty($sku) || $addQty <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid input']);
    exit;
}

try {
    // 2. Update Stock (Add to existing)
    $stmt = $_db->prepare("UPDATE product_variant SET product_qty = product_qty + ? WHERE sku = ?");
    $stmt->execute([$addQty, $sku]);

    if ($stmt->rowCount() > 0) {
        // 3. Get New Total (to update UI)
        $stmt = $_db->prepare("SELECT product_qty FROM product_variant WHERE sku = ?");
        $stmt->execute([$sku]);
        $newTotal = $stmt->fetchColumn();

        echo json_encode(['status' => 'success', 'new_total' => $newTotal]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'SKU not found']);
    }
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
