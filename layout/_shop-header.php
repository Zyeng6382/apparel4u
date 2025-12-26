<?php
$profile_pic = '/Apparel4U/image/user/nouser.png';

if (!empty($_user['id']) && !empty($_user['role'])) {
    if ($_user['role'] === 'Customer') {
        $sql = "SELECT profile_pic FROM customer WHERE customer_id = ?";
    } elseif ($_user['role'] === 'Admin') {
        $sql = "SELECT profile_pic FROM admin WHERE admin_id = ?";
    }

    if (isset($sql)) {
        $stmt = $_db->prepare($sql);
        $stmt->execute([$_user['id']]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!empty($row['profile_pic'])) {
            $profile_pic = $row['profile_pic'];
        } else {
            $profile_pic = '/Apparel4U/image/user/noprofilepic.jpg';
        }
    }
}
?>

<header class="shop-header">
    <div class="header-inner">

        <div class="logo">
            <a href="/Apparel4U/index.php">Apparel4U</a>
        </div>

        <nav class="main-nav">
            <ul>
                <?php if ($_user['role'] === 'Admin'): ?>
                    <li><a href="/Apparel4U/page/admin/dashboard.php">Dashboard</a></li>
                    <li><a href="/Apparel4U/page/products/products.php">Product</a></li>
                    <li><a href="/Apparel4U/page/products/stocks.php">Stock</a></li>
                    <li><a href="/Apparel4U/page/delivery/admin-delivery.php">Delivery</a></li>
                    <li><a href="/Apparel4U/page/admin/user-listing.php">User</a></li>
                <?php else: ?>
                    <li><a href="/Apparel4U/page/products/category.php?audience=Female">Female</a></li>
                    <li><a href="/Apparel4U/page/products/category.php?audience=Male">Male</a></li>
                    <li><a href="/Apparel4U/page/products/category.php?audience=Kids">Kids</a></li>
                    <li><a href="/Apparel4U/page/products/category.php?audience=Baby">Baby</a></li>
                <?php endif; ?>
            </ul>
        </nav>

        <?php if ($_user['role'] !== 'Admin'): ?>
            <div class="header-icons">
                <div class="search-form">
                    <form action="/Apparel4U/index.php" method="GET" style="display:flex; align-items:center; flex:1;">
                        <input type="text" name="q" placeholder="Search..." class="search-input"
                            value="<?php echo isset($_GET['q']) ? htmlspecialchars($_GET['q']) : ''; ?>">

                        <button type="button" class="camera-icon-btn" id="openVisualSearch" title="Search by Image">
                            <i class="fa-solid fa-camera"></i>
                        </button>

                        <button type="submit" class="icon-btn">
                            <i class="fa-solid fa-magnifying-glass"></i>
                        </button>
                    </form>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($_user['role'] === 'Customer'): ?>
            <a href="/Apparel4U/page/cart/cart.php" class="icon-btn cart-icon">
                <i class="fa-solid fa-cart-shopping"></i>
                <?php
                $db_cart_count = 0;

                if (!empty($_user['id'])) {
                    $stmt = $_db->prepare("SELECT cart_id FROM cart WHERE customer_id = ? LIMIT 1");
                    $stmt->execute([$_user['id']]);
                    $myCartId = $stmt->fetchColumn();

                    if ($myCartId) {
                        $sql = "SELECT SUM(ci.cart_qty) 
                                FROM cart_item ci
                                JOIN product_variant pv ON ci.variant_id = pv.variant_id
                                WHERE ci.cart_id = ? 
                                AND pv.product_status = 'Active'  
                                AND pv.product_qty > 0";

                        $stmt = $_db->prepare($sql);
                        $stmt->execute([$myCartId]);
                        $qty = $stmt->fetchColumn();
                        $db_cart_count = $qty ? (int)$qty : 0;
                    }
                }
                ?>

                <span class="cart-count">
                    <?php echo $db_cart_count; ?>
                </span>
            </a>
        <?php endif; ?>

        <a href="<?php echo $_user['role'] === 'Admin' ? '/Apparel4U/page/admin/profile.php' : '/Apparel4U/page/member/profile.php'; ?>" class="icon-btn">
            <img src="<?php echo $profile_pic; ?>"
                alt="Profile Picture"
                class="user-icon"
                style="width:35px; height:35px; border-radius:50%; object-fit:cover;">
        </a>
    </div>

    <script src="/Apparel4U/js/shop.js?v=<?php echo time(); ?>"></script>
</header>