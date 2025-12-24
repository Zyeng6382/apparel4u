<?php
require '_base.php';
$_title = 'Homepage';
include 'layout/_head.php';
include 'layout/_shop-header.php';

// --- HELPER: Get Products ---
function getProducts($_db, $col, $val, $limit = 4)
{
    $sql = "SELECT DISTINCT p.product_id, p.name, p.price,
    (
        SELECT image_url 
        FROM image 
        WHERE product_id = p.product_id 
        LIMIT 1
    ) AS image
    FROM product p
    JOIN product_variant pv 
        ON pv.product_id = p.product_id
    WHERE p.$col = ?
    AND pv.product_status = 'Active'
    LIMIT $limit
";
    $stmt = $_db->prepare($sql);
    $stmt->execute([$val]);
    return $stmt->fetchAll();
}

// ==========================================
// 1. GLOBAL SETUP (User & Wishlist)
// ==========================================
$wishlist_arr = [];

if ($_user['id']) {
    $stmt = $_db->prepare("SELECT product_id FROM wishlist WHERE customer_id = ?");
    $stmt->execute([$_user['id']]);
    $wishlist_arr = $stmt->fetchAll(PDO::FETCH_COLUMN);
}

// ==========================================
// 2. SCORING & RECOMMENDATION ENGINE
// ==========================================
$recommend_category = 'Female'; // Default
$scores = ['Female' => 0, 'Male' => 0, 'Kids' => 0, 'Baby' => 0];

if ($_user['id']) {
    // 1. Wishlist Points (+1)
    $stmt = $_db->prepare("
        SELECT p.audience_type, COUNT(*) as count 
        FROM wishlist w
        JOIN product p ON w.product_id = p.product_id
        WHERE w.customer_id = ?
        GROUP BY p.audience_type
    ");
    $stmt->execute([$_user['id']]);
    $wish_stats = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    foreach ($wish_stats as $type => $count) if (isset($scores[$type])) $scores[$type] += ($count * 2);

    // 2. Order History Points (+2)
    $stmt = $_db->prepare("
        SELECT p.audience_type, SUM(oi.order_qty) as total_qty
        FROM `order` o
        JOIN order_item oi ON o.order_id = oi.order_id
        JOIN product p ON oi.product_id = p.product_id
        JOIN cart c ON o.cart_id = c.cart_id
        WHERE c.customer_id = ?
        GROUP BY p.audience_type
    ");
    $stmt->execute([$_user['id']]);
    $order_stats = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    foreach ($order_stats as $type => $qty) if (isset($scores[$type])) $scores[$type] += ($qty * 2);

    // 3. Gender Bonus (+5)
    $stmt = $_db->prepare("SELECT gender FROM customer WHERE customer_id = ?");
    $stmt->execute([$_user['id']]);
    $db_user = $stmt->fetch();

    if ($db_user) {
        if ($db_user->gender == 'M') $scores['Male'] += 4;
        elseif ($db_user->gender == 'F') $scores['Female'] += 4;
    }
}

// ==========================================
// 3. SEARCH LOGIC
// ==========================================
$search_results = [];
$search_title = "";
$is_search_mode = false;

if (isset($_GET['img_search']) && !empty($_GET['img_search'])) {
    $is_search_mode = true;
    $search_title = "Visual Search Results";

    // 1. Prepare the filenames from Python
    $filenames = explode(',', $_GET['img_search']);
    $image_conditions = [];
    $params = [];

    foreach ($filenames as $name) {
        $clean_name = trim($name);
        // Security clean
        $clean_name = preg_replace('/[^a-zA-Z0-9\-_]/', '', $clean_name);

        if (!empty($clean_name)) {
            // Search if image_url contains the filename
            $image_conditions[] = "i.image_url LIKE ?";
            $params[] = "%" . $clean_name . "%";
        }
    }

    if (!empty($image_conditions)) {
        $sql_or = implode(' OR ', $image_conditions);
        
        $sql = "SELECT DISTINCT p.product_id, p.name, p.price,
                (
                    SELECT image_url 
                    FROM image 
                    WHERE product_id = p.product_id 
                    LIMIT 1
                ) AS image
                FROM product p
                JOIN image i ON p.product_id = i.product_id
                WHERE ($sql_or)
                    AND EXISTS (
                        SELECT 1
                        FROM product_variant pv
                        WHERE pv.product_id = p.product_id
                            AND pv.product_status = 'Active'
                    )";

        $stmt = $_db->prepare($sql);
        $stmt->execute($params);
        $search_results = $stmt->fetchAll();
    }

    // Fallback if empty
    if (empty($search_results)) {
        $search_title = "No exact visual matches found.";
    }
} elseif (isset($_GET['q'])) {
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
                    (
                        SELECT image_url 
                        FROM image 
                        WHERE product_id = p.product_id 
                        LIMIT 1
                    ) AS image
                    FROM product p
                    WHERE ($sql_strict)
                        AND EXISTS (
                        SELECT 1
                        FROM product_variant pv
                        WHERE pv.product_id = p.product_id
                            AND pv.product_status = 'Active'
                    )";
            $stmt = $_db->prepare($sql);
            $stmt->execute($params);
            $search_results = $stmt->fetchAll();
        }
        if (empty($search_results) && count($conditions) > 1) {
            $sql_broad = implode(' OR ', $conditions);
            $sql = "SELECT p.product_id, p.name, p.price,
                    (
                        SELECT image_url 
                        FROM image 
                        WHERE product_id = p.product_id 
                        LIMIT 1
                    ) AS image
                    FROM product p
                    WHERE ($sql_broad)
                        AND EXISTS (
                        SELECT 1
                        FROM product_variant pv
                        WHERE pv.product_id = p.product_id
                            AND pv.product_status = 'Active'
                    )";
            $stmt = $_db->prepare($sql);
            $stmt->execute($params);
            $search_results = $stmt->fetchAll();
            if (!empty($search_results)) $search_title .= " (Similar Matches)";
        }
    }
}

