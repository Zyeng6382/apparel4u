<?php
require '../../_base.php';

auth('Admin');

$_title = 'Add New Product';
require 'functions.php';
include '../../layout/_head.php';
include '../../layout/_shop-header.php';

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
        header("Location: stocks.php");
        exit;
    } else {
        echo "<script>alert('" . addslashes($result) . "');</script>";
    }
}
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
                            onclick="return confirm('Are you sure you want to delete <?php echo htmlspecialchars($editData['name'], ENT_QUOTES); ?>?');">
                            Delete Product
                        </a>
                    <?php endif; ?>
                </div>

                <div style="border-bottom: 1px solid #eee; margin-top: 5px; margin-bottom: 20px;"></div>

                <div class="form-row">
                    <div class="form-group form-col-lg">
                        <label>Product Name <span style="color:red">*</span></label>
                        <input type="text" name="name" id="mainName" class="form-user-input" required placeholder="e.g. Summer Tee">
                    </div>

                    <div class="form-group form-col-sm">
                        <label>Product Code <span style="color:red">*</span></label>
                        <input type="text" name="code" id="mainCode" class="form-user-input" required placeholder="e.g. TEE01">
                    </div>

                    <div class="form-group form-col-sm">
                        <label>Price (RM) <span style="color:red">*</span></label>
                        <input type="number" name="price" step="0.01" class="form-user-input" required placeholder="0.00" min="0">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group form-col-sm">
                        <label>Category <span style="color:red">*</span></label>
                        <select name="category" class="form-select" required>
                            <option value="" selected disabled>-- Select --</option>
                            <option value="Upperwear">Upperwear</option>
                            <option value="Bottomwear">Bottomwear</option>
                            <option value="Dress">Dress</option>
                            <option value="Romper">Romper</option>
                            <option value="Hat">Hat</option>
                        </select>
                    </div>

                    <div class="form-group form-col-sm">
                        <label>Audience <span style="color:red">*</span></label>
                        <select name="audience" class="form-select" required>
                            <option value="" selected disabled>-- Select --</option>
                            <option value="Female">Female</option>
                            <option value="Male">Male</option>
                            <option value="Kids">Kids</option>
                            <option value="Baby">Baby</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label>Description <span style="color:red">*</span></label>
                    <textarea name="description" rows="3" class="form-textarea" required></textarea>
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
                                <th class="col-image">Image <span style="color:red">*</span></th>
                                <th class="col-color">Color <span style="color:red">*</span></th>
                                <th>Inventory - Size, Quantity, Status</th>
                                <th class="col-sku">SKU (Preview)</th>
                                <th class="col-action"></th>
                            </tr>
                        </thead>
                        <tbody id="variantTableBody"></tbody>
                    </table>
                </div>
            </div>

            <div class="form-actions">
                <a href="stocks.php" class="btn-cancel">Cancel</a>
                <button type="submit" class="btn-save">Save Product</button>
            </div>
        </form>
    </div>
</div>

<template id="variantRowTemplate">
    <tr class="variant-row">
        <td class="col-image">
            <div class="image-upload-wrapper">
                <input type="file" name="variants[{INDEX}][image][]" multiple accept="image/*" class="table-input-file" required>
                <div class="image-preview-container"></div>
            </div>
        </td>

        <td class="col-color">
            <select name="variants[{INDEX}][color]" class="variant-color table-select" required></select>
            <div class="custom-color-wrapper custom-color-box">
                <input type="text" name="variants[{INDEX}][custom_name]" placeholder="Name" class="input-custom-name">
                <input type="text" name="variants[{INDEX}][custom_code]" class="custom-code input-custom-code" placeholder="Code" maxlength="4">
            </div>
        </td>

        <td>
            <div class="inventory-grid">
                <?php
                $sizes = ['XXS', 'XS', 'S', 'M', 'L', 'XL', 'XXL'];
                foreach ($sizes as $size):
                ?>
                    <div class="inventory-item">
                        <span class="size-label"><?= $size ?></span>
                        <input type="hidden" name="variants[{INDEX}][sizes][<?= $size ?>][id]" class="id-input">

                        <input type="number"
                            name="variants[{INDEX}][sizes][<?= $size ?>][qty]"
                            class="qty-input"
                            placeholder="0"
                            min="0">

                        <div class="status-wrapper">
                            <input type="hidden"
                                name="variants[{INDEX}][sizes][<?= $size ?>][status]"
                                class="status-value"
                                value="Inactive">
                            <label class="switch">
                                <input type="checkbox" class="status-checkbox">
                                <span class="slider round"></span>
                            </label>
                            <span class="status-label">Inactive</span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </td>

        <td class="col-sku">
            <div class="sku-display-box" style="font-size: 12px; color: #555;"></div>
        </td>

        <td class="col-action">
            <button type="button" class="remove-row-btn" title="Remove Row">−</button>
        </td>
    </tr>
</template>

<script src="/Apparel4U/js/common.js"></script>
<script src="/Apparel4U/js/product-form.js"></script>