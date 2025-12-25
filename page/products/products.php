<?php
require '../../_base.php';

auth('Admin');

require 'functions.php';
include '../../layout/_head.php';

$_title = 'Product Management';

$products = get_all_products();
$colors   = get_all_colors();

$jsonProducts = json_encode($products);
$jsonColors   = json_encode($colors);
?>

<script>
    window.dbProducts = <?php echo $jsonProducts; ?>;
    window.dbColors = <?php echo $jsonColors; ?>;
</script>

<div class="main">
    <?php include '../../layout/_shop-header.php'; ?>
    <div id="contentArea">
        <div class="product-controls">

            <div class="filter-box">
                <label>Audience</label>
                <select id="filterAudience">
                    <option value="">All</option>
                    <option value="Female">Female</option>
                    <option value="Male">Male</option>
                    <option value="Kids">Kids</option>
                    <option value="Baby">Baby</option>
                </select>
            </div>

            <div class="filter-box">
                <label>Category</label>
                <select id="filterCategory">
                    <option value="">All</option>
                    <option value="Upperwear">Upperwear</option>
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

            <div class="filter-box">
                <label>Stock</label>
                <select id="filterStock">
                    <option value="">All</option>
                    <option value="Alert">Alert</option>
                    <option value="Attention">Attention</option>
                    <option value="Stocked">Stocked</option>
                </select>
            </div>

            <div class="filter-box">
                <label>Status</label>
                <select id="filterStatus">
                    <option value="">All</option>
                    <option value="Active">Active</option>
                    <option value="Inactive">Inactive</option>
                </select>
            </div>

            <div class="filter-box">
                <label>Price Range (RM)</label>
                <div style="display: flex; gap: 5px; align-items: center;">
                    <input type="number" id="filterPriceMin" placeholder="Min" class="form-user-input" style="width: 70px; padding:10px;" min="0">
                    <span>-</span>
                    <input type="number" id="filterPriceMax" placeholder="Max" class="form-user-input" style="width: 70px; padding: 10px;" min="0">
                </div>
            </div>

            <div style="flex: 1;"></div>
            <div class="item-count" style="margin-right: 15px; margin-top: 25px; align-self: center;">
                <span id="totalItems">0</span> items found
            </div>
            <a href="add-product.php" class="add-product-btn" style="text-decoration:none;">+ Add Product</a>
        </div>

        <div class="collapsible-container">
            <button type="button" class="collapsible">Stock Alerts</button>
            <div class="content">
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
        <div class="pagination-wrapper" style="display: flex; justify-content: flex-end; align-items: center; gap: 15px; margin-top: 20px;">

            <div id="paginationContainer" class="pagination-container" style="margin-top: 0;"></div>

            <div class="rows-per-page">
                <select id="rowsPerPage" class="table-select" style="width: auto; padding: 5px 10px; height: 32px;">
                    <option value="10">10 / page</option>
                    <option value="20">20 / page</option>
                    <option value="50">50 / page</option>
                    <option value="100">100 / page</option>
                </select>
            </div>

        </div>
    </div>
</div>

<script src="/Apparel4U/js/common.js"></script>
<script src="/Apparel4U/js/product-list.js"></script>