<?php
// page/member/category.php
include '../../_base.php'; // <--- FIXED PATH

// 1. DETECT FILTER TYPE
$filter_col = '';
$filter_val = '';
$display_title = 'Products';

if (isset($_GET['audience'])) {
    $filter_col = 'audience_type';
    $filter_val = $_GET['audience']; 
    $display_title = $filter_val . "'s Collection";
} elseif (isset($_GET['cat'])) {
    $filter_col = 'category';
    $filter_val = $_GET['cat']; 
    $display_title = $filter_val;
} else {
    $filter_col = 'audience_type';
    $filter_val = 'Female';
    $display_title = "Woman's Collection";
}

$_title = "$display_title | Apparel4U";
include '../../layout/shop_header.php'; 

// 2. FETCH FROM DB
$display_products = [];
$sql = "SELECT p.product_id, p.name, p.price, 
       (SELECT image_url FROM image WHERE product_id = p.product_id LIMIT 1) as image
       FROM product p 
       WHERE p.$filter_col = ? AND p.product_status = 'Active'";

$stmt = $_db->prepare($sql);
$stmt->execute([$filter_val]);
$display_products = $stmt->fetchAll();
?>

<div class="shop-wrapper">
    <div class="shop-container" style="padding-top: 40px; min-height: 60vh;">
        
        <div style="margin-bottom: 30px;">
            <a href="dashboard.php" style="color: #888; text-decoration: none; font-size: 14px;">Home</a>
            <span style="color: #ccc; margin: 0 10px;">/</span>
            <span style="color: #5e3f44; font-weight: bold; font-size: 14px;"><?php echo $display_title; ?></span>
        </div>

        <h2 class="section-title" style="margin-top: 0; text-align: left; border-bottom: 1px solid #eee; padding-bottom: 20px;">
            <?php echo $display_title; ?>
        </h2>

        <?php if (!empty($display_products)): ?>
            <div class="product-grid">
                <?php foreach ($display_products as $p): ?>
                    <a href="product_detail.php?id=<?php echo $p->product_id; ?>" class="product-card">
                        <?php $img = $p->image ? $p->image : '../../image/testjeans.jpg'; ?>
                        <div class="card-image" style="background: #eee url('<?php echo $img; ?>') center/cover;"></div>
                        
                        <div class="card-info">
                            <div class="card-title"><?php echo $p->name; ?></div>
                            <div class="card-price">RM <?php echo number_format($p->price, 2); ?></div>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div style="text-align: center; padding: 80px; color: #999;">
                <i class="fa-solid fa-shirt" style="font-size: 50px; margin-bottom: 20px; color: #ddd;"></i>
                <h3>No products found in this section.</h3>
                <a href="dashboard.php" class="btn-buy" style="display:inline-block; margin-top: 20px; text-decoration:none;">Back to Home</a>
            </div>
        <?php endif; ?>
        
    </div>
</div>

<?php include '../../layout/_foot.php'; ?>