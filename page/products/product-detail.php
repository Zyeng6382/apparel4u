<?php
require '../../_base.php';

// 1. GET ID
$product_id = isset($_GET['id']) ? $_GET['id'] : '';

if (empty($product_id)) {
    redirect('/Apparel4U/index.php');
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
if (empty($images)) $images[] = '';

// 6. FETCH WISHLIST 
$customer_id = $_user['id'];
$wishlist_arr = [];
try {
    $stmt = $_db->prepare("SELECT product_id FROM wishlist WHERE customer_id = ?");
    $stmt->execute([$customer_id]);
    $wishlist_arr = $stmt->fetchAll(PDO::FETCH_COLUMN);
} catch (Exception $e) {
}

// 7. FETCH VARIANT STOCK DATA (Separated Logic)
$stmt = $_db->prepare("
    SELECT c.color_name, pv.size, pv.product_qty, pv.product_status 
    FROM product_variant pv
    JOIN product_color c ON pv.color_id = c.color_id
    WHERE pv.product_id = ?
");
$stmt->execute([$product_id]);
$variants = $stmt->fetchAll();

$stock_data = [];
$status_data = [];

foreach ($variants as $v) {
    $key = $v->color_name . '_' . $v->size;
    $stock_data[$key] = (int)$v->product_qty;
    $status_data[$key] = $v->product_status;
}

// 8. FETCH VOUCHER DATA 
$current_user_id = $_user['id'] ?? null;
$currentLevel = null;
$used_voucher_ids = [];

if ($current_user_id) {
    // A. Get Membership Level
    try {
        $stmt = $_db->prepare("SELECT membership_lvl FROM customer WHERE customer_id = ?");
        $stmt->execute([$current_user_id]);
        $user_data = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user_data && !empty($user_data['membership_lvl'])) {
            $currentLevel = trim($user_data['membership_lvl']);
        } else {
            $currentLevel = 'Bronze';
        }
    } catch (Exception $e) {
    }

    // B. Get Used Voucher IDs 
    try {
        $stmt = $_db->prepare("SELECT voucher_id FROM customer_voucher WHERE customer_id = ? AND is_use = 1");
        $stmt->execute([$current_user_id]);
        $used_voucher_ids = $stmt->fetchAll(PDO::FETCH_COLUMN);
    } catch (Exception $e) {
    }
}

// C. Get Available Vouchers
$available_vouchers = [];

if ($currentLevel) {
    try {
        $stmt = $_db->prepare("SELECT * FROM voucher WHERE required_lvl = ?");
        $stmt->execute([$currentLevel]);
        $db_vouchers = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($db_vouchers as $v) {
            $jsType = ($v['voucher_type'] === 'Percentage-Off') ? 'percent' : 'fixed';
            $displayLabel = ($jsType === 'fixed')
                ? 'RM ' . number_format($v['discount_value'], 2) . ' OFF'
                : ($v['discount_value'] * 100) . '% Discount';

            $available_vouchers[] = [
                'id'        => $v['voucher_id'],
                'type'      => $jsType,
                'value'     => (float)$v['discount_value'],
                'min_spend' => (float)$v['minimum_spend'],
                'label'     => $displayLabel
            ];
        }
    } catch (Exception $e) {
    }
}

$_title = $product->name;
include '../../layout/_head.php';
include '../../layout/_shop-header.php';
?>

<script>
    console.log("Stock:", stockData);
    console.log("Status:", statusData);
</script>


<div class="shop-wrapper" style="background-color: #f5f5f5; padding-bottom: 50px;">
    <div id="cart-toast" class="cart-toast" style="display: none;">
        <i class="fa-solid fa-circle-check"></i>
        <span>Item successfully added to cart!</span>
    </div>

    <div class="shop-container" style="padding: 20px 0; font-size: 14px; color: #666;">
        <a href="/Apparel4U/index.php" style="color: #666; text-decoration:none;">Home</a>
        <span style="margin: 0 5px;">&gt;</span>
        <a href="category.php?audience=<?php echo $product->audience_type; ?>" style="color: #666; text-decoration:none;">
            <?php echo $product->audience_type; ?>
        </a>


        <span style="margin: 0 5px;">&gt;</span>
        <span style="color: #333; font-weight: bold;"><?php echo $product->name; ?></span>
    </div>

    <div class="shop-container product-card-container">
        <div class="product-detail-wrapper">

            <div class="gallery-section">
                <div class="main-image-box">
                    <img src="<?php echo $images[0]; ?>" alt="Main" id="mainImg" onerror="this.src=''">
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

                    <?php if ($current_user_id): ?>
                        <button class="wishlist-btn <?php echo $active_class; ?>"
                            style="position:relative; top:0; right:0; background:#f9f9f9;"
                            onclick="toggleWishlist(event, '<?php echo $product->product_id; ?>', this, '../cart/wishlist-handler.php')">
                            <i class="<?php echo $icon_class; ?> fa-heart" style="color: <?php echo $icon_color; ?>;"></i>
                        </button>

                    <?php else: ?>
                        <button class="wishlist-btn"
                            style="position:relative; top:0; right:0; background:#f9f9f9;"
                            onclick="window.location.href='../../page/security/login.php'">
                            <i class="fa-regular fa-heart" style="color: #ccc;"></i>
                        </button>
                    <?php endif; ?>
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

                <form action="../cart/cart-action.php" method="POST" id="addToCartForm">
                    <input type="hidden" name="is_buy_now" id="is_buy_now" value="0">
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
                                        <?php if ($current_user_id): ?>
                                            <input type="radio" name="color" value="<?php echo $c->color_name; ?>">
                                        <?php else: ?>
                                            <input type="radio" name="color" onclick="window.location.href='../../page/security/login.php'">
                                        <?php endif; ?>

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
                                        <?php if ($current_user_id): ?>
                                            <input type="radio" name="size" value="<?php echo $size; ?>">
                                        <?php else: ?>
                                            <input type="radio" name="size" onclick="window.location.href='../../page/security/login.php'">
                                        <?php endif; ?>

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
                                <?php if ($current_user_id): ?>
                                    <button type="button" class="qty-btn qty-minus" onclick="updateDetailQty(-1)">-</button>
                                    <input type="text" name="quantity" value="1" id="qtyInput" readonly data-max="99">
                                    <button type="button" class="qty-btn qty-plus" onclick="updateDetailQty(1)">+</button>

                                <?php else: ?>
                                    <button type="button" class="qty-btn qty-minus" onclick="window.location.href='../../page/security/login.php'">-</button>
                                    <input type="text" name="quantity" value="1" id="qtyInput" readonly>
                                    <button type="button" class="qty-btn qty-plus" onclick="window.location.href='../../page/security/login.php'">+</button>
                                <?php endif; ?>
                            </div>
                            <span id="stockDisplay" style="font-size: 12px; color: #888; font-weight: 500;"></span>
                        </div>
                    </div>

                    <div class="pd-option-row">
                        <span class="option-label">Voucher</span>
                        <div style="flex: 1;">
                            <div class="voucher-input-group" style="display:flex; border:1px solid #ddd; border-radius:4px; overflow:hidden; max-width: 300px;">
                                <input type="text" id="voucher-display" placeholder="Select a voucher" readonly
                                    style="border:none; padding:8px 10px; flex:1; outline:none;">
                                <input type="hidden" name="voucher_id" id="input-voucher-id">

                                <?php if ($current_user_id): ?>
                                    <button type="button" onclick="openProductVoucherModal()"
                                        style="border:none; background:#eee; padding:0 15px; cursor:pointer; font-weight:600; color:#333;">
                                        Select
                                    </button>
                                <?php else: ?>
                                    <button type="button" onclick="window.location.href='../../page/security/login.php'"
                                        style="border:none; background:#eee; padding:0 15px; cursor:pointer; font-weight:600; color:#333;">
                                        Select
                                    </button>
                                <?php endif; ?>

                            </div>
                            <div id="voucher-msg" style="font-size:12px; margin-top:5px; color:#28a745; display:none;"></div>
                        </div>
                    </div>

                    <div id="prod-voucher-modal" class="modal-overlay" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:9999; align-items:center; justify-content:center;">
                        <div class="modal-content" style="background:#fff; width:90%; max-width:400px; border-radius:8px; overflow:hidden;">
                            <div class="modal-header" style="padding:15px; border-bottom:1px solid #eee; display:flex; justify-content:space-between; align-items:center;">
                                <h4 style="margin:0;">Select Voucher</h4>
                                <span onclick="closeProductVoucherModal()" style="cursor:pointer; font-size:20px;">&times;</span>
                            </div>
                            <div class="modal-body" style="padding:15px; max-height:400px; overflow-y:auto;">
                                <div id="voucher-list-container"></div>
                            </div>
                        </div>
                    </div>

                    <div class="pd-actions">
                        <?php if ($current_user_id): ?>
                            <button type="button" class="btn-cart" onclick="validateAndAdd('add')">
                                <i class="fa-solid fa-cart-plus"></i> Add To Cart
                            </button>

                            <button type="button" class="btn-buy" onclick="validateAndAdd('buy_now')">
                                Buy Now
                            </button>

                        <?php else: ?>
                            <div style="width: 100%; text-align: center;">
                                <p style="color: #666; margin-bottom: 10px; font-size: 14px;">
                                    Please login to purchase this item.
                                </p>
                                <a href="../../page/security/login.php" class="btn-buy"
                                    style="display: block; text-decoration: none; line-height: 40px; background-color: #999; border-color: #999;">
                                    Login to Buy
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </form>

            </div>
        </div>
    </div>
</div>

<script>
    // 1. Pass PHP Data to JS
    const stockData = <?php echo json_encode($stock_data ?: []); ?>;
    const statusData = <?php echo json_encode($status_data ?: []); ?>;
    const dbUsedIds = <?php echo json_encode($used_voucher_ids ?: []); ?>;
    const dbAvailableVouchers = <?php echo json_encode($available_vouchers ?: []); ?>;
    const productPrice = <?php echo (float)$product->price; ?>;

    const modal = document.getElementById('prod-voucher-modal');

    // --- Voucher Modal Functions ---
    function openProductVoucherModal() {
        renderProductVouchers();
        modal.style.display = 'flex';
    }

    function closeProductVoucherModal() {
        modal.style.display = 'none';
    }

    function renderProductVouchers() {
        const list = document.getElementById('voucher-list-container');
        list.innerHTML = '';

        // Calculate current subtotal based on Quantity selected
        const qty = parseInt(document.getElementById('qtyInput').value) || 1;
        const subtotal = productPrice * qty;

        if (dbAvailableVouchers.length > 0) {
            dbAvailableVouchers.forEach(v => {
                const isUsed = dbUsedIds.includes(v.id);
                const minSpend = parseFloat(v.min_spend) || 0;
                const notEligible = subtotal < minSpend;

                let btnText = "Apply";
                let btnState = "";
                let opacity = "1";
                let bg = "#5e3f44";

                if (isUsed) {
                    btnText = "Redeemed";
                    btnState = "disabled";
                    opacity = "0.5";
                } else if (notEligible) {
                    btnText = `Min RM${minSpend}`;
                    btnState = "disabled";
                    opacity = "0.5";
                }

                const div = document.createElement('div');
                div.style.cssText = "border:1px dashed #5e3f44; border-radius:6px; padding:12px; margin-bottom:10px; background:#fff; display:flex; justify-content:space-between; align-items:center;";

                div.innerHTML = `
                    <div>
                        <strong style="color:#333; font-size:14px;">${v.label}</strong><br>
                        <small style="color:#777;">Min Spend: RM ${minSpend.toFixed(2)}</small>
                    </div>
                    <button type="button" 
                        style="background:${bg}; color:#fff; border:none; padding:5px 12px; border-radius:4px; font-size:12px; cursor:pointer; opacity:${opacity}"
                        onclick="applyProductVoucher('${v.id}', '${v.label}')" 
                        ${btnState}>
                        ${btnText}
                    </button>
                `;
                list.appendChild(div);
            });
        } else {
            list.innerHTML = '<p style="text-align:center; color:#999;">No vouchers available.</p>';
        }
    }

    // Apply Voucher (Updates Hidden Input)
    function applyProductVoucher(id, label) {
        document.getElementById('voucher-display').value = label;
        document.getElementById('input-voucher-id').value = id;

        const msg = document.getElementById('voucher-msg');
        msg.style.display = 'block';
        msg.innerText = "Voucher applied! Discount calculated at checkout.";

        closeProductVoucherModal();
    }

    // Close modal if clicked outside
    window.onclick = function(event) {
        if (event.target == modal) {
            closeProductVoucherModal();
        }
    }

    function submitBuyNow() {
        document.getElementById('is_buy_now').value = "1";

        document.getElementById('addToCartForm').submit();
    }

    window.onload = function() {
        const urlParams = new URLSearchParams(window.location.search);

        if (urlParams.get('success') === '1') {
            alert("Item successfully added to cart!");

            const cleanUrl = window.location.protocol + "//" + window.location.host + window.location.pathname + "?id=" + urlParams.get('id');
            window.history.replaceState({}, '', cleanUrl);
        }
    };

    function validateAndAdd(actionType) {
        const colorInput = document.querySelector('input[name="color"]:checked');
        const sizeInput = document.querySelector('input[name="size"]:checked');

        if (!colorInput || !sizeInput) {
            alert("Please select both Color and Size.");
            return;
        }

        const key = colorInput.value + '_' + sizeInput.value;

        if (!statusData.hasOwnProperty(key)) {
            alert("Sorry, this combination is unavailable.");
            return;
        }

        const status = statusData[key];
        if (status !== 'Active') {
            alert("Sorry, this product is currently Inactive and cannot be purchased.");
            return;
        }

        const qty = stockData[key];
        if (qty <= 0) {
            alert("Sorry, this item is Out of Stock.");
            return;
        }

        const form = document.getElementById('addToCartForm');

        if (actionType === 'buy_now') {
            document.getElementById('is_buy_now').value = "1";
        } else {
            document.getElementById('is_buy_now').value = "0";
        }

        form.submit();
    }

    const radioButtons = document.querySelectorAll('input[name="color"], input[name="size"]');
    radioButtons.forEach(btn => {
        btn.addEventListener('change', function() {
            const c = document.querySelector('input[name="color"]:checked');
            const s = document.querySelector('input[name="size"]:checked');
            const display = document.getElementById('stockDisplay');

            if (c && s && display) {
                const key = c.value + '_' + s.value;
                const v = stockData[key];
                if (v) {
                    if (v.status !== 'Active') display.innerText = "Unavailable";
                    else if (v.qty <= 0) display.innerText = "Out of Stock";
                    else display.innerText = "Stock: " + v.qty;
                } else {
                    display.innerText = "";
                }
            }
        });
    });
</script>

<?php include '../../layout/_foot.php'; ?>