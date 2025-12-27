<?php
require_once __DIR__ . '/../../_base.php';

auth('Customer');

if (!function_exists('local_generate_id')) {
    function local_generate_id($table, $col, $prefix, $pad_length = 3)
    {
        global $_db;

        $stmt = $_db->query("SELECT $col FROM `$table` WHERE $col LIKE '$prefix%' ORDER BY length($col) DESC, $col DESC LIMIT 1");
        $last_id = $stmt->fetchColumn();

        if ($last_id) {
            $num = (int)str_replace($prefix, '', $last_id);
            $new_num = $num + 1;
        } else {
            $new_num = 1;
        }

        return $prefix . str_pad($new_num, $pad_length, '0', STR_PAD_LEFT);
    }
}

// // 1. CHECK PARAMS
// if (!isset($_GET['session_id'])) {
//     redirect("/Apparel4U/index.php");
//     exit();
// }

// 2. GET DATA FROM URL
$fullname       = $_GET['fullname'] ?? 'Customer';
$address        = $_GET['address'] ?? '';
$purchased_keys_str = $_GET['keys'] ?? '';
$discount       = $_GET['discount'] ?? 0;
$checkout_mode  = $_GET['mode'] ?? 'cart';
$voucher_code_used = $_GET['voucher'] ?? '';

$payment_method = "Credit Card";
$admin_id       = 'ADMN-01';

$purchased_keys_arr = explode(',', $purchased_keys_str);
$current_user_id = $_user['id'];


