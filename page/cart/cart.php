<?php
require '../../_base.php';

auth('Customer');

//Membership Level
try {
    $stmt = $_db->prepare("SELECT membership_lvl FROM customer WHERE customer_id = ?");
    $stmt->execute([$_user['id']]);
    $user_data = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user_data && !empty($user_data['membership_lvl'])) {
        $currentLevel = trim($user_data['membership_lvl']);
    }
} catch (Exception $e) {
}

//Voucher
$used_voucher_ids = [];
try {
    $stmt = $_db->prepare("SELECT voucher_id FROM customer_voucher WHERE customer_id = ? AND is_use = 1");
    $stmt->execute([$_user['id']]);

    $used_voucher_ids = $stmt->fetchAll(PDO::FETCH_COLUMN);
} catch (Exception $e) {
}

$available_vouchers = [];
try {
    $stmt = $_db->prepare("SELECT * FROM voucher WHERE required_lvl = ?");
    $stmt->execute([$currentLevel]);
    $db_vouchers = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($db_vouchers as $v) {
        $jsType = 'fixed';
        if ($v['voucher_type'] === 'Percentage-Off') $jsType = 'percent';

        $displayLabel = '';
        if ($jsType === 'fixed') {
            $displayLabel = 'RM ' . number_format($v['discount_value'], 2) . ' OFF';
        } else {
            $displayLabel = ($v['discount_value'] * 100) . '% Discount';
        }

        // Structure for JavaScript
        $available_vouchers[] = [
            'id'        => $v['voucher_id'],
            'code'      => 'VOUCHER-' . $v['voucher_id'],
            'type'      => $jsType,
            'value'     => (float)$v['discount_value'],
            'min_spend' => (float)$v['minimum_spend'],
            'label'     => $displayLabel
        ];
    }
} catch (Exception $e) {
}

//Handle Update
$selected_keys_arr = [];
$first_load = !isset($_GET['selected']);
if (!$first_load) {
    $selected_keys_arr = explode(',', $_GET['selected']);
}

if (isset($_GET['mode'])) {
    $mode = $_GET['mode'];

    // A. Quantity / Delete
    if (isset($_GET['update_id']) && ($mode == 'plus' || $mode == 'minus' || $mode == 'delete')) {
        $key = urldecode($_GET['update_id']);

        if (isset($_SESSION['cart'][$key])) {
            if ($mode == 'plus') {
                $_SESSION['cart'][$key]['qty']++;
            } elseif ($mode == 'minus') {
                $_SESSION['cart'][$key]['qty']--;
                if ($_SESSION['cart'][$key]['qty'] <= 0) unset($_SESSION['cart'][$key]);
            } elseif ($mode == 'delete') {
                unset($_SESSION['cart'][$key]);
            }
        }
    }

    // B. Variant Update
    if ($mode == 'update_variant' && isset($_GET['key'])) {
        $old_key   = urldecode($_GET['key']);
        $new_color = urldecode($_GET['new_color']);
        $new_size  = urldecode($_GET['new_size']);

        if (isset($_SESSION['cart'][$old_key])) {
            $item = $_SESSION['cart'][$old_key];
            $prod_id = $item['product_id'];

            $new_key = $prod_id . '_' . $new_color . '_' . $new_size;

            unset($_SESSION['cart'][$old_key]);

            if (isset($_SESSION['cart'][$new_key])) {
                $_SESSION['cart'][$new_key]['qty'] += $item['qty'];
            } else {
                $item['color'] = $new_color;
                $item['size']  = $new_size;
                $_SESSION['cart'][$new_key] = $item;
            }
        }
    }

    // Maintain sorting parameters after update
    $redirect_url = "cart.php";
    $params = [];
    if (!empty($selected_keys_arr)) $params[] = "selected=" . implode(',', $selected_keys_arr);
    if (isset($_GET['sort'])) $params[] = "sort=" . $_GET['sort'];
    if (isset($_GET['dir']))  $params[] = "dir=" . $_GET['dir'];

    if (!empty($params)) $redirect_url .= "?" . implode('&', $params);

    redirect($redirect_url);
    exit();
}

