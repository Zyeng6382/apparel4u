<?php
require '../../_base.php';

auth('Customer');

header('Content-Type: application/json');

$action = $_POST['action'] ?? '';

if ($action !== 'save') {
    echo json_encode(['success' => false, 'message' => 'Invalid action']);
    exit;
}

$addr_id   = $_POST['address_id'] ?? '';
$type      = $_POST['address_type'];
$house     = $_POST['house_no'];
$street    = $_POST['street_line'];
$city      = $_POST['city'];
$state     = $_POST['state'];
$zip       = $_POST['postal_code'];

try {
    if ($addr_id) {
        // ========= UPDATE =========
        $stmt = $_db->prepare("
            UPDATE address 
            SET address_type=?, house_no=?, street_line=?, city=?, state=?, postal_code=?
            WHERE address_id=?
        ");

        $stmt->execute([$type, $house, $street, $city, $state, $zip, $addr_id]);
    } else {
        // ========= INSERT =========
        $addr_id = generate_new_id('address', 'address_id', 'ADDR');

        $_db->beginTransaction();

        $stmt = $_db->prepare("
            INSERT INTO address 
            (address_id, address_type, house_no, street_line, city, state, postal_code)
            VALUES (?,?,?,?,?,?,?)
        ");

        $stmt->execute([$addr_id, $type, $house, $street, $city, $state, $zip]);

        $stmt2 = $_db->prepare("
            INSERT INTO customer_address (customer_id, address_id)
            VALUES (?,?)
        ");

        $stmt2->execute([$_user['id'], $addr_id]);

        $_db->commit();
    }

    echo json_encode(['success' => true]);
} catch (Exception $e) {
    if ($_db->inTransaction()) $_db->rollBack();

    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