try {
    // Check / Create Cart ID
    $stmt = $_db->prepare("SELECT cart_id FROM cart WHERE customer_id = ?");
    $stmt->execute([$current_user_id]);
    $cart_id = $stmt->fetchColumn();

    if (!$cart_id) {
        $cart_id = local_generate_id('cart', 'cart_id', 'CRT-');
        $stmt = $_db->prepare("INSERT INTO cart (cart_id, customer_id) VALUES (?, ?)");
        $stmt->execute([$cart_id, $current_user_id]);
    }

    // Generate Order / Pay / Del / Inv IDs
    $order_id   = local_generate_id('order', 'order_id', 'ORD-');
    $pay_id     = local_generate_id('payment', 'payment_id', 'PAY-');
    $del_id     = local_generate_id('delivery', 'delivery_id', 'DEL-');
    $inv_id     = local_generate_id('e_invoice', 'invoice_id', 'INV-');

    $items_to_process = [];
    $total_amount = 0;
    $total_qty = 0;

    if ($checkout_mode == 'buy_now') {
        // === Buy Now  ===
        if (isset($_SESSION['direct_checkout_item'])) {
            $item = $_SESSION['direct_checkout_item'];
            $items_to_process[] = $item;

            $total_amount += ($item['price'] * $item['qty']);
            $total_qty += $item['qty'];
        } else {
            die("Error: Session expired. Please return to cart.");
        }
    } else {
        // === Cart Mode ===
        foreach ($purchased_keys_arr as $key) {
            // Key: PDT-001_Red_S
            $parts = explode('_', $key);
            if (count($parts) < 3) continue;

            $p_id = $parts[0];
            $p_color = $parts[1];
            $p_size = $parts[2];

            $sql = "SELECT ci.cart_qty, p.price, p.name, p.product_id
                    FROM cart_item ci
                    JOIN product p ON ci.product_id = p.product_id
                    JOIN product_variant pv ON ci.variant_id = pv.variant_id
                    JOIN product_color pc ON pv.color_id = pc.color_id
                    WHERE ci.cart_id = ? AND p.product_id = ? AND pc.color_name = ? AND pv.size = ?
                    LIMIT 1";

            $stmt = $_db->prepare($sql);
            $stmt->execute([$cart_id, $p_id, $p_color, $p_size]);
            $dbItem = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($dbItem) {
                $itemData = [
                    'product_id' => $dbItem['product_id'],
                    'name'       => $dbItem['name'],
                    'price'      => (float)$dbItem['price'],
                    'qty'        => (int)$dbItem['cart_qty'],
                    'color'      => $p_color,
                    'size'       => $p_size
                ];
                $items_to_process[] = $itemData;

                $total_amount += ($itemData['price'] * $itemData['qty']);
                $total_qty += $itemData['qty'];
            }
        }
    }

    if (empty($items_to_process)) {
        throw new Exception("No items found to process.");
    }

    $final_total = ($total_amount + 10) - $discount;

    if (!$_db->inTransaction()) {
        $_db->beginTransaction();
    }

    // --- INSERT ORDER ---
    $stmt = $_db->prepare("INSERT INTO `order` (order_id, date_time, total_qty, total_amount, cart_id) VALUES (?, NOW(), ?, ?, ?)");
    $stmt->execute([$order_id, $total_qty, $final_total, $cart_id]);

    // --- INSERT ORDER ITEMS & DEDUCT STOCK ---
    $stmt_item = $_db->prepare("INSERT INTO order_item (order_id, product_id, order_qty, variant_id) VALUES (?, ?, ?, ?)");
    $stmt_color = $_db->prepare("SELECT color_id FROM product_color WHERE color_name = ? LIMIT 1");
    $stmt_find_variant = $_db->prepare("SELECT variant_id FROM product_variant WHERE product_id = ? AND color_id = ? AND size = ? LIMIT 1");
    $stmt_stock = $_db->prepare("UPDATE product_variant SET product_qty = product_qty - ? WHERE product_id = ? AND color_id = ? AND size = ? AND product_qty >= ?");

    foreach ($items_to_process as $item) {
        $pid   = $item['product_id'];
        $qty   = $item['qty'];
        $color = $item['color'];
        $size  = $item['size'];

        // 1. Get IDs
        $stmt_color->execute([$color]);
        $color_id = $stmt_color->fetchColumn();
        if (!$color_id) throw new Exception("Color not found: $color");

        $stmt_find_variant->execute([$pid, $color_id, $size]);
        $real_variant_id = $stmt_find_variant->fetchColumn();
        if (!$real_variant_id) throw new Exception("Variant not found: $pid $color $size");

        // 2. Deduct Stock
        $stmt_stock->execute([$qty, $pid, $color_id, $size, $qty]);
        if ($stmt_stock->rowCount() == 0) {
            throw new Exception("Stock update failed (Out of stock) for: $pid $color $size");
        }

        // 3. Insert Order Item
        $stmt_item->execute([$order_id, $pid, $qty, $real_variant_id]);
    }

    // --- PAYMENT / DELIVERY / INVOICE ---
    $stmt = $_db->prepare("INSERT INTO `payment` (payment_id, order_id, method, status) VALUES (?, ?, ?, ?)");
    $stmt->execute([$pay_id, $order_id, $payment_method, 'Successful']);

    $del_date = date('Y-m-d', strtotime('+3 days'));
    $stmt = $_db->prepare("INSERT INTO `delivery` (delivery_id, delivery_date, status, admin_id, order_id) VALUES (?, ?, 'Preparing', ?, ?)");
    $stmt->execute([$del_id, $del_date, $admin_id, $order_id]);

    $stmt = $_db->prepare("INSERT INTO `e_invoice` (invoice_id, balance, payment_id) VALUES (?, ?, ?)");
    $stmt->execute([$inv_id, $final_total, $pay_id]);

    // --- VOUCHER ---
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

    // --- CLEANUP CART ---
    if ($checkout_mode == 'buy_now') {
        if (isset($_SESSION['direct_checkout_item'])) {
            unset($_SESSION['direct_checkout_item']);
        }
    } else {
        $stmt_del = $_db->prepare("DELETE FROM cart_item WHERE cart_id = ? AND variant_id = ?");

        foreach ($items_to_process as $item) {
            $pid = $item['product_id'];
            $color = $item['color'];
            $size = $item['size'];

            $stmt_color->execute([$color]);
            $cid = $stmt_color->fetchColumn();
            $stmt_find_variant->execute([$pid, $cid, $size]);
            $vid = $stmt_find_variant->fetchColumn();

            if ($vid) $stmt_del->execute([$cart_id, $vid]);
        }
    }

    $_db->commit();

    // Clear Sessions
    if (isset($_SESSION['checkout_mode'])) unset($_SESSION['checkout_mode']);
    if (isset($_SESSION['checkout_keys'])) unset($_SESSION['checkout_keys']);
    if (isset($_SESSION['checkout_voucher_code'])) unset($_SESSION['checkout_voucher_code']);
} catch (Exception $e) {
    if ($_db->inTransaction()) {
        $_db->rollBack();
    }
    die("Order Processing Error: " . $e->getMessage());
}

// Display Variables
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