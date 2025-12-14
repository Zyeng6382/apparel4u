<?php
include '../../_base.php'; // <--- FIXED PATH
$_title = 'Home | Apparel4U';
include '../../layout/shop_header.php';

// --- GET USER WISHLIST (Mock User CUS-025) ---
$customer_id = 'CUS-025';
$stmt = $_db->prepare("SELECT product_id FROM wishlist WHERE customer_id = ?");
$stmt->execute([$customer_id]);
$wishlist_arr = $stmt->fetchAll(PDO::FETCH_COLUMN); // Returns array like ['P001', 'P002']

// --- HELPER FUNCTION (PDO Version) ---
function getProducts($_db, $col, $val, $limit = 4)
{
    $list = [];
    $sql = "SELECT p.product_id, p.name, p.price, 
            (SELECT image_url FROM image WHERE product_id = p.product_id LIMIT 1) as image
            FROM product p 
            WHERE p.$col = ? AND p.product_status = 'Active' 
            LIMIT $limit";

    $stmt = $_db->prepare($sql);
    $stmt->execute([$val]);
    return $stmt->fetchAll();
}

//Search Logic
$search_query = isset($_GET['q']) ? trim($_GET['q']) : '';
$search_results = [];

if (!empty($search_query)) {

    // Break search query into individual words
    // Example: "Summer Dress" -> ["Summer", "Dress"]
    $keywords = explode(' ', $search_query);
    $params = [];
    $conditions = [];

    foreach ($keywords as $word) {
        if (!empty($word)) {
            $conditions[] = "p.name LIKE ?";
            $params[] = "%$word%";
        }
    }

    // Combine with AND (Must contain Word A AND Word B)
    if (!empty($conditions)) {
        $sql_condition = implode(' AND ', $conditions);

        $sql = "SELECT p.product_id, p.name, p.price, 
               (SELECT image_url FROM image WHERE product_id = p.product_id LIMIT 1) as image
               FROM product p 
               WHERE ($sql_condition) AND p.product_status = 'Active'";

        $stmt = $_db->prepare($sql);
        $stmt->execute($params);
        $search_results = $stmt->fetchAll();
    }
} else {
    // 2. FETCH SECTIONS (Normal View)
    $products_woman = getProducts($_db, 'audience_type', 'Female');
    $products_man   = getProducts($_db, 'audience_type', 'Male');
    $products_kids  = getProducts($_db, 'audience_type', 'Kids');
    $products_baby  = getProducts($_db, 'audience_type', 'Baby');
}
?>

<?php if (!empty($search_query)): ?>
    <div class="shop-container" style="padding-top: 40px; min-height: 60vh;">
        <h2 class="section-title" style="margin-top: 0; text-align: left;">
            Search Results for "<?php echo htmlspecialchars($search_query); ?>"
        </h2>
        <a href="dashboard.php" style="color:#777; text-decoration:none;">&larr; Back to Home</a>

        <?php if (!empty($search_results)): ?>
            <div class="product-grid" style="margin-top:20px;">
                <?php foreach ($search_results as $p): ?>
                    <?php $img = $p->image ? $p->image : '../../image/testjeans.jpg'; ?>
                    <a href="product_detail.php?id=<?php echo $p->product_id; ?>" class="product-card">
                        <div class="card-image" style="background: #eee url('<?php echo $img; ?>') center/cover;"></div>
                        <div class="card-info">
                            <div class="card-title"><?php echo $p->name; ?></div>
                            <div class="card-price">RM <?php echo number_format($p->price, 2); ?></div>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p style="text-align:center; padding:50px; color:#999;">No products found.</p>
        <?php endif; ?>
    </div>

