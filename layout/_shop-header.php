<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($_title) ? $_title : 'Apparel4U'; ?></title>

    <link rel="stylesheet" href="../../css/pc_reset.css">
    <link rel="stylesheet" href="../../css/style.css">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>

<body class="shop-layout">

    <header class="shop-header">
        <div class="header-inner">

            <div class="logo">
                <a href="../cart/dashboard.php">Apparel4U</a>
            </div>

            <nav class="main-nav">
                <ul>
                    <li><a href="../cart/dashboard.php">Home</a></li>

                    <li><a href="../products/category.php?audience=Female">Female</a></li>
                    <li><a href="../products/category.php?audience=Male">Male</a></li>
                    <li><a href="../products/category.php?audience=Kids">Kids</a></li>
                    <li><a href="../products/category.php?audience=Baby">Baby</a></li>

                </ul>
            </nav>

            <div class="header-icons">
                <div class="search-form">
                    <form action="../cart/dashboard.php" method="GET" style="display:flex; align-items:center; flex:1;">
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

            <a href="../member/profile.php" class="icon-btn">
                <i class="fa-regular fa-user"></i>
            </a>

            <a href="../cart/cart.php" class="icon-btn cart-icon">
                <i class="fa-solid fa-cart-shopping"></i>
                <?php
                $total_qty = 0;
                if (isset($_SESSION['cart'])) {
                    foreach ($_SESSION['cart'] as $item) $total_qty += $item['qty'];
                }
                ?>
                <span class="cart-count"><?php echo $total_qty; ?></span>
            </a>
        </div>
        </div>
        <script src="../../js/shop.js?v=<?php echo time(); ?>"></script>
    </header>