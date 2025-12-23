<?php
// page/member/stripe_success.php
require '../../_base.php';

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

$order_id   = generate_next_id($_db, 'ORD', 'order', 'order_id');
$pay_id     = generate_next_id($_db, 'PAY', 'payment', 'payment_id');
$del_id     = generate_next_id($_db, 'DEL', 'delivery', 'delivery_id');
$inv_id     = generate_next_id($_db, 'INV', 'e_invoice', 'invoice_id');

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

    // Order table
    $stmt = $_db->prepare("INSERT INTO `order` (order_id, date_time, total_qty, total_amount, cart_id) VALUES (?, NOW(), ?, ?, ?)");
    $stmt->execute([$order_id, $total_qty, $final_total, $cart_id]);

    // Payment table
    $stmt = $_db->prepare("INSERT INTO payment (payment_id, order_id, method, status) VALUES (?, ?, ?, ?)");
    $stmt->execute([$pay_id, $order_id, $payment_method, 'Successful']);

    // Delivery Table 
    $del_date = date('Y-m-d', strtotime('+3 days'));
    $stmt = $_db->prepare("INSERT INTO delivery (delivery_id, delivery_date, status, admin_id, order_id) VALUES (?, ?, 'Preparing', ?, ?)");
    $stmt->execute([$del_id, $del_date, $admin_id, $order_id]);

    // Invoice Table 
    $stmt = $_db->prepare("INSERT INTO e_invoice (invoice_id, balance, payment_id) VALUES (?, ?, ?)");
    $stmt->execute([$inv_id, $final_total, $pay_id]);

    // Process Order Items & Inventory
    foreach ($purchased_keys_arr as $key) {
        if (isset($_SESSION['cart'][$key])) {
            $item = $_SESSION['cart'][$key];

            // Insert order_item
            $stmt = $_db->prepare("INSERT INTO order_item (order_id, product_id, order_qty) VALUES (?, ?, ?)");
            $stmt->execute([$order_id, $item['product_id'], $item['qty']]);

            // Deduct Inventory
            $stmt = $_db->prepare("
                UPDATE product_variant pv
                JOIN product_color pc ON pv.color_id = pc.color_id
                SET pv.product_qty = pv.product_qty - ?
                WHERE pv.product_id = ? AND pc.color_name = ? AND pv.size = ?
            ");
            $stmt->execute([$item['qty'], $item['product_id'], $item['color'], $item['size']]);
        }
    }

    // Clear Cart Items
    $stmt = $_db->prepare("DELETE FROM cart_item WHERE cart_id = ?");
    $stmt->execute([$cart_id]);

    $_db->commit();
    $_SESSION['cart'] = [];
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
include '../../layout/_head.php';
include '../../layout/_shop-header.php';
include '../../page/e-invoice/invoice.php'
?>

<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>

<?php include '../../layout/_foot.php'; ?>