<?php else: ?>

    <div class="hero-banner">
        <img src="../../image/testjeans.jpg" alt="Hero Banner">
        <div class="hero-overlay"></div>
    </div>

    <div id="woman-section">
        <h2 class="section-title">Female Apparel</h2>
        <div class="see-all-container">
            <a href="category.php?audience=Female" class="see-all-btn">See All Female Products</a>
        </div>

        <div class="product-grid">
            <?php foreach ($products_woman as $p): ?>

                <?php
                $img = $p->image ? $p->image : '../../image/testjeans.jpg';
                // Check if this product is in the wishlist array
                $is_fav = in_array($p->product_id, $wishlist_arr);
                $active_class = $is_fav ? 'active' : '';
                $icon_class   = $is_fav ? 'fa-solid' : 'fa-regular';
                $icon_color   = $is_fav ? '#dc3545' : '#ccc';
                ?>

                <a href="product_detail.php?id=<?php echo $p->product_id; ?>" class="product-card">

                    <div class="card-image" style="background: #eee url('<?php echo $img; ?>') center/cover;">

                        <button class="wishlist-btn <?php echo $active_class; ?>"
                            onclick="toggleWishlist(event, '<?php echo $p->product_id; ?>', this)">
                            <i class="<?php echo $icon_class; ?> fa-heart" style="color: <?php echo $icon_color; ?>;"></i>
                        </button>

                    </div>

                    <div class="card-info">
                        <div class="card-title"><?php echo $p->name; ?></div>
                        <div class="card-price">RM <?php echo number_format($p->price, 2); ?></div>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>

    </div>

    <div id="man-section">
        <h2 class="section-title">Male Apparel</h2>
        <div class="see-all-container">
            <a href="category.php?audience=Male" class="see-all-btn">See All Male Products</a>
        </div>
        <div class="product-grid">
            <?php foreach ($products_man as $p): ?>
                <?php
                $img = $p->image ? $p->image : '../../image/testjeans.jpg';
                // Check if this product is in the wishlist array
                $is_fav = in_array($p->product_id, $wishlist_arr);
                $active_class = $is_fav ? 'active' : '';
                $icon_class   = $is_fav ? 'fa-solid' : 'fa-regular';
                $icon_color   = $is_fav ? '#dc3545' : '#ccc';
                ?>

                <a href="product_detail.php?id=<?php echo $p->product_id; ?>" class="product-card">

                    <div class="card-image" style="background: #eee url('<?php echo $img; ?>') center/cover;">

                        <button class="wishlist-btn <?php echo $active_class; ?>"
                            onclick="toggleWishlist(event, '<?php echo $p->product_id; ?>', this)">
                            <i class="<?php echo $icon_class; ?> fa-heart" style="color: <?php echo $icon_color; ?>;"></i>
                        </button>

                    </div>

                    <div class="card-info">
                        <div class="card-title"><?php echo $p->name; ?></div>
                        <div class="card-price">RM <?php echo number_format($p->price, 2); ?></div>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>

    </div>

    <div id="kids-section">
        <h2 class="section-title">Kids Apparel</h2>
        <div class="see-all-container">
            <a href="category.php?audience=Kids" class="see-all-btn">See All Kids Products</a>
        </div>
        <div class="product-grid">
            <?php foreach ($products_kids as $p): ?>
                <?php
                $img = $p->image ? $p->image : '../../image/testjeans.jpg';
                // Check if this product is in the wishlist array
                $is_fav = in_array($p->product_id, $wishlist_arr);
                $active_class = $is_fav ? 'active' : '';
                $icon_class   = $is_fav ? 'fa-solid' : 'fa-regular';
                $icon_color   = $is_fav ? '#dc3545' : '#ccc';
                ?>

                <a href="product_detail.php?id=<?php echo $p->product_id; ?>" class="product-card">

                    <div class="card-image" style="background: #eee url('<?php echo $img; ?>') center/cover;">

                        <button class="wishlist-btn <?php echo $active_class; ?>"
                            onclick="toggleWishlist(event, '<?php echo $p->product_id; ?>', this)">
                            <i class="<?php echo $icon_class; ?> fa-heart" style="color: <?php echo $icon_color; ?>;"></i>
                        </button>

                    </div>

                    <div class="card-info">
                        <div class="card-title"><?php echo $p->name; ?></div>
                        <div class="card-price">RM <?php echo number_format($p->price, 2); ?></div>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>

    </div>

    <div id="baby-section">
        <h2 class="section-title">Baby Apparel</h2>
        <div class="see-all-container">
            <a href="category.php?audience=Baby" class="see-all-btn">See All Baby Products</a>
        </div>
        <div class="product-grid">
            <?php foreach ($products_baby as $p): ?>
                <?php
                $img = $p->image ? $p->image : '../../image/testjeans.jpg';
                // Check if this product is in the wishlist array
                $is_fav = in_array($p->product_id, $wishlist_arr);
                $active_class = $is_fav ? 'active' : '';
                $icon_class   = $is_fav ? 'fa-solid' : 'fa-regular';
                $icon_color   = $is_fav ? '#dc3545' : '#ccc';
                ?>

                <a href="product_detail.php?id=<?php echo $p->product_id; ?>" class="product-card">

                    <div class="card-image" style="background: #eee url('<?php echo $img; ?>') center/cover;">

                        <button class="wishlist-btn <?php echo $active_class; ?>"
                            onclick="toggleWishlist(event, '<?php echo $p->product_id; ?>', this)">
                            <i class="<?php echo $icon_class; ?> fa-heart" style="color: <?php echo $icon_color; ?>;"></i>
                        </button>

                    </div>

                    <div class="card-info">
                        <div class="card-title"><?php echo $p->name; ?></div>
                        <div class="card-price">RM <?php echo number_format($p->price, 2); ?></div>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>

    </div>

<?php endif; ?>

</div>

<?php include '../../layout/_foot.php'; ?>