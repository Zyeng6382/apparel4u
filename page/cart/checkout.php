<?php
require '../../_base.php';

auth('Customer');

// 1. User Inform
$stmt = $_db->prepare("SELECT * FROM customer WHERE customer_id = ?");
$stmt->execute([$_user['id']]);
$user = $stmt->fetch();

$stmt = $_db->prepare("
    SELECT a.* FROM customer_address ca
    JOIN address a ON ca.address_id = a.address_id
    WHERE ca.customer_id = ?
");
$stmt->execute([$_user['id']]);
$saved_addresses = $stmt->fetchAll();

// // 2. Subtotal
// $selected_keys = isset($_POST['selected_keys']) ? $_POST['selected_keys'] : [];

// // Handle "Buy Now" or Session Recovery
// if (empty($selected_keys) && isset($_SESSION['buy_now_keys'])) {
//     $selected_keys = $_SESSION['buy_now_keys'];
// }

// if (!empty($selected_keys)) {
//     $_SESSION['checkout_keys'] = $selected_keys;
// } elseif (empty($selected_keys) && isset($_SESSION['checkout_keys'])) {
//     $selected_keys = $_SESSION['checkout_keys'];
// }

// if (empty($selected_keys)) {
//     redirect('cart.php');
//     exit();
// }

// $keys_string = implode(',', $selected_keys);
// $cart_items = isset($_SESSION['cart']) ? $_SESSION['cart'] : [];
// $order_items = [];
// $subtotal = 0;

// // Calculate Subtotal
// foreach ($selected_keys as $key) {
//     if (isset($cart_items[$key])) {
//         $item = $cart_items[$key];
//         $order_items[] = $item;
//         $subtotal += ($item['price'] * $item['qty']);
//     }
// }

// 2. Subtotal & Item Fetching
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['selected_keys'])) {
    
    // 强制设为 cart 模式
    $checkout_mode = 'cart';
    
    // 更新 Session，以免刷新页面后跳回 buy_now
    $_SESSION['checkout_mode'] = 'cart';
    
    // (可选) 顺手把残留的 buy_now 商品清空，防止混淆
    if (isset($_SESSION['direct_checkout_item'])) {
        unset($_SESSION['direct_checkout_item']);
    }

} else {
    // 否则，才读取 Session (这通常是 Buy Now 跳转过来的情况)
    $checkout_mode = isset($_SESSION['checkout_mode']) ? $_SESSION['checkout_mode'] : 'cart';
}
$order_items = [];
$subtotal = 0;
$keys_string = ""; // 用于购物车结算时的 Keys