// --- Session Cart Data ---
$cart_items = isset($_SESSION['cart']) ? $_SESSION['cart'] : [];
$available_list = [];
$oos_list = [];

foreach ($cart_items as $key => $item) {
    $pid   = $item['product_id'];
    $color = $item['color'];
    $size  = $item['size'];

    // 1. Get Variant Data
    $stmt = $_db->prepare("SELECT product_status, product_qty
                           FROM product_variant
                           WHERE product_id = ?
                           AND color_id = (SELECT color_id FROM product_color WHERE color_name = ? LIMIT 1)
                           AND size = ?
                           LIMIT 1");

    $stmt->execute([$pid, $color, $size]);
    $db_info = $stmt->fetch(PDO::FETCH_ASSOC);

    // 2. Set Status 
    $item['product_status'] = $db_info['product_status'] ?? 'Inactive';
    $item['real_stock']     = (int)($db_info['product_qty'] ?? 0);

    // 3. Categorize Item
    if ($item['product_status'] === 'Active' && $item['real_stock'] > 0) {
        // Stock Check
        if ($item['qty'] > $item['real_stock']) {
            $item['qty'] = $item['real_stock'];
            $_SESSION['cart'][$key]['qty'] = $item['real_stock'];
        }
        $available_list[$key] = $item;
    } else {
        // If inactive or OOS
        if ($item['product_status'] !== 'Active') {
            $item['real_stock'] = 0;
        }
        $oos_list[$key] = $item;
    }
}

$final_cart_display = $available_list + $oos_list;

// Sorting Logic
$sort_col = isset($_GET['sort']) ? $_GET['sort'] : '';
$sort_dir = isset($_GET['dir']) ? $_GET['dir'] : '';

if ($sort_col && !empty($available_list)) {
    uasort($available_list, function ($a, $b) use ($sort_col, $sort_dir) {
        if ($sort_col == 'total') {
            $valA = $a['price'] * $a['qty'];
            $valB = $b['price'] * $b['qty'];
        } elseif ($sort_col == 'qty') {
            $valA = $a['qty'];
            $valB = $b['qty'];
        } else {
            $valA = $a['price'];
            $valB = $b['price'];
        }

        if ($valA == $valB) {
            return 0;
        }

        if ($sort_dir == 'asc') {
            return ($valA < $valB) ? -1 : 1;
        } else {
            return ($valA > $valB) ? -1 : 1;
        }
    });
}

$final_cart_display = $available_list + $oos_list;

function is_active_sort($col, $dir)
{
    global $sort_col, $sort_dir;
    return ($sort_col == $col && $sort_dir == $dir) ? 'active' : '';
}

$_title = 'Shopping Cart';
include '../../layout/_head.php';
include '../../layout/_shop-header.php';
?>

<div class="shop-wrapper" style="background-color: #f5f5f5; min-height: 80vh; padding-bottom: 50px;">
    <div class="shop-container" style="padding-top: 30px;">
        <div style="margin-bottom: 20px;">
            <a href="javascript:history.back()" class="back-btn"><i class="fa-solid fa-arrow-left"></i> Back to Previous</a>
        </div>

        <h2 style="margin-bottom: 20px; font-size: 24px; font-family: 'Playfair Display', serif;">Shopping Cart</h2>

        <?php if ($sort_col): ?>
            <div style="margin-bottom: 10px;">
                <a href="cart.php" style="color: red; font-size: 0.9rem;">
                    <i class="fa-solid fa-times"></i> Clear Sorting
                </a>
            </div>
        <?php endif; ?>

        <form action="checkout.php" method="POST" id="cartForm">
            <div class="cart-layout">
                <div class="cart-items-section">
                    <div class="cart-header-row">
                        <div class="col-product" style="display:flex; align-items:center; gap:10px;">
                            <input type="checkbox" id="selectAll" checked onchange="toggleSelectAll(this); updateCheckoutButtonState();">
                            <span>Product</span>
                        </div>

                        <div class="col-price header-sortable">
                            Unit Price
                            <div class="sort-controls">
                                <a href="javascript:void(0)" onclick="sortCart('price', 'asc')" class="sort-btn <?php echo is_active_sort('price', 'asc'); ?>">
                                    <i class="fa-solid fa-caret-up"></i>
                                </a>
                                <a href="javascript:void(0)" onclick="sortCart('price', 'desc')" class="sort-btn <?php echo is_active_sort('price', 'desc'); ?>">
                                    <i class="fa-solid fa-caret-down"></i>
                                </a>
                            </div>
                        </div>

                        <div class="col-qty header-sortable">
                            Quantity
                            <div class="sort-controls">
                                <a href="javascript:void(0)" onclick="sortCart('qty', 'asc')" class="sort-btn <?php echo is_active_sort('qty', 'asc'); ?>">
                                    <i class="fa-solid fa-caret-up"></i>
                                </a>
                                <a href="javascript:void(0)" onclick="sortCart('qty', 'desc')" class="sort-btn <?php echo is_active_sort('qty', 'desc'); ?>">
                                    <i class="fa-solid fa-caret-down"></i>
                                </a>
                            </div>
                        </div>

                        <div class="col-total header-sortable">
                            Total Price
                            <div class="sort-controls">
                                <a href="cart.php?sort=total&dir=asc" class="sort-btn <?php echo is_active_sort('total', 'asc'); ?>"><i class="fa-solid fa-caret-up"></i></a>
                                <a href="cart.php?sort=total&dir=desc" class="sort-btn <?php echo is_active_sort('total', 'desc'); ?>"><i class="fa-solid fa-caret-down"></i></a>
                            </div>
                        </div>
                        <div class="col-action">Actions</div>
                    </div>

                    <?php if (!empty($final_cart_display)): ?>
                        <?php foreach ($final_cart_display as $key => $row):
                            $subtotal = $row['price'] * $row['qty'];
                            $is_oos = ($row['real_stock'] <= 0);
                            $is_checked = (!$is_oos && ($first_load || in_array($key, $selected_keys_arr))) ? 'checked' : '';

                            // --- Update Variants ---
                            $pid = $row['product_id'];

                            $safe_dom_id = md5($key);

                            $color_sql = "SELECT DISTINCT pc.color_name FROM product_variant pv
                                          JOIN product_color pc ON pv.color_id = pc.color_id
                                          WHERE pv.product_id = ? ORDER BY pc.color_name ASC";
                            $stmt = $_db->prepare($color_sql);
                            $stmt->execute([$pid]);
                            $db_colors = $stmt->fetchAll(PDO::FETCH_ASSOC);

                            $size_sql = "SELECT DISTINCT size FROM product_variant 
                                         WHERE product_id = ? 
                                         ORDER BY FIELD(size, 'XXS', 'XS', 'S', 'M', 'L', 'XL', 'XXL')";
                            $stmt = $_db->prepare($size_sql);
                            $stmt->execute([$pid]);
                            $db_sizes = $stmt->fetchAll(PDO::FETCH_ASSOC);
                        ?>
                            <div class="cart-item-row" style="<?php echo $is_oos ? 'opacity: 0.6; background: #fafafa;' : ''; ?>">
                                <div class="col-product product-flex">
                                    <input type="checkbox" name="selected_keys[]" value="<?php echo $key; ?>"
                                        class="item-select item-checkbox cart-item-checkbox"
                                        onchange="updateTotal(); updateCheckoutButtonState();"
                                        data-price="<?php echo (float)$subtotal; ?>"
                                        <?php echo $is_checked; ?>
                                        <?php echo $is_oos ? 'disabled' : ''; ?>
                                        onchange="updateTotal()">

                                    <img src="<?php echo $row['image']; ?>" alt="img" class="cart-thumb" style="<?php echo $is_oos ? 'filter:grayscale(100%);' : ''; ?>">

                                    <div class="cart-details">
                                        <a href="../products/product-detail.php?id=<?php echo $row['product_id']; ?>" class="cart-name">
                                            <?php echo $row['name']; ?>
                                        </a>

                                        <div class="variant-edit-group">
                                            <select class="var-select"
                                                id="color-<?php echo $safe_dom_id; ?>"
                                                onchange="updateCartVariant('<?php echo $key; ?>', '<?php echo $safe_dom_id; ?>')">
                                                <?php foreach ($db_colors as $c): ?>
                                                    <option value="<?php echo $c['color_name']; ?>" <?php if ($row['color'] == $c['color_name']) echo 'selected'; ?>>
                                                        <?php echo $c['color_name']; ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>

                                            <select class="var-select"
                                                id="size-<?php echo $safe_dom_id; ?>"
                                                onchange="updateCartVariant('<?php echo $key; ?>', '<?php echo $safe_dom_id; ?>')">
                                                <?php foreach ($db_sizes as $s): ?>
                                                    <option value="<?php echo $s['size']; ?>" <?php if ($row['size'] == $s['size']) echo 'selected'; ?>>
                                                        <?php echo $s['size']; ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>

                                        <?php if ($row['product_status'] !== 'Active'): ?>
                                            <div style="color: #dc3545; font-weight: bold; font-size: 12px; margin-top: 5px;">
                                                VARIANT UNAVAILABLE
                                            </div>
                                        <?php elseif ($is_oos): ?>
                                            <div style="color: #dc3545; font-weight: bold; font-size: 12px; margin-top: 5px;">
                                                OUT OF STOCK
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <div class="col-price">RM <?php echo number_format($row['price'], 2); ?></div>
                                <div class="col-qty">
                                    <?php if ($is_oos): ?>
                                        <span style="color:#999;">0</span>
                                    <?php else: ?>
                                        <div class="qty-wrapper-sm">
                                            <button type="button" class="qty-btn-sm" onclick="changeQty('<?php echo $key; ?>', 'minus', <?php echo $row['qty']; ?>)">-</button>
                                            <input type="text" value="<?php echo $row['qty']; ?>" readonly class="qty-input"> <button type="button" class="qty-btn-sm" onclick="changeQty('<?php echo $key; ?>', 'plus', <?php echo $row['qty']; ?>)">+</button>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="col-total" style="color: #5e3f44; font-weight: bold;">RM <?php echo number_format($subtotal, 2); ?></div>
                                <div class="col-action">
                                    <a href="javascript:void(0)" onclick="deleteItem('<?php echo $key; ?>')" class="delete-link"><i class="fa-solid fa-trash"></i></a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-cart-box">
                            <p>Your cart is empty</p>
                            <a href="/Apparel4U/index.php" class="btn-buy" style="display:inline-block; margin-top:10px;">Go Shopping</a>
                        </div>
                    <?php endif; ?>
                </div>

                <?php
                $subtotal = 0;
                foreach ($cart_items as $item) {
                    $subtotal += $item['price'] * $item['qty'];
                }

                $shipping = 10.00;
                $grand_total = $subtotal + $shipping;
                ?>

                <?php if (!empty($final_cart_display)): ?>
                    <div class="cart-summary-section">
                        <div class="summary-box sticky-summary">
                            <input type="hidden" id="server-subtotal" value="<?php echo $subtotal; ?>">
                            <input type="hidden" id="server-shipping" value="<?php echo $shipping; ?>">

                            <h3>Order Summary</h3>

                            <div class="summary-row">
                                <span>Subtotal</span>
                                <span id="display-subtotal">RM <?php echo number_format(round($subtotal, 2), 2); ?></span>
                            </div>

                            <div class="summary-row">
                                <span>Shipping</span>
                                <span id="display-shipping">RM <?php echo number_format($shipping, 2); ?></span>
                            </div>

                            <div class="summary-row" id="discount-row" style="display:none; color: #28a745;">
                                <span>Discount <small id="voucher-label" style="color:#999"></small></span>
                                <span id="display-discount">- RM 0.00</span>
                            </div>

                            <div class="summary-total">
                                <span>Total</span>
                                <span id="display-total" style="color: #5e3f44; font-size: 20px;">
                                    RM <?php echo number_format(round($grand_total, 2), 2); ?>
                                </span>
                            </div>

                            <input type="hidden" name="discount_amount" id="input-discount" value="0">
                            <input type="hidden" name="voucher_code" id="input-voucher-code" value="">

                            <div id="system-user-data" data-level="<?php echo htmlspecialchars($currentLevel); ?>"></div>

                            <div class="voucher-section-container">
                                <div class="voucher-header">
                                    <span style="color: #5e3f44; font-weight: 600;">Voucher Code</span>
                                    <span class="badge-level"><?php echo $currentLevel; ?> Member</span>
                                </div>

                                <div class="voucher-input-group">
                                    <input type="text" id="voucher-code" placeholder="Select a voucher" class="voucher-input" readonly>
                                    <button type="button" id="open-voucher-modal" class="voucher-btn">Select</button>
                                </div>

                                <div id="remove-voucher-link" style="display:none; text-align:right; margin-top:5px;">
                                    <small onclick="removeVoucher()" style="cursor:pointer; text-decoration:underline; color:#999;">Remove Voucher</small>
                                </div>
                            </div>

                            <div id="voucher-modal" class="modal-overlay">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h4>Available Vouchers</h4>
                                        <span class="close-modal">&times;</span>
                                    </div>
                                    <div class="modal-body">
                                        <div id="voucher-list-container"></div>
                                    </div>
                                </div>
                            </div>
                            <button type="submit" id="checkout-btn" class="btn-buy" style="width:100%; margin-top:20px;">Check Out</button>
                        </div>
                    <?php endif; ?>
                    </div>
            </div>
        </form>
    </div>
</div>

<script>
    const dbUsedIds = <?php echo json_encode($used_voucher_ids ?: []); ?>;
    const dbAvailableVouchers = <?php echo json_encode($available_vouchers ?: []); ?>;
    const currentUserLevel = "<?php echo $currentLevel; ?>";
    const sessionVoucherId = "<?php echo isset($_SESSION['checkout_voucher_code']) ? $_SESSION['checkout_voucher_code'] : ''; ?>";

    function updateCheckoutButtonState() {
        const checkoutBtn = document.getElementById('checkout-btn');
        const checkboxes = document.querySelectorAll('.cart-item-checkbox');

        if (!checkoutBtn) return;

        let currentSubtotal = 0.00;

        checkboxes.forEach(box => {
            if (box.checked && !box.disabled) {
                let price = parseFloat(box.getAttribute('data-price'));
                if (!isNaN(price)) {
                    currentSubtotal += price;
                }
            }
        });

        if (currentSubtotal > 0) {
            checkoutBtn.disabled = false;
            checkoutBtn.style.opacity = "1";
            checkoutBtn.style.cursor = "pointer";
            checkoutBtn.innerHTML = "Check Out";
        } else {
            checkoutBtn.disabled = true;
            checkoutBtn.style.opacity = "0.5";
            checkoutBtn.style.cursor = "not-allowed";
            checkoutBtn.innerHTML = "Check Out";
        }
        document.querySelector(`input[value="${key}"]`).setAttribute('data-price', new_row_total);
        updateCheckoutButtonState();
    }
</script>

<?php include '../../layout/_foot.php'; ?>