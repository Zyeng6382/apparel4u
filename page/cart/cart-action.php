<?php
include '../../_base.php';

auth('Customer');

// Only handle POST requests
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $product_id = $_POST['product_id'];
    $name       = $_POST['name'];
    $price      = $_POST['price'];
    $image      = $_POST['image'];
    $color      = $_POST['color'];
    $size       = $_POST['size'];
    $qty        = (int)$_POST['quantity'];

    // Check if it's a "Buy Now" action
    $is_buy_now = isset($_POST['is_buy_now']) && $_POST['is_buy_now'] == '1';

    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

    $cart_key = $product_id . '_' . $color . '_' . $size;

    if ($is_buy_now) {
        // 1. Save Cart Item in Session
        $_SESSION['direct_checkout_item'] = [
            'product_id' => $product_id,
            'name'       => $name,
            'price'      => (float)$price,
            'image'      => $image,
            'color'      => $color,
            'size'       => $size,
            'qty'        => $qty,
            'subtotal'   => (float)$price * $qty
        ];

        // 2. Check Out Mode
        $_SESSION['checkout_mode'] = 'buy_now';

        // 3. Handle Voucher
        if (isset($_POST['voucher_id']) && !empty($_POST['voucher_id'])) {
            $_SESSION['checkout_voucher_code'] = $_POST['voucher_id'];
        } else {
            if (isset($_SESSION['checkout_voucher_code'])) {
                unset($_SESSION['checkout_voucher_code']);
            }
        }
        redirect('checkout.php');
        exit();
    } else {

        $userId = $_user['id'];

        // Color ID
        $stmt = $_db->prepare("SELECT color_id FROM product_color WHERE color_name = ? LIMIT 1");
        $stmt->execute([$color]);
        $colorId = $stmt->fetchColumn();

        if (!$colorId) {
            die("Error: Color not found in database.");
        }

        // Variant ID
        $stmt = $_db->prepare("SELECT variant_id FROM product_variant WHERE product_id = ? AND color_id = ? AND size = ? LIMIT 1");
        $stmt->execute([$product_id, $colorId, $size]);
        $variantId = $stmt->fetchColumn();

        if (!$variantId) {
            die("Error: Product Variant not found.");
        }

        // Create Cart ID       
        $stmt = $_db->prepare("SELECT cart_id FROM cart WHERE customer_id = ? LIMIT 1");
        $stmt->execute([$userId]);
        $cartId = $stmt->fetchColumn();

        if (!$cartId) {
            $cartId = generate_new_id('cart', 'cart_id', 'CRT-', 7);

            $stmt = $_db->prepare("INSERT INTO cart (cart_id, customer_id) VALUES (?, ?)");
            $stmt->execute([$cartId, $userId]);
        }

        // Cart Item 
        $stmt = $_db->prepare("SELECT * FROM cart_item WHERE cart_id = ? AND variant_id = ? LIMIT 1");
        $stmt->execute([$cartId, $variantId]);
        $existingItem = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($existingItem) {
            $newQty = $existingItem['cart_qty'] + $qty;

            $stmt = $_db->prepare("UPDATE cart_item SET cart_qty = ? WHERE cart_id = ? AND variant_id = ?");
            $stmt->execute([$newQty, $cartId, $variantId]);
        } else {
    $status = 'Active';
    
    try {
        $stmt = $_db->prepare("INSERT INTO cart_item (cart_id, product_id, cart_qty, status, variant_id) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$cartId, $product_id, $qty, $status, $variantId]);
    } catch (PDOException $e) {
        if ($e->errorInfo[1] == 1062) {
            $stmt = $_db->prepare("UPDATE cart_item SET cart_qty = cart_qty + ? WHERE cart_id = ? AND product_id = ?");
            $stmt->execute([$qty, $cartId, $product_id]);
        } else {
            throw $e;
        }
    }
}

        $referer = $_SERVER['HTTP_REFERER'] ?? '/';
        $redirect_url = strpos($referer, '?') !== false ? $referer . '&success=1' : $referer . '?success=1';

        redirect($redirect_url);
        exit();
    }
}

$_title = "Redirecting to Checkout...";
include '../../layout/_head.php';
?>

<form id="directCheckoutForm" action="checkout.php" method="POST">
    <input type="hidden" name="selected_keys[]" value="<?php echo htmlspecialchars($cart_key); ?>">
    <?php if (isset($_POST['voucher_id'])): ?>
        <input type="hidden" name="voucher_code" value="<?php echo htmlspecialchars($_POST['voucher_id']); ?>">
    <?php endif; ?>
</form>

<script>
    document.getElementById("directCheckoutForm").submit();
</script>