// ==========================================
// 4. PREPARE SECTIONS (Standard Mode)
// ==========================================
if (!$is_search_mode) {
    // Define Sections
    $sections = [
        'Female' => [
            'title' => 'Female Apparel',
            'link' => 'page/products/category.php?audience=Female',
            'link' => 'page/products/category.php?audience=Female',
            'products' => getProducts($_db, 'audience_type', 'Female')
        ],
        'Male'   => [
            'title' => 'Male Apparel',
            'link' => 'page/products/category.php?audience=Male',
            'link' => 'page/products/category.php?audience=Male',
            'products' => getProducts($_db, 'audience_type', 'Male')
        ],
        'Kids'   => [
            'title' => 'Kids Apparel',
            'link' => 'page/products/category.php?audience=Kids',
            'link' => 'page/products/category.php?audience=Kids',
            'products' => getProducts($_db, 'audience_type', 'Kids')
        ],
        'Baby'   => [
            'title' => 'Baby Apparel',
            'link' => 'page/products/category.php?audience=Baby',
            'link' => 'page/products/category.php?audience=Baby',
            'products' => getProducts($_db, 'audience_type', 'Baby')
        ]
    ];

    // Sort based on scores
    uksort($sections, function ($keyA, $keyB) use ($scores) {
        $scoreA = $scores[$keyA] ?? 0;
        $scoreB = $scores[$keyB] ?? 0;
        if ($scoreA == $scoreB) return 0;
        return ($scoreA > $scoreB) ? -1 : 1;
    });

    // Add Recommended Badge
    $firstKey = array_key_first($sections);
    if ($scores[$firstKey] > 0) {
        $sections[$firstKey]['title'] .= ' <span style="font-size:11px; background:#5e3f44; color:white; padding:3px 8px; border-radius:10px; margin-left:10px; vertical-align:middle; text-transform:uppercase; letter-spacing:1px;">Recommended</span>';
    }
}
?>

