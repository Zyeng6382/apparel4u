<?php
include '../../_base.php';

// 1. DETERMINE CHECKED ITEMS
$selected_keys_arr = [];
$first_load = !isset($_GET['selected']);
if (!$first_load) {
    $selected_keys_arr = explode(',', $_GET['selected']);
}

// 2. HANDLE UPDATES
if (isset($_GET['mode'])) {
    $mode = $_GET['mode'];
    if (isset($_GET['update_id']) && ($mode == 'plus' || $mode == 'minus' || $mode == 'delete')) {
        $key = $_GET['update_id'];
        if (isset($_SESSION['cart'][$key])) {
            if ($mode == 'plus') $_SESSION['cart'][$key]['qty']++;
            elseif ($mode == 'minus') {
                $_SESSION['cart'][$key]['qty']--;
                if ($_SESSION['cart'][$key]['qty'] <= 0) unset($_SESSION['cart'][$key]);
            } elseif ($mode == 'delete') unset($_SESSION['cart'][$key]);
        }
    }
    // Variant Update
    if ($mode == 'update_variant' && isset($_GET['key'])) {
        $old_key = $_GET['key'];
        $new_color = $_GET['new_color'];
        $new_size = $_GET['new_size'];
        if (isset($_SESSION['cart'][$old_key])) {
            $item = $_SESSION['cart'][$old_key];
            $prod_id = $item['product_id'];
            $new_key = $prod_id . '_' . $new_color . '_' . $new_size;
            unset($_SESSION['cart'][$old_key]);

            if (in_array($old_key, $selected_keys_arr)) {
                $key_index = array_search($old_key, $selected_keys_arr);
                unset($selected_keys_arr[$key_index]);
                $selected_keys_arr[] = $new_key;
            }

            if (isset($_SESSION['cart'][$new_key])) {
                $_SESSION['cart'][$new_key]['qty'] += $item['qty'];
            } else {
                $item['color'] = $new_color;
                $item['size']  = $new_size;
                $_SESSION['cart'][$new_key] = $item;
            }
        }
    }

    $redirect_url = "cart.php?selected=" . implode(',', $selected_keys_arr);
    if (isset($_GET['sort'])) $redirect_url .= "&sort=" . $_GET['sort'] . "&dir=" . $_GET['dir'];
    header("Location: " . $redirect_url);
    exit();
}

// 3. GET ITEMS
$cart_items = isset($_SESSION['cart']) ? $_SESSION['cart'] : [];

// 4. SORTING
$sort_col = isset($_GET['sort']) ? $_GET['sort'] : '';
$sort_dir = isset($_GET['dir']) ? $_GET['dir'] : '';
if ($sort_col && !empty($cart_items)) {
    uasort($cart_items, function ($a, $b) use ($sort_col, $sort_dir) {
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
        if ($valA == $valB) return 0;
        return ($sort_dir == 'asc') ? ($valA < $valB ? -1 : 1) : ($valA > $valB ? -1 : 1);
    });
}

function is_active_sort($col, $dir)
{
    global $sort_col, $sort_dir;
    return ($sort_col == $col && $sort_dir == $dir) ? 'active' : '';
}

$_title = 'Shopping Cart | Apparel4U';
include '../../layout/shop_header.php';
?>

