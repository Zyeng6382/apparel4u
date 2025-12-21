<?php

include '../../_base.php'; 

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {

    $action = $_POST['action'];
    
    // Collect Data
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

    // Create Unique Key (e.g. PDT-001_Red_M)
    $cart_key = $product_id . '_' . $color . '_' . $size;

    // Add/Update Cart Session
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

    // --- NEW REDIRECT LOGIC ---
    if ($action == 'buy_now') {
        ?>
        <!DOCTYPE html>
        <html>
        <head>
            <title>Redirecting...</title>
        </head>
        <body>
            <p>Redirecting to Checkout...</p>
            <form id="directCheckout" action="checkout.php" method="POST">
                <input type="hidden" name="selected_keys[]" value="<?php echo htmlspecialchars($cart_key); ?>">
            </form>
            
            <script>
                document.getElementById("directCheckout").submit();
            </script>
            
            <div style="padding:20px; text-align:center;">
                If not redirected, <button onclick="document.getElementById('directCheckout').submit()">Click Here</button>
            </div>
        </body>
        </html>
        <?php
        exit();
    } else {
        header("Location: ../products/product_detail.php?id=$product_id&status=success");
        exit();
    }
}

header("Location: dashboard.php");
exit();
?>