<?php
include '../../_base.php'; // <--- FIXED PATH
$_title = 'Home | Apparel4U';
include '../../layout/shop_header.php';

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
// 1. SEARCH LOGIC
// 1. SEARCH LOGIC
$search_query = isset($_GET['q']) ? trim($_GET['q']) : '';
$search_results = [];

if (!empty($search_query)) {
    $sql = "SELECT p.product_id, p.name, p.price, 
           (SELECT image_url FROM image WHERE product_id = p.product_id LIMIT 1) as image
           FROM product p 
           WHERE p.name LIKE ? AND p.product_status = 'Active'";

    $stmt = $_db->prepare($sql);
    $stmt->execute(["%$search_query%"]);
    $search_results = $stmt->fetchAll();
} else {
    // 2. FETCH SECTIONS (Normal View)
    $products_woman = getProducts($_db, 'audience_type', 'Female');
    $products_man   = getProducts($_db, 'audience_type', 'Male');
    $products_kids  = getProducts($_db, 'audience_type', 'Kids');
    $products_baby  = getProducts($_db, 'audience_type', 'Baby');
}
?>

<div class="shop-wrapper">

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

        </div>

        <div id="man-section">
            <h2 class="section-title">Male Apparel</h2>
            <div class="see-all-container">
                <a href="category.php?audience=Male" class="see-all-btn">See All Male Products</a>
            </div>
            <div class="product-grid">
                <?php foreach ($products_man as $p): ?>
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

        </div>

        <div id="kids-section">
            <h2 class="section-title">Kids Apparel</h2>
            <div class="see-all-container">
                <a href="category.php?audience=Kids" class="see-all-btn">See All Kids Products</a>
            </div>
            <div class="product-grid">
                <?php foreach ($products_kids as $p): ?>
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

        </div>

        <div id="baby-section">
            <h2 class="section-title">Baby Apparel</h2>
            <div class="see-all-container">
                <a href="category.php?audience=Baby" class="see-all-btn">See All Baby Products</a>
            </div>
            <div class="product-grid">
                <?php foreach ($products_baby as $p): ?>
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

        </div>

    <?php endif; ?>

</div>

<?php include '../../layout/_foot.php'; ?>