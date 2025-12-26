<?php
require '../../_base.php';

auth('Customer');

if (!function_exists('local_generate_id')) {
    function local_generate_id($table, $col, $prefix, $pad_length = 3) {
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

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/Apparel4U/index.php');
    exit();
}

if ($_POST['payment_method'] === 'TNG') {
    $phone = $_POST['tng_phone'] ?? '';
    if (!preg_match('/^01[0-9]{8,9}$/', preg_replace('/[^0-9]/', '', $phone))) {
        echo "<script>alert('Invalid Touch \'n Go phone number format.'); window.history.back();</script>";
        exit();
    }
}

$fullname       = $_POST['fullname'] ?? 'Customer';
$address        = $_POST['address'] ?? 'Self Collect';
$payment_method = $_POST['payment_method'] ?? 'COD';
$final_total    = floatval($_POST['final_total'] ?? 0);
$discount       = floatval($_POST['discount_amount'] ?? 0);
$checkout_mode  = $_POST['checkout_mode'] ?? 'cart';

$purchased_keys_str = $_POST['purchased_keys'] ?? '';
$purchased_keys_arr = explode(',', $purchased_keys_str);

$current_user_id = $_user['id'];

try {
    $_db->beginTransaction();
    
    // Check Cart ID
    $stmt = $_db->prepare("SELECT cart_id FROM cart WHERE customer_id = ?");
    $stmt->execute([$current_user_id]);
    $cart_id = $stmt->fetchColumn();

    if (!$cart_id) {
        $cart_id = local_generate_id('cart', 'cart_id', 'CRT-', 3);
        $stmt = $_db->prepare("INSERT INTO cart (cart_id, customer_id) VALUES (?, ?)");
        $stmt->execute([$cart_id, $current_user_id]);
    }

    // Generate Other IDs 
    $order_id   = local_generate_id('order', 'order_id', 'ORD-', 3);
    $pay_id     = local_generate_id('payment', 'payment_id', 'PAY-', 3);
    $del_id     = local_generate_id('delivery', 'delivery_id', 'DEL-', 3);
    $inv_id     = local_generate_id('e_invoice', 'invoice_id', 'INV-', 3);
    $admin_id   = 'ADMN-01';

    $items_to_process = [];
    $total_qty_count = 0;

    if ($checkout_mode == 'buy_now') {
        if (isset($_SESSION['direct_checkout_item'])) {
            $item = $_SESSION['direct_checkout_item'];
            $items_to_process[] = $item;
            $total_qty_count = $item['qty'];
        } else {
            throw new Exception("Session expired. Please try again.");
        }
    } else {
        if (!empty($purchased_keys_arr)) {
            foreach ($purchased_keys_arr as $key) {
                $parts = explode('_', $key);
                if (count($parts) < 3) continue;

                $p_id = $parts[0]; $p_color = $parts[1]; $p_size = $parts[2];

                $sql = "SELECT ci.cart_qty, p.price, p.name, p.product_id
                        FROM cart_item ci
                        JOIN product p ON ci.product_id = p.product_id
                        JOIN product_variant pv ON ci.variant_id = pv.variant_id
                        JOIN product_color pc ON pv.color_id = pc.color_id
                        WHERE ci.cart_id = ? AND p.product_id = ? AND pc.color_name = ? AND pv.size = ?
                        LIMIT 1";

                $stmt_fetch = $_db->prepare($sql);
                $stmt_fetch->execute([$cart_id, $p_id, $p_color, $p_size]);
                $dbItem = $stmt_fetch->fetch(PDO::FETCH_ASSOC);

                if ($dbItem) {
                    $items_to_process[] = [
                        'product_id' => $dbItem['product_id'],
                        'name'       => $dbItem['name'],
                        'price'      => (float)$dbItem['price'],
                        'qty'        => (int)$dbItem['cart_qty'],
                        'color'      => $p_color,
                        'size'       => $p_size
                    ];
                    $total_qty_count += $dbItem['cart_qty'];
                }
            }
        }
    }

    if (empty($items_to_process)) {
        throw new Exception("No items found to checkout.");
    }

    // --- INSERT ORDER ---
    $date_now = date('Y-m-d H:i:s');
    $stmt = $_db->prepare("INSERT INTO `order` (order_id, date_time, total_qty, total_amount, cart_id) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$order_id, $date_now, $total_qty_count, $final_total, $cart_id]);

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

        // Find IDs
        $stmt_color->execute([$color]);
        $color_id = $stmt_color->fetchColumn();
        if (!$color_id) throw new Exception("Color not found: $color");

        $stmt_find_variant->execute([$pid, $color_id, $size]);
        $real_variant_id = $stmt_find_variant->fetchColumn();
        if (!$real_variant_id) throw new Exception("Variant not found: $pid $color $size");

        // Deduct Stock
        $stmt_stock->execute([$qty, $pid, $color_id, $size, $qty]);
        if ($stmt_stock->rowCount() == 0) {
            throw new Exception("Out of Stock: $pid ($color, $size)");
        }

        // Insert Item
        $stmt_item->execute([$order_id, $pid, $qty, $real_variant_id]);
    }

    // --- PAYMENT / DELIVERY / INVOICE ---
    $pay_status = 'Successful';
    $method_map = ['TNG' => 'TNG E-Wallet', 'STRIPE' => 'Credit Card', 'COD' => 'Cash On Delivery', 'BANK' => 'Online Banking'];
    $db_method = $method_map[$payment_method] ?? 'Credit Card';

    $stmt = $_db->prepare("INSERT INTO payment (payment_id, method, status, order_id) VALUES (?, ?, ?, ?)");
    $stmt->execute([$pay_id, $db_method, $pay_status, $order_id]);

    $del_date = date('Y-m-d', strtotime('+3 days'));
    $stmt = $_db->prepare("INSERT INTO delivery (delivery_id, delivery_date, status, admin_id, order_id) VALUES (?, ?, 'Preparing', ?, ?)");
    $stmt->execute([$del_id, $del_date, $admin_id, $order_id]);

    $stmt = $_db->prepare("INSERT INTO e_invoice (invoice_id, balance, payment_id) VALUES (?, ?, ?)");
    $stmt->execute([$inv_id, $final_total, $pay_id]);

    // --- VOUCHER ---
    $voucher_id_used = isset($_POST['voucher_code']) && !empty($_POST['voucher_code']) ? $_POST['voucher_code'] : ($_SESSION['checkout_voucher_code'] ?? null);
    if ($voucher_id_used && $current_user_id) {
        $stmt = $_db->prepare("UPDATE customer_voucher SET is_use = 1 WHERE customer_id = ? AND voucher_id = ?");
        $stmt->execute([$current_user_id, $voucher_id_used]);
        if ($stmt->rowCount() == 0) {
             try {
                $stmt = $_db->prepare("INSERT INTO customer_voucher (customer_id, voucher_id, is_use) VALUES (?, ?, 1)");
                $stmt->execute([$current_user_id, $voucher_id_used]);
             } catch(Exception $e){}
        }
        unset($_SESSION['checkout_voucher_code']);
    }

    // --- CLEANUP CART ---
    if ($checkout_mode == 'cart') {
        $stmt_del = $_db->prepare("DELETE FROM cart_item WHERE cart_id = ? AND variant_id = ?");
        
        foreach ($items_to_process as $item) {
             $pid = $item['product_id']; $color = $item['color']; $size = $item['size'];
             
             $stmt_color->execute([$color]);
             $cid = $stmt_color->fetchColumn();
             $stmt_find_variant->execute([$pid, $cid, $size]);
             $vid = $stmt_find_variant->fetchColumn();
             
             if ($vid) $stmt_del->execute([$cart_id, $vid]);
        }
    } else {
        if (isset($_SESSION['direct_checkout_item'])) unset($_SESSION['direct_checkout_item']);
    }

    $_db->commit();

    if (isset($_SESSION['checkout_mode'])) unset($_SESSION['checkout_mode']);
    if (isset($_SESSION['checkout_keys'])) unset($_SESSION['checkout_keys']);

} catch (Exception $e) {
    if ($_db->inTransaction()) {
        $_db->rollBack();
    }
    die("Order Processing Error: " . $e->getMessage());
}

// Display
$current_date_display = date("d M Y, h:i A");
$display_date   = $current_date_display;
$display_method = $db_method;

$_title = 'Order Confirmed';
include '../../layout/_head.php';
include '../../layout/_shop-header.php';
include '../e-invoice/invoice.php';
?>

<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>

<?php include '../../layout/_foot.php'; ?>