<div class="shop-wrapper">

    <?php if ($is_search_mode): ?>
        <div class="shop-container" style="padding-top: 40px; min-height: 60vh;">
            <h2 class="section-title" style="margin-top: 0; text-align: left;">
                <?php echo $search_title; ?>
            </h2>
            <a href="/Apparel4U/index.php" style="color:#777; text-decoration:none;">&larr; Back to Home</a>

            <?php if (!empty($search_results)): ?>
                <div class="product-grid" style="margin-top:20px;">
                    <?php foreach ($search_results as $p): ?>
                        <?php
                        $img = $p->image ? $p->image : '';
                        // Heart Logic Now Works because $wishlist_arr is defined globally
                        $is_fav = in_array($p->product_id, $wishlist_arr);
                        $active_class = $is_fav ? 'active' : '';
                        $icon_class   = $is_fav ? 'fa-solid' : 'fa-regular';
                        $icon_color   = $is_fav ? '#dc3545' : '#ccc';
                        ?>
                        <a href="page/products/product-detail.php?id=<?php echo $p->product_id; ?>" class="product-card">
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
            <img src="image/product/testjeans.jpg" alt="Hero Banner">
            <div class="hero-overlay"></div>
        </div>

        <?php foreach ($sections as $key => $sec): ?>
            <div id="<?php echo strtolower($key); ?>-section">
                <h2 class="section-title"><?php echo $sec['title']; ?></h2>
                <div class="see-all-container">
                    <a href="<?php echo $sec['link']; ?>" class="see-all-btn">See All <?php echo $key; ?> Products</a>
                </div>
                <div class="product-grid">
                    <?php
                    foreach ($sec['products'] as $p):
                    ?>
                        <?php
                        $img = $p->image ? $p->image : '';
                        $is_fav = in_array($p->product_id, $wishlist_arr);
                        $active_class = $is_fav ? 'active' : '';
                        $icon_class   = $is_fav ? 'fa-solid' : 'fa-regular';
                        $icon_color   = $is_fav ? '#dc3545' : '#ccc';

                        $detail_url = "page/products/product-detail.php?id=" . $p->product_id;
                        $handler_path = "page/cart/wishlist-handler.php";
                        ?>

                        <div class="product-card"
                            style="cursor: pointer; position: relative;"
                            onclick="if(!event.target.closest('.wishlist-btn')) location.href='<?php echo $detail_url; ?>'">

                            <div class="card-image" style="background: #eee url('<?php echo $img; ?>') center/cover;">

                                <?php if (isset($_user['id']) && $_user['id']): ?>
                                    <button class="wishlist-btn <?php echo $active_class; ?>"
                                        style="position: absolute; top: 10px; right: 10px; z-index: 100;"
                                        onclick="toggleWishlistHome(event, '<?php echo $p->product_id; ?>', this)">
                                        <i class="<?php echo $icon_class; ?> fa-heart" style="color: <?php echo $icon_color; ?>;"></i>
                                    </button>
                                <?php endif; ?>

                            </div>

                            <div class="card-info">
                                <div class="card-title"><?php echo $p->name; ?></div>
                                <div class="card-price">RM <?php echo number_format($p->price, 2); ?></div>
                            </div>

                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>

    <?php endif; ?>

</div>

<script>
    function toggleWishlistHome(e, productId, btn) {
        e.preventDefault();
        e.stopPropagation();

        console.log("Adding/Removing Wishlist: " + productId);

        let icon = btn.querySelector('i');
        let isLiked = icon.classList.contains('fa-solid');

        if (isLiked) {
            icon.classList.remove('fa-solid');
            icon.classList.add('fa-regular');
            icon.style.color = '#ccc';
        } else {
            icon.classList.remove('fa-regular');
            icon.classList.add('fa-solid');
            icon.style.color = '#dc3545';
        }

        let formData = new FormData();
        formData.append('product_id', productId);

        fetch('page/cart/wishlist-handler.php', {
                method: 'POST',
                body: formData
            })
            .then(r => r.json())
            .then(d => console.log(d))
            .catch(e => console.error(e));

        btn.style.transform = "scale(1.2)";
        setTimeout(() => {
            btn.style.transform = "scale(1)";
        }, 200);
    }
</script>

<?php include 'layout/_foot.php'; ?>