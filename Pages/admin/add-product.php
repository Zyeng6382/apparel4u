<?php
$currentPage = 'products';
$pageTitle = 'Add New Product';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <title>Add Product - Apparel4U</title>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>

<body>

    <?php include '../../layout/sidebar.php'; ?>

    <div class="main">
        <?php include '../../layout/admin-header.php'; ?>

        <div id="contentArea">

            <h2 style="margin-bottom: 20px;">Add New Product</h2>

            <div class="add-product-container">

                <div class="card left-card">

                    <label class="image-upload-box">
                        <input type="file" id="productImageInput" accept="image/*" required>

                        <div class="upload-placeholder" id="uploadPlaceholder">
                            <span class="upload-icon">📷</span>
                            <span>Click to Upload Image</span>
                        </div>

                        <img id="imagePreview" src="" alt="Preview">
                    </label>

                    <div class="form-group">
                        <label>SKU Code</label>
                        <input type="text" id="newSku" placeholder="e.g. EEV-001" required>
                    </div>

                    <div class="form-group">
                        <label>Product Name</label>
                        <input type="text" id="newName" placeholder="Product Name" required>
                    </div>

                    <div class="form-group">
                        <label>Product Color</label>
                        <select id="newColor"></select>
                        <div class="input-group">
                            <input type="text" id="customColorInput" placeholder="New color..." required>
                            <button class="btn-small" id="addColorBtn">Add</button>
                        </div>
                    </div>
                </div>

                <div class="card right-card">
                    <div class="form-group">
                        <label>Category</label>
                        <select id="newCategory" required>
                            <option value="Topwear">Topwear</option>
                            <option value="Bottomwear">Bottomwear</option>
                            <option value="Dress">Dress</option>
                            <option value="Romper">Romper</option>
                            <option value="Hat">Hat</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Audience</label>
                        <select id="newAudience" required>
                            <option value="Unisex">Unisex</option>
                            <option value="Women">Women</option>
                            <option value="Men">Men</option>
                            <option value="Kids">Kids</option>
                            <option value="Baby">Baby</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Size</label>
                        <select id="newSize" required>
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
                        <input type="number" id="newPrice" placeholder="0.00" min='1.00' step='1.00' required>
                    </div>

                    <div class="form-group">
                        <label>Quantity</label>
                        <input type="number" id="newQty" placeholder="0" required>
                    </div>

                    <div class="form-group">
                        <label>Product Status</label>
                        <select id="newStatus" required>
                            <option value="Active">Active</option>
                            <option value="Inactive">Inactive</option>
                        </select>
                    </div>

                    <div class="form-actions" style="margin-top: 40px;">
                        <button class="btn-save" id="saveProductBtn">Save Product</button>
                        <a href="products.php" class="btn-cancel" style="text-decoration:none;">Cancel</a>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <script src="../../assets/js/product.js"></script>
</body>

</html>