<?php
$currentPage = 'products';
$pageTitle = 'Product Management';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <title>Products - Apparel4U</title>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>

<body>

    <?php include '../../layout/sidebar.php'; ?>

    <div class="main">
        <?php include '../../layout/admin-header.php'; ?>

        <div id="contentArea">
            <div class="product-controls">

                <div class="filter-box">
                    <label>Audience</label>
                    <select id="filterAudience">
                        <option value="">All</option>
                        <option value="Unisex">Unisex</option>
                        <option value="Women">Women</option>
                        <option value="Men">Men</option>
                        <option value="Kids">Kids</option>
                        <option value="Baby">Baby</option>
                    </select>
                </div>

                <div class="filter-box">
                    <label>Category</label>
                    <select id="filterCategory">
                        <option value="">All</option>
                        <option value="Topwear">Topwear</option>
                        <option value="Bottomwear">Bottomwear</option>
                        <option value="Dress">Dress</option>
                        <option value="Romper">Romper</option>
                        <option value="Hat">Hat</option>
                    </select>
                </div>

                <div class="filter-box">
                    <label>Size</label>
                    <select id="filterSize">
                        <option value="">All</option>
                        <option value="XXS">XXS</option>
                        <option value="XS">XS</option>
                        <option value="S">S</option>
                        <option value="M">M</option>
                        <option value="L">L</option>
                        <option value="XL">XL</option>
                        <option value="XXL">XXL</option>
                    </select>
                </div>

                <div class="filter-box">
                    <label>Colour</label>
                    <select id="filterColor">
                        <option value="">All</option>
                    </select>
                </div>

                <div style="flex: 1;"></div>

                <div class="item-count" style="margin-right: 15px; margin-top: 15px; align-self: center;">
                    <span id="totalItems">0</span> items found
                </div>

                <a href="add-product.php" class="add-product-btn" style="text-decoration:none;">+ Add Product</a>
            </div>

            <div class="collapsible-container">
                <button type="button" class="collapsible">Stock Alerts</button>
                <div class="content">
                    <p>Lorem ipsum...</p>
                </div>
            </div>

            <div class="product-table">
                <table>
                    <thead>
                        <tr>
                            <th width="60"></th>

                            <th>SKU</th>
                            <th>Name</th>
                            <th>Category</th>
                            <th>Color</th>
                            <th>Audience</th>
                            <th>Price</th>
                            <th>Qty</th>
                            <th>Stock</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody id="productTableBody">
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script src="../../assets/js/product.js"></script>
</body>

</html>