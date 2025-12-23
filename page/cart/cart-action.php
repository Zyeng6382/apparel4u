<?php
include '../../_base.php';

// Only handle POST requests
if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    // ==========================================
    // 1. Collect Data
    // ==========================================
    $product_id = $_POST['product_id'];
    $name       = $_POST['name'];
    $price      = $_POST['price'];
    $image      = $_POST['image'];
    $color      = $_POST['color'];
    $size       = $_POST['size'];
    $qty        = (int)$_POST['quantity'];
    
    // Check if it's a "Buy Now" action
    $is_buy_now = isset($_POST['is_buy_now']) && $_POST['is_buy_now'] == '1';

    // Initialize Cart
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

    // Create Unique Key
    $cart_key = $product_id . '_' . $color . '_' . $size;

    // ==========================================
    // 2. Add/Update Cart Logic (FIXED)
    // ==========================================
    if (isset($_SESSION['cart'][$cart_key])) {
        if ($is_buy_now) {
            // ★ FIX: If Buy Now, REPLACE quantity (don't add)
            // This ensures if I have 1 in cart, and Buy Now 1, total is 1.
            $_SESSION['cart'][$cart_key]['qty'] = $qty; 
        } else {
            // Normal Add to Cart: ADD quantity
            $_SESSION['cart'][$cart_key]['qty'] += $qty;
        }
    } else {
        // New Item
        $_SESSION['cart'][$cart_key] = [
            'product_id' => $product_id,
            'name'       => $name,
            'price'      => (float)$price,
            'image'      => $image,
            'color'      => $color,
            'size'       => $size,
            'qty'        => $qty
        ];
    }

    // ==========================================
    // 3. Handle Voucher
    // ==========================================
    if (isset($_POST['voucher_id']) && !empty($_POST['voucher_id'])) {
        $_SESSION['checkout_voucher_code'] = $_POST['voucher_id'];
    }

    // ==========================================
    // 4. Handle Redirect
    // ==========================================
    
    if ($is_buy_now) {
        // Buy Now -> Auto POST to Checkout
        ?>
        <!DOCTYPE html>
        <html>
        <head><title>Redirecting...</title></head>
        <body>
            <form id="directCheckoutForm" action="../cart/checkout.php" method="POST">
                <input type="hidden" name="selected_keys[]" value="<?php echo htmlspecialchars($cart_key); ?>">
                <?php if(isset($_POST['voucher_id'])): ?>
                    <input type="hidden" name="voucher_code" value="<?php echo htmlspecialchars($_POST['voucher_id']); ?>">
                <?php endif; ?>
            </form>
            <script>document.getElementById("directCheckoutForm").submit();</script>
        </body>
        </html>
        <?php
        exit();
    } else {
        // Normal Add to Cart -> Go Back
        // Append success=1 to show the toast message
        $referer = $_SERVER['HTTP_REFERER'];
        // Check if already has query params
        if (strpos($referer, '?') !== false) {
            $redirect_url = $referer . '&success=1';
        } else {
            $redirect_url = $referer . '?success=1';
        }
        header("Location: " . $redirect_url);
        exit();
    }
}
?>