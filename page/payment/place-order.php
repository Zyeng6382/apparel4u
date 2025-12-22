<?php
//page/payment/place_order.php
require '../../_base.php';

auth('Customer');

if ($_SERVER['REQUEST_METHOD'] == 'POST' && $_POST['payment_method'] === 'TNG') {
    $phone = $_POST['tng_phone'];

    if (!is_phone($phone)) {
        $_SESSION['error'] = "Invalid Touch 'n Go phone number format.";
        header("Location: javascript:history.back()");
    }


    function generate_next_id($pdo, $prefix, $table, $column)
    {
        $stmt = $pdo->prepare("SELECT $column FROM `$table` 
                               WHERE $column REGEXP ? 
                               ORDER BY LENGTH($column) DESC, $column DESC 
                               LIMIT 1");

        $pattern = "^" . $prefix . "-[0-9]+$";
        $stmt->execute([$pattern]);

        $last_id = $stmt->fetchColumn();

        if ($last_id) {
            $num = intval(substr($last_id, strlen($prefix) + 1));
            $new_num = $num + 1;
        } else {
            $new_num = 1;
        }
        return sprintf("%s-%03d", $prefix, $new_num);
    }

    // GET POST DATA
    $fullname       = $_POST['fullname'] ?? 'Customer';
    $address        = $_POST['address'] ?? 'Self Collect';
    $payment_method = $_POST['payment_method'] ?? 'COD';

    $final_total    = floatval($_POST['final_total'] ?? 0);
    $discount       = floatval($_POST['discount_amount'] ?? 0);

    $purchased_keys_str = $_POST['purchased_keys'] ?? '';
    $purchased_keys_arr = explode(',', $purchased_keys_str);

    $current_user_id = $_user['user_id'];

    try {
        $_db->beginTransaction();

        $stmt = $_db->prepare("SELECT cart_id FROM cart WHERE customer_id = ?");
        $stmt->execute([$current_user_id]);
        $cart_id = $stmt->fetchColumn();

        if (!$cart_id) {
            $cart_id = generate_next_id($_db, 'CRT', 'cart', 'cart_id');
            $stmt = $_db->prepare("INSERT INTO cart (cart_id, customer_id) VALUES (?, ?)");
            $stmt->execute([$cart_id, $current_user_id]);
        }

        // Generate ID
        $order_id   = generate_next_id($_db, 'ORD', 'order', 'order_id');
        $pay_id     = generate_next_id($_db, 'PAY', 'payment', 'payment_id');
        $del_id     = generate_next_id($_db, 'DEL', 'delivery', 'delivery_id');
        $inv_id     = generate_next_id($_db, 'INV', 'e_invoice', 'invoice_id');

        $admin_id   = 'ADMN-01';

        // Order
        $total_qty_count = 0;
        if (isset($_SESSION['cart'])) {
            foreach ($purchased_keys_arr as $k) {
                if (isset($_SESSION['cart'][$k])) {
                    $total_qty_count += $_SESSION['cart'][$k]['qty'];
                }
            }
        }

        $date_now = date('Y-m-d H:i:s');
        $stmt = $_db->prepare("INSERT INTO `order` (order_id, date_time, total_qty, total_amount, cart_id) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$order_id, $date_now, $total_qty_count, $final_total, $cart_id]);

        // Order_Item
        if (isset($_SESSION['cart'])) {
            $stmt_item = $_db->prepare("INSERT INTO order_item (order_id, product_id, order_qty) VALUES (?, ?, ?)");
            $stmt_color = $_db->prepare("SELECT color_id FROM product_color WHERE color_name = ? LIMIT 1");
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

                    if ($color_id) {
                        $stmt_stock->execute([$qty, $pid, $color_id, $size, $qty]);

                        if ($stmt_stock->rowCount() == 0) {
                            throw new Exception("Stock update failed (Out of stock) for: $pid - $color - $size");
                        }
                    } else {
                    }
                    $stmt_item->execute([$order_id, $pid, $qty]);
                }
            }
        }

        // Payment
        $pay_status = ($payment_method == 'COD') ? 'Unsuccessful' : 'Successful';
        if ($payment_method == 'COD') $pay_status = 'Successful';

        $voucher_id_used = isset($_POST['voucher_code']) ? intval($_POST['voucher_code']) : 0;

        if ($voucher_id_used > 0 && !empty($current_user_id)) {
            try {
                // Update the specific voucher for this customer to "Used"
                $stmt = $_db->prepare("
                UPDATE customer_voucher 
                SET is_use = 1 
                WHERE customer_id = ? AND voucher_id = ?
            ");
                $stmt->execute([$current_user_id, $voucher_id_used]);
            } catch (Exception $e) {
                error_log("DB Update Error: " . $e->getMessage());
            }
        }

        $method_map = [
            'TNG' => 'TNG E-Wallet',
            'STRIPE' => 'Credit Card',
            'COD' => 'Cash On Delivery'
        ];
        $db_method = $method_map[$payment_method] ?? 'Credit Card';

        $stmt = $_db->prepare("INSERT INTO payment (payment_id, method, status, order_id) VALUES (?, ?, ?, ?)");
        $stmt->execute([$pay_id, $db_method, $pay_status, $order_id]);

        // Delivery
        $del_date = date('Y-m-d', strtotime('+3 days'));
        $stmt = $_db->prepare("INSERT INTO delivery (delivery_id, delivery_date, status, admin_id, order_id) VALUES (?, ?, 'Preparing', ?, ?)");
        $stmt->execute([$del_id, $del_date, $admin_id, $order_id]);

        //Invoice
        $stmt = $_db->prepare("INSERT INTO e_invoice (invoice_id, balance, payment_id) VALUES (?, ?, ?)");
        $stmt->execute([$inv_id, $final_total, $pay_id]);

        $_db->commit();
    } catch (Exception $e) {
        $_db->rollBack();
        die("Error creating order: " . $e->getMessage());
    }

    if (isset($_SESSION['cart']) && !empty($_SESSION['cart'])) {
        foreach ($purchased_keys_arr as $keyToDelete) {
            if (isset($_SESSION['cart'][$keyToDelete])) {
                unset($_SESSION['cart'][$keyToDelete]);
            }
        }
    }

    // Formatting for display
    $current_date_display = date("d M Y, h:i A");
}

$display_date   = $current_date_display; 
$display_method = $db_method;

$_title = 'Order Confirmed | Apparel4U';
include '../../layout/_shop-header.php';
include '../../page/e-invoice/invoice.php';
?>

<link rel="stylesheet" href="../../css/shop.css">

<?php include '../../layout/_foot.php'; ?>