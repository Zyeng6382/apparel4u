<?php
require_once __DIR__ . '/../../_base.php';

auth('Customer');

// 1. CHECK PARAMS
if (!isset($_GET['session_id'])) {
    redirect("/Apparel4U/index.php");
    exit();
}

// 2. GET DATA FROM URL
$fullname       = $_GET['fullname'] ?? 'Customer';
$address        = $_GET['address'] ?? '';
$purchased_keys_str = $_GET['keys'] ?? '';
$discount       = $_GET['discount'] ?? 0;
// 【新增】获取模式，默认是 cart
$checkout_mode  = $_GET['mode'] ?? 'cart'; 
$voucher_code_used = $_GET['voucher'] ?? '';

$payment_method = "Credit Card"; 
$admin_id       = 'ADMN-01';

$purchased_keys_arr = explode(',', $purchased_keys_str);
$current_user_id = $_user['id'];

$order_id   = generate_new_id('order', 'order_id', 'ORD-');
$pay_id     = generate_new_id('payment', 'payment_id', 'PAY-');
$del_id     = generate_new_id('delivery', 'delivery_id', 'DEL-');
$inv_id     = generate_new_id('e_invoice', 'invoice_id', 'INV-');

// ==========================================
// 3. 准备商品数据 (Fix: 支持 DB Cart 和 Session)
// ==========================================
$items_to_process = [];
$total_amount = 0;
$total_qty = 0;

if ($checkout_mode == 'buy_now') {
    // === 场景 A: Buy Now (读 Session) ===
    if (isset($_SESSION['direct_checkout_item'])) {
        $item = $_SESSION['direct_checkout_item'];
        $items_to_process[] = $item;
        
        $total_amount += ($item['price'] * $item['qty']);
        $total_qty += $item['qty'];
    } else {
        // 如果 Session 丢失，尝试从 URL keys 恢复 (备用方案，略)
        // 这里简单处理，如果丢失则报错
        die("Error: Session expired. Please try again.");
    }
} else {
    // === 场景 B: 购物车 (读 Database) ===
    // 必须去数据库查，因为 Session['cart'] 已经废弃了
    
    // 1. 拿 Cart ID
    $stmt = $_db->prepare("SELECT cart_id FROM cart WHERE customer_id = ? LIMIT 1");
    $stmt->execute([$current_user_id]);
    $cart_row = $stmt->fetch();
    
    if ($cart_row) {
        $myCartId = $cart_row->cart_id;
        
        // 2. 循环 URL 里的 Keys 去数据库找商品
        foreach ($purchased_keys_arr as $key) {
            // key: PDT-001_Red_S
            $parts = explode('_', $key);
            if(count($parts) < 3) continue;
            
            $p_id = $parts[0];
            $p_color = $parts[1];
            $p_size = $parts[2];
            
            // 联表查询获取价格、数量等
            $sql = "SELECT ci.cart_qty, p.price, p.name, p.product_id
                    FROM cart_item ci
                    JOIN product p ON ci.product_id = p.product_id
                    JOIN product_variant pv ON ci.variant_id = pv.variant_id
                    JOIN product_color pc ON pv.color_id = pc.color_id
                    WHERE ci.cart_id = ? AND p.product_id = ? AND pc.color_name = ? AND pv.size = ?
                    LIMIT 1";
            
            $stmt = $_db->prepare($sql);
            $stmt->execute([$myCartId, $p_id, $p_color, $p_size]);
            $dbItem = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($dbItem) {
                // 构建统一格式
                $itemData = [
                    'product_id' => $dbItem['product_id'],
                    'name'       => $dbItem['name'],
                    'price'      => $dbItem['price'],
                    'qty'        => $dbItem['cart_qty'],
                    'color'      => $p_color,
                    'size'       => $p_size
                ];
                $items_to_process[] = $itemData;
                
                $total_amount += ($itemData['price'] * $itemData['qty']);
                $total_qty += $itemData['qty'];
            }
        }
    }
}

// 最终金额计算
$final_total = ($total_amount + 10) - $discount;


