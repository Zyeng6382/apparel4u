<?php
require '../../_base.php';

auth('Admin');

require 'functions.php';
$_title = 'Add New Product';

$editData = null;
if (isset($_GET['id'])) {
    $target_id = $_GET['id'];
    $editData = get_product_details($target_id);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $productData = [
        'name'        => $_POST['name'] ?? '',
        'code'        => $_POST['code'] ?? '',
        'category'    => $_POST['category'] ?? '',
        'audience'    => $_POST['audience'] ?? '',
        'price'       => $_POST['price'] ?? 0,
        'description' => $_POST['description'] ?? '',
        'product_id'  => $_POST['product_id'] ?? ''
    ];

    $variants = $_POST['variants'] ?? [];

    if (!empty($productData['product_id'])) {
        $result = update_product_multi($productData, $variants, $_FILES);
    } else {
        $result = add_new_product_multi($productData, $variants, $_FILES);
    }

    if ($result === true) {
        header("Location: products.php");
        exit;
    } else {
        echo "<script>alert('" . addslashes($result) . "');</script>";
    }
}

include '../../layout/_head.php';
include '../../layout/_shop-header.php';
$colors = get_all_colors();
?>

<script>
    window.dbColors = <?php echo json_encode($colors); ?>;
    window.currentProduct = <?php echo $editData ? json_encode($editData) : 'null'; ?>;
</script>

<div class="main">
    <div id="contentArea">
        <h2 style="margin-bottom: 20px;">Add New Product</h2>
        <form method="POST" enctype="multipart/form-data" id="productForm">

            <div class="card-section">
                <div class="section-header-flex">
                    <h3 class="section-title" style="border:none; margin:0; padding:0;">1. General Information</h3>

                    <?php if ($editData): ?>
                        <a href="delete-product.php?id=<?php echo $editData['product_id']; ?>"
                            class="btn-delete"
                            onclick="return confirm('DANGER: This will delete the entire product and ALL variants. Are you sure?');">
                            Delete Product
                        </a>
                    <?php endif; ?>
                </div>

                <div style="border-bottom: 1px solid #eee; margin-top: 5px; margin-bottom: 20px;"></div>

                <div class="form-row">
                    <div class="form-group form-col-lg">
                        <label>Product Name</label>
                        <input type="text" name="name" id="mainName" class="form-input" required placeholder="e.g. Summer Tee">
                    </div>
                    <div class="form-group form-col-sm">
                        <label>Product Code (Prefix)</label>
                        <input type="text" name="code" id="mainCode" class="form-input" required placeholder="e.g. TEE01">
                    </div>
                    <div class="form-group form-col-sm">
                        <label>Price (RM)</label>
                        <input type="number" name="price" step="0.01" class="form-input" required placeholder="0.00" min="0">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group form-col-sm">
                        <label>Category</label>
                        <select name="category" class="form-select">
                            <option value="Upperwear">Upperwear</option>
                            <option value="Bottomwear">Bottomwear</option>
                            <option value="Dress">Dress</option>
                            <option value="Romper">Romper</option>
                            <option value="Hat">Hat</option>
                        </select>
                    </div>
                    <div class="form-group form-col-sm">
                        <label>Audience</label>
                        <select name="audience" class="form-select">
                            <option value="Female">Female</option>
                            <option value="Male">Male</option>
                            <option value="Kids">Kids</option>
                            <option value="Baby">Baby</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" rows="3" class="form-textarea"></textarea>
                </div>
            </div>

            <div class="card-section">
                <div class="variants-header">
                    <h3 class="section-title" style="border:none; margin:0;">2. Variants</h3>
                    <button type="button" id="addVariantBtn" class="btn-save">+ Add Variant</button>
                </div>

                <div style="margin-top: 15px;">
                    <table class="variants-table">
                        <thead>
                            <tr>
                                <th style="width: 200px;">Image</th>
                                <th style="width: 150px;">Color</th>
                                <th>Inventory (Size & Qty)</th>
                                <th style="width: 100px;">Status</th>
                                <th style="width: 150px;">SKU (Preview)</th>
                                <th style="width: 50px;"></th>
                            </tr>
                        </thead>
                        <tbody id="variantTableBody">
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="form-actions">
                <a href="products.php" class="btn-cancel">Cancel</a>
                <button type="submit" class="btn-save">Save Product</button>
            </div>

        </form>
    </div>
