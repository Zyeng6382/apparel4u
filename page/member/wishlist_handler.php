<?php
// page/member/wishlist_handler.php
include '../../_base.php'; 

header('Content-Type: application/json');

// 1. MOCK USER (Replace with session if available)
// We use the same ID you used in checkout.php
$customer_id = 'CUS-025'; 

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['product_id'])) {
    
    $product_id = $_POST['product_id'];
    
    // 2. CHECK IF ALREADY FAVORITED
    $stmt = $_db->prepare("SELECT wishlist_id FROM wishlist WHERE customer_id = ? AND product_id = ?");
    $stmt->execute([$customer_id, $product_id]);
    $exists = $stmt->fetch();
    
    if ($exists) {
        // REMOVE (Unlike)
        $delete = $_db->prepare("DELETE FROM wishlist WHERE wishlist_id = ?");
        $delete->execute([$exists->wishlist_id]);
        echo json_encode(['status' => 'removed']);
    } else {
        // ADD (Like)
        $insert = $_db->prepare("INSERT INTO wishlist (customer_id, product_id) VALUES (?, ?)");
        $insert->execute([$customer_id, $product_id]);
        echo json_encode(['status' => 'added']);
    }
    exit();
}
?>