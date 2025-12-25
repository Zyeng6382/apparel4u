<?php
require '../../_base.php';

auth('Customer');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/Apparel4U/index.php');
    exit();
}

if ($_POST['payment_method'] === 'TNG') {
    $phone = $_POST['tng_phone'] ?? '';

    if (!function_exists('is_phone')) {
        function is_phone($v)
        {
            return preg_match('/^01[0-9]{8,9}$/', preg_replace('/[^0-9]/', '', $v));
        }
    }

    if (!is_phone($phone)) {
        echo "<script>
            alert('Invalid Touch \'n Go phone number format.');
            window.history.back();
        </script>";

        exit();
    }
}

$fullname       = $_POST['fullname'] ?? 'Customer';
$address        = $_POST['address'] ?? 'Self Collect';
$payment_method = $_POST['payment_method'] ?? 'COD';
$final_total    = floatval($_POST['final_total'] ?? 0);
$discount       = floatval($_POST['discount_amount'] ?? 0);
$purchased_keys_str = $_POST['purchased_keys'] ?? '';
$purchased_keys_arr = explode(',', $purchased_keys_str);

// Ensure we have a User ID
$current_user_id = $_user['id'];

try {
    $_db->beginTransaction();

    // --- CHECK CART ID ---
    $stmt = $_db->prepare("SELECT cart_id FROM cart WHERE customer_id = ?");
    $stmt->execute([$current_user_id]);
    $cart_id = $stmt->fetchColumn();

    if (!$cart_id) {
        $cart_id = generate_new_id('cart', 'cart_id', 'CRT-');
        $stmt = $_db->prepare("INSERT INTO cart (cart_id, customer_id) VALUES (?, ?)");
        $stmt->execute([$cart_id, $current_user_id]);
    }

    // --- GENERATE IDs ---
    $order_id   = generate_new_id('order', 'order_id', 'ORD-');
    $pay_id     = generate_new_id('payment', 'payment_id', 'PAY-');
    $del_id     = generate_new_id('delivery', 'delivery_id', 'DEL-');
    $inv_id     = generate_new_id('e_invoice', 'invoice_id', 'INV-');
    $admin_id   = 'ADMN-01';

    // --- CALCULATE TOTAL QTY ---
    $total_qty_count = 0;
    if (isset($_SESSION['cart'])) {
        foreach ($purchased_keys_arr as $k) {
            if (isset($_SESSION['cart'][$k])) {
                $total_qty_count += $_SESSION['cart'][$k]['qty'];
            }
        }
    }

    // --- INSERT ORDER ---
    $date_now = date('Y-m-d H:i:s');

    $stmt = $_db->prepare("INSERT INTO `order` (order_id, date_time, total_qty, total_amount, cart_id) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$order_id, $date_now, $total_qty_count, $final_total, $cart_id]);

    // --- INSERT ORDER ITEMS & DEDUCT STOCK ---
   if (isset($_SESSION['cart'])) {
        
        $stmt_item = $_db->prepare("INSERT INTO order_item (order_id, product_id, order_qty, variant_id) VALUES (?, ?, ?, ?)");
        $stmt_color = $_db->prepare("SELECT color_id FROM product_color WHERE color_name = ? LIMIT 1");
        
        $stmt_find_variant = $_db->prepare("SELECT variant_id FROM product_variant WHERE product_id = ? AND color_id = ? AND size = ? LIMIT 1");

        $stmt_stock = $_db->prepare("
            UPDATE product_variant 
            SET product_qty = product_qty - ? 
            WHERE product_id = ? AND color_id = ? AND size = ? AND product_qty >= ?
        ");

        foreach ($purchased_keys_arr as $k) {
            if (isset($_SESSION['cart'][$k])) {
                $item = $_SESSION['cart'][$k];
                $pid   = $item['product_id'];
                $qty   = $item['qty'];
                $color = $item['color']; 
                $size  = $item['size'];

                $stmt_color->execute([$color]);
                $color_id = $stmt_color->fetchColumn();

                if (!$color_id) {
                    die("Error: Color not found in DB. Color: $color");
                }

                $stmt_find_variant->execute([$pid, $color_id, $size]);
                $real_variant_id = $stmt_find_variant->fetchColumn();

                if (!$real_variant_id) {
                    die("Data Error: Cannot find Variant ID for Product: $pid, Color: $color (ID: $color_id), Size: $size. Please remove this item from cart and add again.");
                }

                $stmt_stock->execute([$qty, $pid, $color_id, $size, $qty]);
                
                if ($stmt_stock->rowCount() == 0) {
                     throw new Exception("Stock update failed (Out of stock) for: $pid - $color - $size");
                }

                try {
                    $stmt_item->execute([$order_id, $pid, $qty, $real_variant_id]);
                } catch (Exception $e) {
                    die("Insert Error: " . $e->getMessage() . " | Variant ID was: " . var_export($real_variant_id, true));
                }
            }
        }
    }
    // --- PAYMENT ---
    $pay_status = ($payment_method == 'COD') ? 'Successful' : 'Successful';
    $method_map = [
        'TNG' => 'TNG E-Wallet',
        'STRIPE' => 'Credit Card',
        'COD' => 'Cash On Delivery',
        'BANK' => 'Online Banking'
    ];

    $db_method = $method_map[$payment_method] ?? 'Credit Card';

    $stmt = $_db->prepare("INSERT INTO payment (payment_id, method, status, order_id) VALUES (?, ?, ?, ?)");
    $stmt->execute([$pay_id, $db_method, $pay_status, $order_id]);

    $voucher_id_used = isset($_POST['voucher_code']) && !empty($_POST['voucher_code'])
        ? $_POST['voucher_code']
        : ($_SESSION['checkout_voucher_code'] ?? null);

    if ($voucher_id_used && $current_user_id) {
        $stmt = $_db->prepare("UPDATE customer_voucher SET is_use = 1 WHERE customer_id = ? AND voucher_id = ?");
        $stmt->execute([$current_user_id, $voucher_id_used]);

        if ($stmt->rowCount() == 0) {
            $stmt_insert = $_db->prepare("INSERT INTO customer_voucher (customer_id, voucher_id, is_use) VALUES (?, ?, 1)");
            $stmt_insert->execute([$current_user_id, $voucher_id_used]);
        }

        unset($_SESSION['checkout_voucher_code']);
    }

    // --- DELIVERY ---
    $del_date = date('Y-m-d', strtotime('+3 days'));

    $stmt = $_db->prepare("INSERT INTO delivery (delivery_id, delivery_date, status, admin_id, order_id) VALUES (?, ?, 'Preparing', ?, ?)");
    $stmt->execute([$del_id, $del_date, $admin_id, $order_id]);

    // --- INVOICE ---
    $stmt = $_db->prepare("INSERT INTO e_invoice (invoice_id, balance, payment_id) VALUES (?, ?, ?)");
    $stmt->execute([$inv_id, $final_total, $pay_id]);

    $_db->commit();
} catch (Exception $e) {
    $_db->rollBack();
    die("Error creating order: " . $e->getMessage());
}

// --- CLEANUP CART ---
if (isset($_SESSION['cart']) && !empty($_SESSION['cart'])) {
    foreach ($purchased_keys_arr as $keyToDelete) {
        if (isset($_SESSION['cart'][$keyToDelete])) {
            unset($_SESSION['cart'][$keyToDelete]);
        }
    }
}

// Formatting for display (Invoice)
$current_date_display = date("d M Y, h:i A");
$display_date   = $current_date_display;
$display_method = $db_method;

$_title = 'Order Confirmed';
include '../../layout/_head.php';
include '../../layout/_shop-header.php';

// Ensure this path is correct relative to this file
include '../e-invoice/invoice.php';
?>

<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>

<?php include '../../layout/_foot.php'; ?>