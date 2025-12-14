<?php
include '../../_base.php'; 
$_title = 'Home | Apparel4U';
include '../../layout/shop_header.php';

// --- HELPER: Get Products ---
function getProducts($_db, $col, $val, $limit = 4) {
    $sql = "SELECT p.product_id, p.name, p.price, 
            (SELECT image_url FROM image WHERE product_id = p.product_id LIMIT 1) as image
            FROM product p 
            WHERE p.$col = ? AND p.product_status = 'Active' 
            LIMIT $limit";
    $stmt = $_db->prepare($sql);
    $stmt->execute([$val]);
    return $stmt->fetchAll();
}

// ==========================================
// 1. PERSONALIZATION ENGINE
// ==========================================

// A. IDENTIFY USER
// Try Session first, otherwise fallback to Mock User (For Testing)
$current_user = $_SESSION['user'] ?? null;
$current_user_id = $current_user ? $current_user->customer_id : 'CUS-025'; 

// B. DEFAULT RECOMMENDATION
$recommend_category = 'Female'; 

// C. RUN INTELLIGENT LOGIC
if ($current_user_id) {
    
    // PRIORITY 1: Check Wishlist (Explicit Interest)
    $stmt = $_db->prepare("
        SELECT p.audience_type, COUNT(*) as count 
        FROM wishlist w
        JOIN product p ON w.product_id = p.product_id
        WHERE w.customer_id = ?
        GROUP BY p.audience_type
        ORDER BY count DESC
        LIMIT 1
    ");
    $stmt->execute([$current_user_id]);
    $top_wish = $stmt->fetch();

    if ($top_wish) {
        $recommend_category = $top_wish->audience_type;
    } else {
        // PRIORITY 2: Check Order History (Past Behavior)
        // If wishlist is empty, check what they actually bought
        $stmt = $_db->prepare("
            SELECT p.audience_type, SUM(oi.order_qty) as total_qty
            FROM `order` o
            JOIN order_item oi ON o.order_id = oi.order_id
            JOIN product p ON oi.product_id = p.product_id
            JOIN cart c ON o.cart_id = c.cart_id
            WHERE c.customer_id = ?
            GROUP BY p.audience_type
            ORDER BY total_qty DESC
            LIMIT 1
        ");
        $stmt->execute([$current_user_id]);
        $top_order = $stmt->fetch();

        if ($top_order) {
            $recommend_category = $top_order->audience_type;
        } else {
            // PRIORITY 3: Check Gender (Demographic)
            // Fetch gender from DB to be sure
            $stmt = $_db->prepare("SELECT gender FROM customer WHERE customer_id = ?");
            $stmt->execute([$current_user_id]);
            $db_user = $stmt->fetch();
            
            if ($db_user && $db_user->gender == 'M') {
                $recommend_category = 'Male';
            }
        }
    }
}

// ==========================================
// 2. SEARCH LOGIC
// ==========================================
$search_results = [];
$search_title = "";
$is_search_mode = false;

if (isset($_GET['img_search']) && !empty($_GET['img_search'])) {
    $is_search_mode = true;
    $ids = $_GET['img_search'];
    if (preg_match('/^[0-9,]+$/', $ids)) {
        $sql = "SELECT p.product_id, p.name, p.price, 
               (SELECT image_url FROM image WHERE product_id = p.product_id LIMIT 1) as image
               FROM product p 
               WHERE p.product_id IN ($ids) AND p.product_status = 'Active'";
        $stmt = $_db->query($sql);
        $search_results = $stmt->fetchAll();
        $search_title = "Visual Search Results";
    }
}
elseif (isset($_GET['q'])) {
    $q = trim($_GET['q']);
    if (!empty($q)) {
        $is_search_mode = true;
        $search_title = 'Search Results for "' . htmlspecialchars($q) . '"';
        $keywords = explode(' ', $q);
        $params = [];
        $conditions = [];
        foreach ($keywords as $word) {
            if (!empty($word)) {
                $conditions[] = "p.name LIKE ?";
                $params[] = "%$word%";
            }
        }
        if (!empty($conditions)) {
            $sql_strict = implode(' AND ', $conditions);
            $sql = "SELECT p.product_id, p.name, p.price, 
                   (SELECT image_url FROM image WHERE product_id = p.product_id LIMIT 1) as image
                   FROM product p 
                   WHERE ($sql_strict) AND p.product_status = 'Active'";
            $stmt = $_db->prepare($sql);
            $stmt->execute($params);
            $search_results = $stmt->fetchAll();
        }
        if (empty($search_results) && count($conditions) > 1) {
            $sql_broad = implode(' OR ', $conditions);
            $sql = "SELECT p.product_id, p.name, p.price, 
                   (SELECT image_url FROM image WHERE product_id = p.product_id LIMIT 1) as image
                   FROM product p 
                   WHERE ($sql_broad) AND p.product_status = 'Active'";
            $stmt = $_db->prepare($sql);
            $stmt->execute($params);
            $search_results = $stmt->fetchAll();
            if(!empty($search_results)) $search_title .= " (Similar Matches)";
        }
    }
}

// ==========================================
// 3. PREPARE SECTIONS
// ==========================================
if (!$is_search_mode) {
    // 1. Get Wishlist IDs (To show active hearts)
    $wishlist_arr = [];
    if ($current_user_id) {
        $stmt = $_db->prepare("SELECT product_id FROM wishlist WHERE customer_id = ?");
        $stmt->execute([$current_user_id]);
        $wishlist_arr = $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    // 2. Define All Sections
    $sections = [
        'Female' => [
            'title' => 'Female Apparel', 
            'link' => 'category.php?audience=Female', 
            'products' => getProducts($_db, 'audience_type', 'Female')
        ],
        'Male'   => [
            'title' => 'Male Apparel',   
            'link' => 'category.php?audience=Male',   
            'products' => getProducts($_db, 'audience_type', 'Male')
        ],
        'Kids'   => [
            'title' => 'Kids Apparel',   
            'link' => 'category.php?audience=Kids',   
            'products' => getProducts($_db, 'audience_type', 'Kids')
        ],
        'Baby'   => [
            'title' => 'Baby Apparel',   
            'link' => 'category.php?audience=Baby',   
            'products' => getProducts($_db, 'audience_type', 'Baby')
        ]
    ];

    // 3. Reorder: Move Recommended to Top
    if (isset($sections[$recommend_category])) {
        $rec_data = $sections[$recommend_category];
        unset($sections[$recommend_category]); 
        
        $rec_data['title'] .= ' <span style="font-size:11px; background:#5e3f44; color:white; padding:3px 8px; border-radius:10px; margin-left:10px; vertical-align:middle; text-transform:uppercase; letter-spacing:1px;">Recommended</span>';
        
        // Merge to put recommended first
        $sections = array_merge([$recommend_category => $rec_data], $sections);
    }
}
?>

<div class="shop-wrapper">

    <?php if ($is_search_mode): ?>
        <div class="shop-container" style="padding-top: 40px; min-height: 60vh;">
            <h2 class="section-title" style="margin-top: 0; text-align: left;">
                <?php echo $search_title; ?>
            </h2>
            <a href="dashboard.php" style="color:#777; text-decoration:none;">&larr; Back to Home</a>

           <?php if (!empty($search_results)): ?>
                <div class="product-grid" style="margin-top:20px;">
                    <?php foreach ($search_results as $p): ?>
                        <?php 
                            $img = $p->image ? $p->image : '../../image/testjeans.jpg'; 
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
            <?php else: ?>
                <div style="text-align: center; padding: 80px; color: #999;">
                    <i class="fa-solid fa-shirt" style="font-size: 50px; margin-bottom: 20px; color: #ddd;"></i>
                    <h3>No matching products found.</h3>
                    <p>We couldn't find an exact match. Try a broader search term.</p>
                </div>
            <?php endif; ?>
        </div>

    <?php else: ?>
        <div class="hero-banner">
            <img src="../../image/testjeans.jpg" alt="Hero Banner">
            <div class="hero-overlay"></div>
        </div>

        <?php foreach ($sections as $key => $sec): ?>
            <div id="<?php echo strtolower($key); ?>-section">
                <h2 class="section-title"><?php echo $sec['title']; ?></h2>
                
                <div class="see-all-container">
                    <a href="<?php echo $sec['link']; ?>" class="see-all-btn">See All <?php echo $key; ?> Products</a>
                </div>
                
                <div class="product-grid">
                    <?php foreach ($sec['products'] as $p): ?>
                        <?php 
                            $img = $p->image ? $p->image : '../../image/testjeans.jpg'; 
                            // Heart Logic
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
        <?php endforeach; ?>

    <?php endif; ?>

</div>

<?php include '../../layout/_foot.php'; ?>