<?php
include '../../_base.php';

// Handle POST request
if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $product_id = $_POST['product_id'];
    $name       = $_POST['name'];
    $price      = $_POST['price'];
    $image      = $_POST['image'];
    $color      = $_POST['color'];
    $size       = $_POST['size'];
    $qty        = (int)$_POST['quantity'];

    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

    $cart_key = $product_id . '_' . $color . '_' . $size;

    if (isset($_SESSION['cart'][$cart_key])) {
        $_SESSION['cart'][$cart_key]['qty'] += $qty;
    } else {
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

    if (isset($_POST['voucher_id']) && !empty($_POST['voucher_id'])) {
        $_SESSION['checkout_voucher_code'] = $_POST['voucher_id'];
    }

    if (isset($_POST['is_buy_now']) && $_POST['is_buy_now'] == '1') {
        ?>
        <!DOCTYPE html>
        <html>
        <head>
            <title>Redirecting to Checkout...</title>
        </head>
        <body>
            <form id="directCheckoutForm" action="../cart/checkout.php" method="POST">
                <input type="hidden" name="selected_keys[]" value="<?php echo htmlspecialchars($cart_key); ?>">
                
                <?php if(isset($_POST['voucher_id'])): ?>
                    <input type="hidden" name="voucher_code" value="<?php echo htmlspecialchars($_POST['voucher_id']); ?>">
                <?php endif; ?>
            </form>

            <script>
                document.getElementById("directCheckoutForm").submit();
            </script>
        </body>
        </html>
        <?php
        exit(); 
    }
    $referer = $_SERVER['HTTP_REFERER'];
    
    // 检查原链接是否已经有 ? (例如 product_detail.php?id=P001)
    $connector = (strpos($referer, '?') !== false) ? '&' : '?';
    
    header("Location: " . $referer . $connector . "success=1");
    exit();
}
?>