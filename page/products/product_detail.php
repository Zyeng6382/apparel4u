<?php

include '../../_base.php';

// 1. GET ID
$product_id = isset($_GET['id']) ? $_GET['id'] : '';

if (empty($product_id)) {
    header("Location: dashboard.php");
    exit();
}

// 2. FETCH PRODUCT INFO (PDO)
$stmt = $_db->prepare("SELECT * FROM product WHERE product_id = ?");
$stmt->execute([$product_id]);
$product = $stmt->fetch();

if (!$product) {
    die("Product not found.");
}

// 3. FETCH COLORS (PDO)
$available_colors = [];
$stmt = $_db->prepare("
    SELECT DISTINCT c.color_name, c.color_code 
    FROM product_variant pv 
    JOIN product_color c ON pv.color_id = c.color_id 
    WHERE pv.product_id = ? AND pv.product_qty > 0
");
$stmt->execute([$product_id]);
$available_colors = $stmt->fetchAll();

// 4. FETCH SIZES (PDO)
$stmt = $_db->prepare("SELECT DISTINCT size FROM product_variant WHERE product_id = ? AND product_qty > 0");
$stmt->execute([$product_id]);
$size_rows = $stmt->fetchAll();

$available_sizes = [];
foreach ($size_rows as $row) $available_sizes[] = $row->size;

// Sort Sizes Logic
$size_order = ['XXS', 'XS', 'S', 'M', 'L', 'XL', 'XXL'];
usort($available_sizes, function ($a, $b) use ($size_order) {
    $pos_a = array_search($a, $size_order);
    $pos_b = array_search($b, $size_order);
    return ($pos_a === false ? 99 : $pos_a) - ($pos_b === false ? 99 : $pos_b);
});

// 5. FETCH IMAGES (PDO)
$images = [];
$stmt = $_db->prepare("SELECT image_url FROM image WHERE product_id = ?");
$stmt->execute([$product_id]);
$img_rows = $stmt->fetchAll();

foreach ($img_rows as $row) $images[] = $row->image_url;
if (empty($images)) $images[] = '../../image/testjeans.jpg';

// 6. FETCH WISHLIST (FIX: This was missing!)
$customer_id = 'CUS-025';
$wishlist_arr = [];
try {
    $stmt = $_db->prepare("SELECT product_id FROM wishlist WHERE customer_id = ?");
    $stmt->execute([$customer_id]);
    $wishlist_arr = $stmt->fetchAll(PDO::FETCH_COLUMN);
} catch (Exception $e) {
}

// 7. FETCH VARIANT STOCK DATA (NEW LOGIC)
$stmt = $_db->prepare("
    SELECT c.color_name, pv.size, pv.product_qty 
    FROM product_variant pv
    JOIN product_color c ON pv.color_id = c.color_id
    WHERE pv.product_id = ?
");
$stmt->execute([$product_id]);
$variants = $stmt->fetchAll();

$stock_data = [];
foreach ($variants as $v) {
    $key = $v->color_name . '_' . $v->size;
    $stock_data[$key] = $v->product_qty;
}

$_title = $product->name . ' | Apparel4U';
include '../../layout/_shop-header.php';
?>

<link rel="stylesheet" href="../../css/shop.css">

<script>
    var stockData = <?php echo json_encode($stock_data); ?>;
    console.log("Loaded Stock Data:", stockData);
</script>

<div class="shop-wrapper" style="background-color: #f5f5f5; padding-bottom: 50px;">

    <div class="shop-container" style="padding: 20px 0; font-size: 14px; color: #666;">
        <a href="dashboard.php" style="color: #666; text-decoration:none;">Home</a>
        <span style="margin: 0 5px;">&gt;</span>
        <a href="/products/category.php?audience=<?php echo $product->audience_type; ?>" style="color: #666; text-decoration:none;">
            <?php echo $product->audience_type; ?>
        </a>
        <span style="margin: 0 5px;">&gt;</span>
        <span style="color: #333; font-weight: bold;"><?php echo $product->name; ?></span>
    </div>

    <div class="shop-container product-card-container">
        <div class="product-detail-wrapper">

            <div class="gallery-section">
                <div class="main-image-box">
                    <img src="<?php echo $images[0]; ?>" alt="Main" id="mainImg" onerror="this.src='../../image/testjeans.jpg'">
                </div>
                <div class="thumbnail-list">
                    <?php foreach ($images as $img): ?>
                        <div class="thumb"
                            data-src="<?php echo $img; ?>"
                            style="background-image:url('<?php echo $img; ?>')">
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="info-section">

                <?php
                // Check status
                $is_fav = in_array($product_id, $wishlist_arr);
                $active_class = $is_fav ? 'active' : '';
                $icon_class   = $is_fav ? 'fa-solid' : 'fa-regular';
                $icon_color   = $is_fav ? '#dc3545' : '#ccc';
                ?>

                <div style="display:flex; justify-content:space-between; align-items:flex-start;">
                    <h1 class="pd-title"><?php echo $product->name; ?></h1>

                    <button class="wishlist-btn <?php echo $active_class; ?>"
                        style="position:relative; top:0; right:0; background:#f9f9f9;"
                        onclick="toggleWishlist(event, '<?php echo $product->product_id; ?>', this, '../member/wishlist_handler.php')">
                        <i class="<?php echo $icon_class; ?> fa-heart" style="color: <?php echo $icon_color; ?>;"></i>
                    </button>
                </div>

                <div class="pd-meta">
                    <span class="pd-rating">4.9 <i class="fa-solid fa-star" style="color: #5e3f44;"></i></span>
                    <span class="pd-divider">|</span>
                    <span class="pd-sold">Hot Selling</span>
                </div>

                <div class="pd-price-box">
                    <span class="current-price">RM <?php echo number_format($product->price, 2); ?></span>
                </div>

                <div class="pd-description" style="margin-bottom: 25px; color: #555; line-height: 1.6; font-size: 14px;">
                    <?php echo nl2br($product->description); ?>
                </div>

                <form action="../cart/cart_action.php" method="POST" id="addToCartForm">
                    <input type="hidden" name="product_id" value="<?php echo $product->product_id; ?>">
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="name" value="<?php echo $product->name; ?>">
                    <input type="hidden" name="price" value="<?php echo $product->price; ?>">
                    <input type="hidden" name="image" value="<?php echo $images[0]; ?>">

                    <div class="pd-option-row">
                        <span class="option-label">Color</span>
                        <div class="option-values">
                            <?php if (!empty($available_colors)): ?>
                                <?php foreach ($available_colors as $c): ?>
                                    <label class="option-btn">
                                        <input type="radio" name="color" value="<?php echo $c->color_name; ?>">
                                        <span><?php echo $c->color_name; ?></span>
                                    </label>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <span style="color:#999; font-size:13px;">No colors available.</span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="pd-option-row">
                        <span class="option-label">Size</span>
                        <div class="option-values">
                            <?php if (!empty($available_sizes)): ?>
                                <?php foreach ($available_sizes as $size): ?>
                                    <label class="option-btn">
                                        <input type="radio" name="size" value="<?php echo $size; ?>">
                                        <span><?php echo $size; ?></span>
                                    </label>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <span style="color:#999; font-size:13px;">No sizes available.</span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="pd-option-row">
                        <span class="option-label">Quantity</span>
                        <div style="display: flex; align-items: center; gap: 15px;">
                            <div class="qty-wrapper">
                                <button type="button" class="qty-btn qty-minus" onclick="updateDetailQty(-1)">-</button>
                                <input type="text" name="quantity" value="1" id="qtyInput" readonly data-max="99">
                                <button type="button" class="qty-btn qty-plus" onclick="updateDetailQty(1)">+</button>
                            </div>
                            <span id="stockDisplay" style="font-size: 12px; color: #888; font-weight: 500;"></span>
                        </div>
                    </div>

                    <div class="pd-actions">
                        <button type="submit" class="btn-cart">
                            <i class="fa-solid fa-cart-plus"></i> Add To Cart
                        </button>
                        <button type="button" class="btn-buy">Buy Now</button>
                    </div>
                </form>

            </div>
        </div>
    </div>
</div>

<?php include '../../layout/_foot.php'; ?>