<?php
require '../../_base.php';
require 'functions.php';
$currentPage = 'products';
$_title = 'Add New Product';

$editData = null;
if (isset($_GET['id'])) {
    $target_id = $_GET['id'];
    $editData = get_product_details($target_id);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $data = [
        'product_id'   => $_POST['product_id'] ?? '',
        'name'         => $_POST['name'] ?? '',
        'product_code' => $_POST['code'] ?? '',
        'color'        => $_POST['color'] ?? '',
        'new_custom_color' => $_POST['new_custom_color'] ?? '',
        'new_custom_code'  => $_POST['new_custom_code'] ?? '',
        'quantity'     => $_POST['quantity'] ?? 0,
        'category'     => $_POST['category'] ?? '',
        'audience'     => $_POST['audience'] ?? '',
        'size'         => $_POST['size'] ?? '',
        'price'        => $_POST['price'] ?? 0,
        'status'       => $_POST['status'] ?? 'Active',
        'description'  => $_POST['description'] ?? '',
        'sku'          => $_POST['sku'] ?? ''
    ];

    // --- LOGIC SWITCH ---
    if (!empty($data['product_id'])) {
        $result = update_product($data, $_FILES);
    } else {
        $result = add_new_product($data, $_FILES);
    }
    if ($result === true) {
        header("Location: products.php");
        exit;
    } else {
        echo "<script>alert('" . addslashes($result) . "');</script>";
    }
}

include '../../layout/_head.php';

$colors = get_all_colors();
$jsonColors = json_encode($colors);
?>

<script>
    window.dbColors = <?php echo $jsonColors; ?>;
    window.currentProduct = <?php echo $editData ? json_encode($editData) : 'null'; ?>;
</script>

<div class="main">
    <?php include '../../layout/_admin-header.php'; ?>

    <div id="contentArea">
        <h2 style="margin-bottom: 20px;">Add New Product</h2>
        <form method="POST" enctype="multipart/form-data">
            <div class="add-product-container">
                <div class="card left-card">
                    <label class="image-upload-box" id="imageBox">
                        <input type="file" id="productImageInput" name="image[]" accept="image/*" multiple>
                        <div class="upload-placeholder" id="uploadPlaceholder">
                            <span class="upload-icon">📷</span>
                            <span>Click to Upload Images (Max 4)</span>
                        </div>
                    </label>

                    <div class="form-group">
                        <label>Product Name</label>
                        <input type="text" id="newName" name="name" placeholder="Product Name">
                    </div>

                    <div class="form-group">
                        <label>Product Code</label>
                        <input type="text" id="newCode" name="code" placeholder="Product Code" required>
                    </div>

                    <div class="form-group">
                        <label>Product Color</label>

                        <select id="newColor" name="color" class="form-control" style="margin-bottom: 10px;">
                        </select>

                        <div id="customColorContainer" style="display: none; background: #f9f9f9; padding: 10px; border-radius: 4px; border: 1px solid #ddd;">
                            <label style="font-size: 12px; color: #666; font-weight: bold;">New Color Details:</label>

                            <div class="input-group" style="gap: 5px; margin-top: 5px;">
                                <input type="text"
                                    id="customColorName"
                                    name="new_custom_color"
                                    placeholder="Name (e.g. Beige)"
                                    style="flex: 2;">

                                <input type="text"
                                    id="customColorCode"
                                    name="new_custom_code"
                                    placeholder="Code (e.g. BEI)"
                                    style="flex: 1; text-transform: uppercase;"
                                    maxlength="4">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card right-card">
                    <div class="form-group">
                        <label>Category</label>
                        <select id="newCategory" name="category">
                            <option value="Upperwear">Upperwear</option>
                            <option value="Bottomwear">Bottomwear</option>
                            <option value="Dress">Dress</option>
                            <option value="Romper">Romper</option>
                            <option value="Hat">Hat</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Audience</label>
                        <select id="newAudience" name="audience">
                            <option value="Female">Female</option>
                            <option value="Male">Male</option>
                            <option value="Kids">Kids</option>
                            <option value="Baby">Baby</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Size</label>
                        <select id="newSize" name="size">
                            <option value="XXS">XXS</option>
                            <option value="XS">XS</option>
                            <option value="S">S</option>
                            <option value="M">M</option>
                            <option value="L">L</option>
                            <option value="XL">XL</option>
                            <option value="XXL">XXL</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Price</label>
                        <input type="number" id="newPrice" name="price" placeholder="0.00">
                    </div>

                    <div class="form-group">
                        <label>Quantity</label>
                        <input type="number" id="newQty" name="quantity" placeholder="0" min="0">
                    </div>

                    <div class="form-group">
                        <label>Product Status</label>
                        <select id="newStatus" name="status">
                            <option value="Active">Active</option>
                            <option value="Inactive">Inactive</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Description</label>
                        <textarea id="newDesc" name="description" placeholder="Enter product details..." rows="5" style="width: 100%; padding: 10px;"></textarea>
                    </div>

                    <div class="form-group">
                        <label>Final Variant SKU (Auto-generated)</label>
                        <input type="text" name="sku" id="finalSku" placeholder="TEE01-BLK-M" readonly style="background-color: #e9ecef; cursor: not-allowed;">
                    </div>

                    <div class="form-actions" style="margin-top: 40px;">
                        <button type="submit" class="btn-save">Save Product</button>
                        <a href="products.php" class="btn-cancel" style="text-decoration:none;">Cancel</a>
                    </div>
                </div>
            </div>
        </form>
    </div>
    <script src="/Apparel4U/js/product.js"></script>
    <?php include '../../layout/_foot.php'; ?>