</div>

<template id="variantRowTemplate">
    <tr class="variant-row">

        <td style="width: 200px;">
            <div class="image-upload-wrapper">
                <input type="file" name="variants[{INDEX}][image][]" multiple accept="image/*" class="table-input-file">
                <div class="image-preview-container"></div>
            </div>
        </td>

        <td style="width: 140px;">
            <select name="variants[{INDEX}][color]" class="variant-color table-select" required>
            </select>
            <div class="custom-color-wrapper custom-color-box">
                <input type="text" name="variants[{INDEX}][custom_name]" placeholder="Name" class="input-custom-name">
                <input type="text" name="variants[{INDEX}][custom_code]" class="custom-code input-custom-code" placeholder="Code" maxlength="4">
            </div>
        </td>

        <td>
            <div class="inventory-grid">
                <div class="inventory-item">
                    <span class="size-tag">XXS</span>
                    <input type="hidden" name="variants[{INDEX}][ids][XXS]" class="id-input">
                    <input type="number" name="variants[{INDEX}][quantities][XXS]" class="qty-input" placeholder="-" min="0">
                </div>
                <div class="inventory-item">
                    <span class="size-tag">XS</span>
                    <input type="hidden" name="variants[{INDEX}][ids][XS]" class="id-input">
                    <input type="number" name="variants[{INDEX}][quantities][XS]" class="qty-input" placeholder="-" min="0">
                </div>
                <div class="inventory-item">
                    <span class="size-tag">S</span>
                    <input type="hidden" name="variants[{INDEX}][ids][S]" class="id-input">
                    <input type="number" name="variants[{INDEX}][quantities][S]" class="qty-input" placeholder="-" min="0">
                </div>
                <div class="inventory-item">
                    <span class="size-tag">M</span>
                    <input type="hidden" name="variants[{INDEX}][ids][M]" class="id-input">
                    <input type="number" name="variants[{INDEX}][quantities][M]" class="qty-input" placeholder="-" min="0">
                </div>
                <div class="inventory-item">
                    <span class="size-tag">L</span>
                    <input type="hidden" name="variants[{INDEX}][ids][L]" class="id-input">
                    <input type="number" name="variants[{INDEX}][quantities][L]" class="qty-input" placeholder="-" min="0">
                </div>
                <div class="inventory-item">
                    <span class="size-tag">XL</span>
                    <input type="hidden" name="variants[{INDEX}][ids][XL]" class="id-input">
                    <input type="number" name="variants[{INDEX}][quantities][XL]" class="qty-input" placeholder="-" min="0">
                </div>
                <div class="inventory-item">
                    <span class="size-tag">XXL</span>
                    <input type="hidden" name="variants[{INDEX}][ids][XXL]" class="id-input">
                    <input type="number" name="variants[{INDEX}][quantities][XXL]" class="qty-input" placeholder="-" min="0">
                </div>
            </div>
        </td>

        <td style="width: 100px;">
            <select name="variants[{INDEX}][status]" class="table-select variant-status">
                <option value="Active">Active</option>
                <option value="Inactive">Inactive</option>
            </select>
        </td>

        <td style="width: 160px;">
            <div class="sku-display-box"></div>
        </td>

        <td style="width: 50px; text-align: center;">
            <button type="button" class="remove-row-btn btn-remove-row">&times;</button>
        </td>
    </tr>
</template>

<script src="/Apparel4U/js/product.js"></script>

<?php include '../../layout/_foot.php'; ?>