if ($checkout_mode == 'buy_now') {
    // ================================
    // 场景 A: 立即购买 (Buy Now)
    // ================================
    // 从临时 Session 读取单个商品
    if (isset($_SESSION['direct_checkout_item'])) {
        $item = $_SESSION['direct_checkout_item'];

        // 确保格式统一
        $order_items[] = $item;
        $subtotal = $item['subtotal']; // 或者 $item['price'] * $item['qty']
    } else {
        // 如果 Session 丢失，跳回首页或报错
        redirect('../product/index.php');
        exit();
    }
} else {
    // ================================
    // 场景 B: 购物车结算 (从数据库读取)
    // ================================

    // 1. 获取 selected_keys
    $selected_keys = isset($_POST['selected_keys']) ? $_POST['selected_keys'] : (isset($_SESSION['checkout_keys']) ? $_SESSION['checkout_keys'] : []);

    if (empty($selected_keys)) {
        redirect('cart.php');
        exit();
    }

    $_SESSION['checkout_keys'] = $selected_keys; // 记住 keys
    $keys_string = implode(',', $selected_keys);

    // 2. 【关键修改】从数据库获取当前用户的所有购物车商品，构建成之前的数组格式
    $userId = $_user['id'];
    $db_cart_items = []; // 用来替代 $_SESSION['cart']

    // 2.1 查 cart_id
    $stmt = $_db->prepare("SELECT cart_id FROM cart WHERE customer_id = ? LIMIT 1");
    $stmt->execute([$userId]);
    $myCartId = $stmt->fetchColumn();

    if ($myCartId) {
        // 2.2 查商品详情 (联表查询)
        $sql = "SELECT 
                    ci.cart_qty as qty, 
                    p.product_id, p.name, p.price,
                    pc.color_name as color, pv.size,
                    (SELECT image_url FROM image WHERE product_id = p.product_id LIMIT 1) as image
                FROM cart_item ci
                JOIN product p ON ci.product_id = p.product_id
                JOIN product_variant pv ON ci.variant_id = pv.variant_id
                JOIN product_color pc ON pv.color_id = pc.color_id
                WHERE ci.cart_id = ?";
        
        $stmt = $_db->prepare($sql);
        $stmt->execute([$myCartId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // 2.3 重组成 Key => Data 的格式 (为了匹配 selected_keys)
        foreach ($rows as $row) {
            $key = $row['product_id'] . '_' . $row['color'] . '_' . $row['size'];
            
            $db_cart_items[$key] = [
                'product_id' => $row['product_id'],
                'name'       => $row['name'],
                'price'      => (float)$row['price'],
                'image'      => $row['image'],
                'color'      => $row['color'],
                'size'       => $row['size'],
                'qty'        => (int)$row['qty']
            ];
        }
    }

    // 3. 匹配 Selected Keys (逻辑和以前一样，只是源数据变了)
    foreach ($selected_keys as $key) {
        // 现在去 $db_cart_items 里找，而不是 $_SESSION['cart']
        if (isset($db_cart_items[$key])) {
            $item = $db_cart_items[$key];
            $order_items[] = $item;
            $subtotal += ($item['price'] * $item['qty']);
        }
    }
}
$shipping_fee = 10.00;

// // 3. Voucher
// if (isset($_POST['voucher_code'])) {
//     $voucher_id = $_POST['voucher_code'];
//     $_SESSION['checkout_voucher_code'] = $voucher_id;
// } else {
//     $voucher_id = isset($_SESSION['checkout_voucher_code']) ? $_SESSION['checkout_voucher_code'] : '';
// }

// 3. Voucher Handling

// 步骤 A: 如果是 POST 请求 (代表是从 Cart 页面提交过来的)，我们需要更新 Session
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // 只要 POST 里有 voucher_code 这个字段（哪怕是空的），就更新 Session
    if (isset($_POST['voucher_code'])) {
        $_SESSION['checkout_voucher_code'] = $_POST['voucher_code'];
    }
}

// 步骤 B: 无论如何，最终的 voucher_id 都从 Session 读取
// (这样既能读到刚才 POST 更新的，也能读到 Buy Now 存进来的)
$voucher_id = isset($_SESSION['checkout_voucher_code']) ? $_SESSION['checkout_voucher_code'] : '';

// Calculate Discount
$discount_val = 0.00;
$voucher_info_str = "";

if (!empty($voucher_id)) {
    try {
        $stmt = $_db->prepare("SELECT * FROM voucher WHERE voucher_id = ?");
        $stmt->execute([$voucher_id]);
        $v = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($v) {
            $min_spend = (float)$v['minimum_spend'];

            if ($subtotal >= $min_spend) {
                if ($v['voucher_type'] == 'Percentage-Off') {
                    $discount_val = $subtotal * (float)$v['discount_value'];
                    $voucher_info_str = ($v['discount_value'] * 100) . "% Off";
                } else {
                    $discount_val = (float)$v['discount_value'];
                    $voucher_info_str = "RM " . number_format($discount_val, 2) . " Off";
                }

                // Prevent negative total
                if ($discount_val > ($subtotal + $shipping_fee)) {
                    $discount_val = $subtotal + $shipping_fee;
                }
            }
        }
    } catch (Exception $e) {
        $discount_val = 0;
    }
}

// 4. Calculate Grand Total
$grand_total = ($subtotal + $shipping_fee) - $discount_val;

if ($grand_total < 0) {
    $grand_total = 0;
}

$_title = 'Checkout';
include '../../layout/_head.php';
include '../../layout/_shop-header.php';
?>

<div class="shop-wrapper" style="background-color: #f5f5f5; padding-bottom: 50px;">
    <div class="shop-container" style="padding-top: 30px;">
        <div class="checkout-header">
            <h2 style="font-family: 'Playfair Display', serif; margin: 0; color: #5e3f44;">Checkout</h2>
            <span style="font-size: 14px; color: #777;">Complete your order</span>
        </div>

        <a href="javascript:history.back()" class="back-btn">
            <i class="fa-solid fa-arrow-left"></i> Back to Previous
        </a>

        <form action="../payment/payment-gateway.php" method="POST" id="checkoutForm">
            <input type="hidden" name="final_total" value="<?php echo $grand_total; ?>">
            <input type="hidden" name="discount_amount" value="<?php echo $discount_val; ?>">
            <input type="hidden" name="purchased_keys" value="<?php echo htmlspecialchars($keys_string); ?>">
            <input type="hidden" name="voucher_code" value="<?php echo htmlspecialchars($voucher_id); ?>">

            <input type="hidden" name="checkout_mode" value="<?php echo htmlspecialchars($checkout_mode); ?>">

            <div class="checkout-layout">
                <div class="checkout-main">
                    <div class="checkout-card">
                        <h3 class="card-header"><i class="fa-solid fa-location-dot"></i> Shipping Address</h3>

                        <div class="form-grid">
                            <div class="form-group full-width">
                                <label>Full Name</label>
                                <input type="text" name="fullname" id="input-name" class="co-input" placeholder="Enter your full name" required value="<?php echo isset($user->first_name) ? htmlspecialchars($user->first_name . ' ' . $user->last_name) : ''; ?>">
                            </div>

                            <div class="form-group">
                                <label>Phone Number</label>
                                <input type="text" name="phone" id="input-phone" class="co-input" placeholder="012-3456789" required value="<?php echo isset($user->contact_no) ? htmlspecialchars($user->contact_no) : ''; ?>">
                            </div>

                            <div class="form-group">
                                <label>Email Address</label>
                                <input type="email" name="email" id="input-email" class="co-input" placeholder="example@email.com" required value="<?php echo isset($user->email) ? htmlspecialchars($user->email) : ''; ?>">
                            </div>

                            <div class="form-group full-width">
                                <label style="margin-bottom:10px; display:block;">Select Delivery Address</label>
                                <div class="address-list">
                                    <?php
                                    $has_addresses = !empty($saved_addresses);

                                    if ($has_addresses):
                                        foreach ($saved_addresses as $index => $addr):
                                            $full_addr = $addr->house_no . ", " . $addr->street_line . ", " . $addr->postal_code . " " . $addr->city . ", " . $addr->state;
                                    ?>
                                            <label class="addr-option">
                                                <input type="radio" name="addr_selector"
                                                    value="<?php echo htmlspecialchars($full_addr); ?>"
                                                    class="addr-radio"
                                                    <?php echo ($index === 0) ? 'checked' : ''; ?>>

                                                <div class="addr-details">
                                                    <small><?php echo $addr->address_type; ?></small>
                                                    <div class="addr-text"><?php echo $full_addr; ?></div>
                                                </div>
                                            </label>
                                    <?php endforeach;
                                    endif; ?>

                                    <label class="addr-option">
                                        <input type="radio" name="addr_selector" value="new"
                                            class="addr-radio"
                                            <?php echo (!$has_addresses) ? 'checked' : ''; ?>>
                                        <div class="addr-details">
                                            <small style="color:#5e3f44;">NEW ADDRESS</small>
                                            <div class="addr-text" style="font-weight:600;">Use a different delivery address</div>
                                        </div>
                                    </label>
                                </div>

                                <div class="address-input-area">
                                    <label>Confirm Address</label>
                                    <textarea name="address" id="finalAddress" class="co-input" rows="3" placeholder="Street address, City, State, Postcode" required></textarea>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="checkout-card">
                        <h3 class="card-header"><i class="fa-solid fa-box"></i> Products Ordered</h3>

                        <?php if (!empty($order_items)): ?>
                            <?php foreach ($order_items as $item): ?>
                                <div class="co-item">
                                    <img src="<?php echo $item['image']; ?>" class="co-thumb">

                                    <div class="co-details">
                                        <div class="co-name"><?php echo $item['name']; ?></div>
                                        <div class="co-variant">Color: <?php echo $item['color']; ?>, Size: <?php echo $item['size']; ?></div>
                                    </div>

                                    <div class="co-meta">
                                        <span>x<?php echo $item['qty']; ?></span>
                                        <span class="co-price">RM <?php echo number_format($item['price'], 2); ?></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p style="color:#999; text-align:center;">No items selected.</p>
                        <?php endif; ?>
                    </div>

                    <div class="checkout-card">
                        <h3 class="card-header"><i class="fa-regular fa-credit-card"></i> Payment Method</h3>

                        <div class="payment-options">
                            <label class="payment-box">
                                <input type="radio" name="payment_method" value="TNG" checked>
                                <div class="pay-content">
                                    <span class="pay-title">Touch 'n Go eWallet</span>
                                </div>
                                <i class="fa-solid fa-wallet" style="color: #005eb8; font-size: 20px;"></i>
                            </label>

                            <label class="payment-box">
                                <input type="radio" name="payment_method" value="STRIPE">
                                <div class="pay-content">
                                    <span class="pay-title">Credit / Debit Card (Stripe)</span>
                                    <span class="pay-desc">Secure payment via Visa, Mastercard, Amex</span>
                                </div>
                                <i class="fa-brands fa-stripe" style="color: #6772e5; font-size: 30px;"></i>
                            </label>

                            <label class="payment-box">
                                <input type="radio" name="payment_method" value="COD">
                                <div class="pay-content">
                                    <span class="pay-title">Cash On Delivery</span>
                                </div>
                                <i class="fa-solid fa-money-bill-wave" style="color: #28a745; font-size: 20px;"></i>
                            </label>
                        </div>
                    </div>
                </div>

                <div class="checkout-sidebar">
                    <div class="summary-box sticky-box">
                        <h3 style="margin-top:0;">Payment Details</h3>

                        <div class="summary-row">
                            <span>Merchandise Subtotal</span>
                            <span>RM <?php echo number_format($subtotal, 2); ?></span>
                        </div>

                        <div class="summary-row">
                            <span>Shipping Fee</span>
                            <span>RM <?php echo number_format($shipping_fee, 2); ?></span>
                        </div>

                        <?php if ($discount_val > 0): ?>
                            <div class="summary-row" style="color: #28a745;">
                                <span>Discount Applied</span>
                                <span>- RM <?php echo number_format($discount_val, 2); ?></span>
                            </div>
                        <?php endif; ?>

                        <hr style="border: 0; border-top: 1px dashed #ddd; margin: 15px 0;">

                        <div class="summary-total">
                            <span>Total Payment</span>
                            <span style="color: #5e3f44; font-size: 24px;">RM <?php echo number_format($grand_total, 2); ?></span>
                        </div>

                        <button type="submit" class="btn-buy" style="width: 100%; margin-top: 20px; font-weight: bold;">
                            Place Order
                        </button>

                        <a href="cart.php" style="display:block; text-align:center; margin-top:15px; font-size:13px; color:#777; text-decoration:none;">
                            Change selection
                        </a>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
    const currentUser = {
        name: "<?php echo isset($user->first_name) ? addslashes($user->first_name . ' ' . $user->last_name) : ''; ?>",
        phone: "<?php echo isset($user->contact_no) ? addslashes($user->contact_no) : ''; ?>",
        email: "<?php echo isset($user->email) ? addslashes($user->email) : ''; ?>"
    };
</script>

<?php include '../../layout/_foot.php'; ?>