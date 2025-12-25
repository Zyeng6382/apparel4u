<?php
require_once __DIR__ . '/../../_base.php';

auth('Customer');

// 1. CHECK SESSION ID
if (!isset($_GET['session_id'])) {
    redirect("/Apparel4U/index.php");
    exit();
}

// 2. GET DATA FROM URL
$fullname       = $_GET['fullname'] ?? 'Customer';
$address        = $_GET['address'] ?? '';
$purchased_keys_str = $_GET['keys'] ?? '';
$discount       = $_GET['discount'] ?? 0;
$payment_method = "Credit Card"; 
$admin_id       = 'ADMN-01';

$purchased_keys_arr = explode(',', $purchased_keys_str);
$current_user_id = $_user['id'] ?? $_user['customer_id'] ?? $_SESSION['user']['id'] ?? null;

$order_id   = generate_new_id('order', 'order_id', 'ORD-');
$pay_id     = generate_new_id('payment', 'payment_id', 'PAY-');
$del_id     = generate_new_id('delivery', 'delivery_id', 'DEL-');
$inv_id     = generate_new_id('e_invoice', 'invoice_id', 'INV-');

// 3. Calculate Amount
$total_amount = 0;
$total_qty = 0;

foreach ($purchased_keys_arr as $key) {
    if (isset($_SESSION['cart'][$key])) {
        $item = $_SESSION['cart'][$key];
        $total_amount += ($item['price'] * $item['qty']);
        $total_qty += $item['qty'];
    }
}

$final_total = ($total_amount + 10) - $discount;

try {
    $_db->beginTransaction();

    // Get current user's cart_id
    $stmt = $_db->prepare("SELECT cart_id FROM cart WHERE customer_id = ? LIMIT 1");
    $stmt->execute([$current_user_id]);
    $cart_row = $stmt->fetch();

    if (!$cart_row) {
        throw new Exception("Cart not found for this customer.");
    }

    $cart_id = $cart_row->cart_id;

    // Insert Order
    $stmt = $_db->prepare("INSERT INTO `order` (order_id, date_time, total_qty, total_amount, cart_id) VALUES (?, NOW(), ?, ?, ?)");
    $stmt->execute([$order_id, $total_qty, $final_total, $cart_id]);

    // Insert Payment
    $stmt = $_db->prepare("INSERT INTO `payment` (payment_id, order_id, method, status) VALUES (?, ?, ?, ?)");
    $stmt->execute([$pay_id, $order_id, $payment_method, 'Successful']);

    // Insert Delivery
    $del_date = date('Y-m-d', strtotime('+3 days'));
    $stmt = $_db->prepare("INSERT INTO `delivery` (delivery_id, delivery_date, status, admin_id, order_id) VALUES (?, ?, 'Preparing', ?, ?)");
    $stmt->execute([$del_id, $del_date, $admin_id, $order_id]);

    // Insert Invoice
    $stmt = $_db->prepare("INSERT INTO `e_invoice` (invoice_id, balance, payment_id) VALUES (?, ?, ?)");
    $stmt->execute([$inv_id, $final_total, $pay_id]);


    // ===================================
    // Process Order Items & Inventory 
    // ===================================
    $stmt_item = $_db->prepare("INSERT INTO order_item (order_id, product_id, order_qty, variant_id) VALUES (?, ?, ?, ?)");
    $stmt_color = $_db->prepare("SELECT color_id FROM product_color WHERE color_name = ? LIMIT 1");
    $stmt_find_variant = $_db->prepare("SELECT variant_id FROM product_variant WHERE product_id = ? AND color_id = ? AND size = ? LIMIT 1");
    $stmt_stock = $_db->prepare("
        UPDATE product_variant 
        SET product_qty = product_qty - ? 
        WHERE product_id = ? AND color_id = ? AND size = ? AND product_qty >= ?
    ");

    if (isset($_SESSION['cart'])) {
        foreach ($purchased_keys_arr as $k) {
            if (isset($_SESSION['cart'][$k])) {
                $item = $_SESSION['cart'][$k];
                
                $pid   = $item['product_id'];
                $qty   = $item['qty'];
                $color = $item['color']; 
                $size  = $item['size']; 

                // --- Get Color ID ---
                $stmt_color->execute([$color]);
                $color_id = $stmt_color->fetchColumn();

                if (!$color_id) {
                    die("Stripe Success Error: Cannot find Color ID for '$color'.");
                }

                // --- Get Variant ID ---
                $stmt_find_variant->execute([$pid, $color_id, $size]);
                $real_variant_id = $stmt_find_variant->fetchColumn();

                if (!$real_variant_id) {
                    die("Stripe Success Error: Cannot find Variant ID for Product: $pid, Color: $color, Size: $size.");
                }

                // --- Deduct Inventory ---
                $stmt_stock->execute([$qty, $pid, $color_id, $size, $qty]);

                // --- Save order_item ---
                $stmt_item->execute([$order_id, $pid, $qty, $real_variant_id]);
            }
        }
    }

    // Clear Cart 
    $stmt = $_db->prepare("DELETE FROM cart_item WHERE cart_id = ?");
    $stmt->execute([$cart_id]);

    $voucher_code_used = $_GET['voucher'] ?? '';

    if (!empty($voucher_code_used) && $voucher_code_used !== 'DISCOUNT' && $current_user_id) {
        
        $stmt_voucher = $_db->prepare("UPDATE customer_voucher SET is_use = 1 WHERE customer_id = ? AND voucher_id = ?");
        $stmt_voucher->execute([$current_user_id, $voucher_code_used]);

        if ($stmt_voucher->rowCount() == 0) {
            try {
                $stmt_insert_v = $_db->prepare("INSERT INTO customer_voucher (customer_id, voucher_id, is_use) VALUES (?, ?, 1)");
                $stmt_insert_v->execute([$current_user_id, $voucher_code_used]);
            } catch (Exception $e) {
            }
        }
    }

    $_db->commit();

    foreach ($purchased_keys_arr as $keyToDelete) {
       if (isset($_SESSION['cart'][$keyToDelete])) {
           unset($_SESSION['cart'][$keyToDelete]);
       }
    }

} catch (Exception $e) {
    if ($_db->inTransaction()) {
        $_db->rollBack();
    }
    die("Order Processing Error: " . $e->getMessage());
}

$current_date = date("d M Y, h:i A");
$current_date_display = $current_date;
$db_method            = $payment_method;
$display_date   = $current_date;
$display_method = $payment_method;

$_title = 'Payment Successful';
include_once '../../layout/_head.php';
include_once '../../layout/_shop-header.php';
include_once '../e-invoice/invoice.php'; 
?>

<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>

<?php include '../../layout/_foot.php'; ?>