<div class="shop-wrapper" style="background-color: #f5f5f5; min-height: 80vh; padding-bottom: 50px;">
    <div class="shop-container" style="padding-top: 30px;">
        <div style="margin-bottom: 20px;">
            <a href="javascript:history.back()" class="back-btn"><i class="fa-solid fa-arrow-left"></i> Back to Previous</a>
        </div>
        <h2 style="margin-bottom: 20px; font-size: 24px; font-family: 'Playfair Display', serif;">Shopping Cart</h2>

        <form action="checkout.php" method="POST" id="cartForm">
            <div class="cart-layout">
                <div class="cart-items-section">
                    <div class="cart-header-row">
                        <div class="col-product" style="display:flex; align-items:center; gap:10px;">
                            <input type="checkbox" id="selectAll" checked onchange="toggleSelectAll(this)">
                            <span>Product</span>
                        </div>
                        <div class="col-price header-sortable">Unit Price <div class="sort-controls"><a href="javascript:void(0)" onclick="sortCart('price', 'asc')" class="sort-btn <?php echo is_active_sort('price', 'asc'); ?>"><i class="fa-solid fa-caret-up"></i></a><a href="javascript:void(0)" onclick="sortCart('price', 'desc')" class="sort-btn <?php echo is_active_sort('price', 'desc'); ?>"><i class="fa-solid fa-caret-down"></i></a></div>
                        </div>
                        <div class="col-qty header-sortable">Quantity <div class="sort-controls"><a href="javascript:void(0)" onclick="sortCart('qty', 'asc')" class="sort-btn <?php echo is_active_sort('qty', 'asc'); ?>"><i class="fa-solid fa-caret-up"></i></a><a href="javascript:void(0)" onclick="sortCart('qty', 'desc')" class="sort-btn <?php echo is_active_sort('qty', 'desc'); ?>"><i class="fa-solid fa-caret-down"></i></a></div>
                        </div>
                        <div class="col-total header-sortable">Total Price <div class="sort-controls"><a href="javascript:void(0)" onclick="sortCart('total', 'asc')" class="sort-btn <?php echo is_active_sort('total', 'asc'); ?>"><i class="fa-solid fa-caret-up"></i></a><a href="javascript:void(0)" onclick="sortCart('total', 'desc')" class="sort-btn <?php echo is_active_sort('total', 'desc'); ?>"><i class="fa-solid fa-caret-down"></i></a></div>
                        </div>
                        <div class="col-action">Actions</div>
                    </div>

                    <?php if (!empty($cart_items)): ?>
                        <?php foreach ($cart_items as $key => $row):
                            $subtotal = $row['price'] * $row['qty'];
                            $is_checked = ($first_load || in_array($key, $selected_keys_arr)) ? 'checked' : '';

                            // --- FETCH OPTIONS (PDO) ---
                            $pid = $row['product_id'];

                            $stmt = $_db->prepare("SELECT DISTINCT c.color_name FROM product_variant pv JOIN product_color c ON pv.color_id = c.color_id WHERE pv.product_id = ?");
                            $stmt->execute([$pid]);
                            $db_colors = $stmt->fetchAll(PDO::FETCH_COLUMN);

                            $stmt = $_db->prepare("SELECT DISTINCT size FROM product_variant WHERE product_id = ?");
                            $stmt->execute([$pid]);
                            $db_sizes = $stmt->fetchAll(PDO::FETCH_COLUMN);

                            $size_order = ['XXS', 'XS', 'S', 'M', 'L', 'XL', 'XXL'];
                            usort($db_sizes, function ($a, $b) use ($size_order) {
                                $pos_a = array_search($a, $size_order);
                                $pos_b = array_search($b, $size_order);
                                return ($pos_a === false ? 99 : $pos_a) - ($pos_b === false ? 99 : $pos_b);
                            });
                        ?>
                            <div class="cart-item-row">
                                <div class="col-product product-flex">
                                    <input type="checkbox" name="selected_keys[]" value="<?php echo $key; ?>"
                                        class="item-select item-checkbox"
                                        data-price="<?php echo (float)$subtotal; ?>"
                                        <?php echo $is_checked; ?>
                                        onchange="updateTotal()">

                                    <img src="<?php echo $row['image']; ?>" alt="img" class="cart-thumb">

                                    <div class="cart-details">
                                        <a href="product_detail.php?id=<?php echo $row['product_id']; ?>" class="cart-name"><?php echo $row['name']; ?></a>
                                        <div class="variant-edit-group">
                                            <select class="var-select" onchange="updateVariant('<?php echo $key; ?>', this.value, '<?php echo $row['size']; ?>')">
                                                <?php foreach ($db_colors as $c): ?>
                                                    <option value="<?php echo $c; ?>" <?php if ($row['color'] == $c) echo 'selected'; ?>><?php echo $c; ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <select class="var-select" onchange="updateVariant('<?php echo $key; ?>', '<?php echo $row['color']; ?>', this.value)">
                                                <?php foreach ($db_sizes as $s): ?>
                                                    <option value="<?php echo $s; ?>" <?php if ($row['size'] == $s) echo 'selected'; ?>><?php echo $s; ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-price">RM <?php echo number_format($row['price'], 2); ?></div>
                                <div class="col-qty">
                                    <div class="qty-wrapper-sm">
                                        <button type="button" class="qty-btn-sm" onclick="changeQty('<?php echo $key; ?>', 'minus', <?php echo $row['qty']; ?>)">-</button> <input type="text" value="<?php echo $row['qty']; ?>" readonly>
                                        <button type="button" class="qty-btn-sm" onclick="changeQty('<?php echo $key; ?>', 'plus', <?php echo $row['qty']; ?>)">+</button>
                                    </div>
                                </div>
                                <div class="col-total" style="color: #5e3f44; font-weight: bold;">RM <?php echo number_format($subtotal, 2); ?></div>
                                <div class="col-action">
                                    <a href="javascript:void(0)" onclick="deleteItem('<?php echo $key; ?>')" class="delete-link"><i class="fa-solid fa-trash"></i></a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-cart-box">
                            <i class="fa-solid fa-cart-shopping" style="font-size: 40px; color: #ddd; margin-bottom: 15px;"></i>
                            <p>Your cart is empty</p>
                            <a href="dashboard.php" class="btn-buy" style="display:inline-block; margin-top:10px;">Go Shopping</a>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if (!empty($cart_items)): ?>
                    <div class="cart-summary-section">
                        <div class="summary-box sticky-summary">
                            <h3>Order Summary</h3>
                            <div class="summary-row"><span>Subtotal</span><span id="display-subtotal">RM 0.00</span></div>
                            <div class="summary-row"><span>Shipping</span><span id="display-shipping">RM 0.00</span></div>
                            <div class="summary-row" id="discount-row" style="display:none; color: #28a745;"><span>Discount</span><span id="display-discount">- RM 0.00</span></div>
                            <div class="voucher-section">
                                <input type="text" id="voucher-code" placeholder="Enter Voucher Code" class="voucher-input">
                                <button type="button" id="apply-btn" class="voucher-btn">Apply</button>
                            </div>
                            <hr style="border: 0; border-top: 1px dashed #ddd; margin: 15px 0;">
                            <div class="summary-total"><span>Total</span><span id="display-total" style="color: #5e3f44; font-size: 20px;">RM 0.00</span></div>
                            <input type="hidden" name="discount_amount" id="input-discount" value="0">
                            <button type="submit" id="checkout-btn" class="btn-buy" style="width:100%; margin-top:20px;">Check Out</button>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>
<script src="../../js/shop.js?v=13"></script>
<?php include '../../layout/_foot.php'; ?>