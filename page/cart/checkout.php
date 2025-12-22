<?php
// page/cart/checkout.php
include '../../_base.php';

// 1. 获取用户信息
$current_user_id = isset($_SESSION['customer_id']) ? $_SESSION['customer_id'] : 'CUS-022';

$stmt = $_db->prepare("SELECT * FROM customer WHERE customer_id = ?");
$stmt->execute([$current_user_id]);
$user = $stmt->fetch();

$stmt = $_db->prepare("
    SELECT a.* FROM customer_address ca
    JOIN address a ON ca.address_id = a.address_id
    WHERE ca.customer_id = ?
");
$stmt->execute([$current_user_id]);
$saved_addresses = $stmt->fetchAll();

// ======================================================
// 2. 优先处理：计算 Subtotal
// ======================================================
$selected_keys = isset($_POST['selected_keys']) ? $_POST['selected_keys'] : [];

// Handle "Buy Now" or Session Recovery
if (empty($selected_keys) && isset($_SESSION['buy_now_keys'])) {
    $selected_keys = $_SESSION['buy_now_keys'];
}

// Backup selected keys to session
if (!empty($selected_keys)) {
    $_SESSION['checkout_keys'] = $selected_keys;
} elseif (empty($selected_keys) && isset($_SESSION['checkout_keys'])) {
    $selected_keys = $_SESSION['checkout_keys'];
}

// Redirect if empty
if (empty($selected_keys)) {
    header("Location: ../cart/cart.php");
    exit();
}

$keys_string = implode(',', $selected_keys);
$cart_items = isset($_SESSION['cart']) ? $_SESSION['cart'] : [];
$order_items = [];
$subtotal = 0;

// Calculate Subtotal
foreach ($selected_keys as $key) {
    if (isset($cart_items[$key])) {
        $item = $cart_items[$key];
        $order_items[] = $item;
        $subtotal += ($item['price'] * $item['qty']);
    }
}

$shipping_fee = 10.00;

// ======================================================
// 3. Voucher 逻辑 (修复版)
// ======================================================

// ★★★ FIX STARTS HERE ★★★
// Check if 'voucher_code' is present in the POST request (even if empty)
if (isset($_POST['voucher_code'])) {
    // Always update the session with the new value.
    // If $_POST['voucher_code'] is empty, the Session becomes empty (Voucher Removed).
    $voucher_id = $_POST['voucher_code'];
    $_SESSION['checkout_voucher_code'] = $voucher_id; 
} else {
    // Only if 'voucher_code' is NOT in POST (e.g. page refresh), read from session
    $voucher_id = isset($_SESSION['checkout_voucher_code']) ? $_SESSION['checkout_voucher_code'] : '';
}
// ★★★ FIX ENDS HERE ★★★

// B. Calculate Discount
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

// ======================================================
// 4. Calculate Grand Total
// ======================================================
$grand_total = ($subtotal + $shipping_fee) - $discount_val;

if ($grand_total < 0) {
    $grand_total = 0;
}

$_title = 'Checkout | Apparel4U';
include '../../layout/_shop-header.php';
?>
<link rel="stylesheet" href="../../css/shop.css">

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
                                    <?php
                                        endforeach;
                                    endif;
                                    ?>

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

                        <a href="../cart/cart.php" style="display:block; text-align:center; margin-top:15px; font-size:13px; color:#777; text-decoration:none;">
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