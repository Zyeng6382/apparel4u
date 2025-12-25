<?php
include '../../_base.php';

auth('Customer');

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

    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

    $cart_key = $product_id . '_' . $color . '_' . $size;

    // ===========================
    // 2. Add/Update Cart Logic 
    // ===========================
    // if (isset($_SESSION['cart'][$cart_key])) {
    //     if ($is_buy_now) {
    //         $_SESSION['cart'][$cart_key]['qty'] = $qty;
    //     } else {
    //         $_SESSION['cart'][$cart_key]['qty'] += $qty;
    //     }
    // } else {
    //     // New Item
    //     $_SESSION['cart'][$cart_key] = [
    //         'product_id' => $product_id,
    //         'name'       => $name,
    //         'price'      => (float)$price,
    //         'image'      => $image,
    //         'color'      => $color,
    //         'size'       => $size,
    //         'qty'        => $qty
    //     ];
    // }

    if ($is_buy_now) {
        // --------------------------------------
        // 场景 A: Buy Now (只存临时 Session，不进购物车)
        // --------------------------------------
        
        // 1. 把商品信息存入一个独立的 Session 变量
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

        // 2. 标记结账模式
        $_SESSION['checkout_mode'] = 'buy_now';

        // // 3. 处理 Voucher (如果有)
        // if (isset($_POST['voucher_id']) && !empty($_POST['voucher_id'])) {
        //     $_SESSION['checkout_voucher_code'] = $_POST['voucher_id'];
        // }

        // 3. 处理 Voucher
        if (isset($_POST['voucher_id']) && !empty($_POST['voucher_id'])) {
            // A. 如果用户选了，更新 Session
            $_SESSION['checkout_voucher_code'] = $_POST['voucher_id'];
        } else {
            // B. 如果用户这次没选 (传了空值或没传)，一定要把旧的清除掉！
            // 否则上次选的 voucher 会变成“幽灵”一直跟着
            if (isset($_SESSION['checkout_voucher_code'])) {
                unset($_SESSION['checkout_voucher_code']);
            }
        }


        // 4. 直接跳转去 Checkout (不需要底部的 HTML Form)
        redirect('checkout.php'); // 请确保路径对
        exit();

    } else {
        // --------------------------------------
        // 场景 B: Add to Cart (原本的逻辑)
        // --------------------------------------
        
       $userId = $_user['id']; 

        // ======================================
        // 第一步：获取 Variant ID
        // (前端传的是颜色名"Black"和尺码"S"，表里存的是ID "VAR-001")
        // ======================================
        
        // 1.1 找 Color ID
        $stmt = $_db->prepare("SELECT color_id FROM product_color WHERE color_name = ? LIMIT 1");
        $stmt->execute([$color]);
        $colorId = $stmt->fetchColumn();

        if (!$colorId) {
            // 防御性编程：防止前端传错数据
            die("Error: Color not found in database.");
        }

        // 1.2 找 Variant ID
        $stmt = $_db->prepare("SELECT variant_id FROM product_variant WHERE product_id = ? AND color_id = ? AND size = ? LIMIT 1");
        $stmt->execute([$product_id, $colorId, $size]);
        $variantId = $stmt->fetchColumn();

        if (!$variantId) {
            die("Error: Product Variant not found.");
        }

        // ======================================
        // 第二步：获取或创建 Cart ID (主表)
        // ======================================
        
        // 2.1 检查该用户是否已有购物车
        $stmt = $_db->prepare("SELECT cart_id FROM cart WHERE customer_id = ? LIMIT 1");
        $stmt->execute([$userId]);
        $cartId = $stmt->fetchColumn();

        // 2.2 如果没有购物车，创建一个新的
        if (!$cartId) {
            // 使用你的 generate_new_id 函数
            $cartId = generate_new_id('cart', 'cart_id', 'CRT-'); 
            
            $stmt = $_db->prepare("INSERT INTO cart (cart_id, customer_id) VALUES (?, ?)");
            $stmt->execute([$cartId, $userId]);
        }

        // ======================================
        // 第三步：插入或更新商品 (Item 表)
        // ======================================

        // 3.1 检查该商品是否已在车里 (用 variant_id 判断)
        // 注意：请确认你的表名是 cart_item 还是 cart_details
        $stmt = $_db->prepare("SELECT * FROM cart_item WHERE cart_id = ? AND variant_id = ? LIMIT 1");
        $stmt->execute([$cartId, $variantId]);
        $existingItem = $stmt->fetch();

        if ($existingItem) {
            // === 情况 A: 车里已有该商品 -> 加数量 ===
            $newQty = $existingItem['cart_qty'] + $qty;
            
            // (可选) 这里可以加一个检查库存的逻辑，防止超过最大库存
            
            $stmt = $_db->prepare("UPDATE cart_item SET cart_qty = ? WHERE cart_id = ? AND variant_id = ?");
            $stmt->execute([$newQty, $cartId, $variantId]);
            
        } else {
            // === 情况 B: 新商品 -> 插入新行 ===
            $status = 'Active'; // 默认状态
            
            // 假设表字段为: cart_id, product_id, cart_qty, status, variant_id
            $stmt = $_db->prepare("INSERT INTO cart_item (cart_id, product_id, cart_qty, status, variant_id) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$cartId, $product_id, $qty, $status, $variantId]);
        }

        // ======================================
        // 第四步：跳转回产品页
        // ======================================
        $referer = $_SERVER['HTTP_REFERER'] ?? '/';
        
        // 拼接 success=1 用于前端弹窗提示
        $redirect_url = strpos($referer, '?') !== false ? $referer . '&success=1' : $referer . '?success=1';
        
        redirect($redirect_url);
        exit();
    }




    // ==========================================
    // 3. Handle Voucher
    // ==========================================
    // if (isset($_POST['voucher_id']) && !empty($_POST['voucher_id'])) {
    //     $_SESSION['checkout_voucher_code'] = $_POST['voucher_id'];
    // }

    // // ==========================================
    // // 4. Handle Redirect
    // // ==========================================
    // if ($is_buy_now) {
    // } else {
    //     $referer = $_SERVER['HTTP_REFERER'];
    //     if (strpos($referer, '?') !== false) {
    //         $redirect_url = $referer . '&success=1';
    //     } else {
    //         $redirect_url = $referer . '?success=1';
    //     }
    //     redirect($redirect_url);
    //     exit(); 
    // }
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