// ==========================================
// 4. 开始事务处理
// ==========================================
try {
    $_db->beginTransaction();

    // --- 确保 Cart ID 存在 ---
    $stmt = $_db->prepare("SELECT cart_id FROM cart WHERE customer_id = ? LIMIT 1");
    $stmt->execute([$current_user_id]);
    $cart_row = $stmt->fetch();

    if (!$cart_row) {
         // 极少发生，但也防一手
         $cart_id = generate_new_id('cart', 'cart_id', 'CRT-');
         $stmt = $_db->prepare("INSERT INTO cart (cart_id, customer_id) VALUES (?, ?)");
         $stmt->execute([$cart_id, $current_user_id]);
    } else {
        $cart_id = $cart_row->cart_id;
    }

    // --- 插入 Order ---
    $stmt = $_db->prepare("INSERT INTO `order` (order_id, date_time, total_qty, total_amount, cart_id) VALUES (?, NOW(), ?, ?, ?)");
    $stmt->execute([$order_id, $total_qty, $final_total, $cart_id]);

    // --- 插入 Payment ---
    $stmt = $_db->prepare("INSERT INTO `payment` (payment_id, order_id, method, status) VALUES (?, ?, ?, ?)");
    $stmt->execute([$pay_id, $order_id, $payment_method, 'Successful']);

    // --- 插入 Delivery ---
    $del_date = date('Y-m-d', strtotime('+3 days'));
    $stmt = $_db->prepare("INSERT INTO `delivery` (delivery_id, delivery_date, status, admin_id, order_id) VALUES (?, ?, 'Preparing', ?, ?)");
    $stmt->execute([$del_id, $del_date, $admin_id, $order_id]);

    // --- 插入 Invoice ---
    $stmt = $_db->prepare("INSERT INTO `e_invoice` (invoice_id, balance, payment_id) VALUES (?, ?, ?)");
    $stmt->execute([$inv_id, $final_total, $pay_id]);

    // ===================================
    // 处理库存 & 订单商品 (Process Items)
    // ===================================
    $stmt_item = $_db->prepare("INSERT INTO order_item (order_id, product_id, order_qty, variant_id) VALUES (?, ?, ?, ?)");
    $stmt_color = $_db->prepare("SELECT color_id FROM product_color WHERE color_name = ? LIMIT 1");
    $stmt_find_variant = $_db->prepare("SELECT variant_id FROM product_variant WHERE product_id = ? AND color_id = ? AND size = ? LIMIT 1");
    $stmt_stock = $_db->prepare("
        UPDATE product_variant 
        SET product_qty = product_qty - ? 
        WHERE product_id = ? AND color_id = ? AND size = ? AND product_qty >= ?
    ");

    // 循环我们准备好的数据 (不再循环 Session)
    foreach ($items_to_process as $item) {
        $pid   = $item['product_id'];
        $qty   = $item['qty'];
        $color = $item['color']; 
        $size  = $item['size']; 

        // 1. Get Color ID
        $stmt_color->execute([$color]);
        $color_id = $stmt_color->fetchColumn();
        if (!$color_id) die("Error: Color not found: $color");

        // 2. Get Variant ID
        $stmt_find_variant->execute([$pid, $color_id, $size]);
        $real_variant_id = $stmt_find_variant->fetchColumn();
        if (!$real_variant_id) die("Error: Variant not found: $pid $color $size");

        // 3. Deduct Stock
        $stmt_stock->execute([$qty, $pid, $color_id, $size, $qty]);
        if ($stmt_stock->rowCount() == 0) {
             throw new Exception("Stock update failed (Out of stock) for: $pid $color $size");
        }

        // 4. Insert Order Item
        $stmt_item->execute([$order_id, $pid, $qty, $real_variant_id]);
    }

    // ===================================
    // 清理购物车 (CRITICAL FIX)
    // ===================================
    if ($checkout_mode == 'buy_now') {
        // Buy Now: 只需要清除 Session，绝对不要删数据库
        if (isset($_SESSION['direct_checkout_item'])) {
            unset($_SESSION['direct_checkout_item']);
        }
    } else {
        // Cart Mode: 只删除购买了的商品 (不要清空全表!)
        // 使用 $items_to_process 里的信息来删除
        
        $stmt_del = $_db->prepare("DELETE FROM cart_item WHERE cart_id = ? AND variant_id = ?");
        
        // 我们需要重新找 variant_id 来删除 (虽然上面找过，但为了逻辑清晰再找一次或复用)
        // 这里为了简单，我们重新利用 key 解析逻辑，或者利用 items_to_process 如果存了 variant_id
        
        foreach ($items_to_process as $item) {
            $pid = $item['product_id'];
            $color = $item['color'];
            $size = $item['size'];
            
            // 快速找 ID (可以用上面的 prepared statement)
            $stmt_color->execute([$color]);
            $cid = $stmt_color->fetchColumn();
            $stmt_find_variant->execute([$pid, $cid, $size]);
            $vid = $stmt_find_variant->fetchColumn();
            
            if ($vid) {
                // 只删这一个
                $stmt_del->execute([$cart_id, $vid]);
            }
        }
    }

    // --- Voucher Handling ---
    if (!empty($voucher_code_used) && $voucher_code_used !== 'DISCOUNT' && $current_user_id) {
        $stmt_voucher = $_db->prepare("UPDATE customer_voucher SET is_use = 1 WHERE customer_id = ? AND voucher_id = ?");
        $stmt_voucher->execute([$current_user_id, $voucher_code_used]);

        if ($stmt_voucher->rowCount() == 0) {
            // 防御性插入
            try {
                $stmt_insert_v = $_db->prepare("INSERT INTO customer_voucher (customer_id, voucher_id, is_use) VALUES (?, ?, 1)");
                $stmt_insert_v->execute([$current_user_id, $voucher_code_used]);
            } catch (Exception $e) {}
        }
    }

    $_db->commit();

    // --- 清除公共 Session ---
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