<?php
require '../../_base.php';

auth('Admin');

require 'functions.php';

$products = get_all_products();
$colors   = get_all_colors();

$jsonProducts = json_encode($products);
$jsonColors   = json_encode($colors);

$_title = 'Product Management';
include '../../layout/_head.php';
include '../../layout/_shop-header.php';
?>

<div class="main">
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
                <label>Price Range (RM)</label>
                <div style="display: flex; gap: 5px; align-items: center;">
                    <input type="number" id="filterPriceMin" placeholder="Min" class="form-user-input" style="width: 70px; padding:10px;" min="0">
                    <span>-</span>
                    <input type="number" id="filterPriceMax" placeholder="Max" class="form-user-input" style="width: 70px; padding: 10px;" min="0">
                </div>
            </div>

            <div class="filter-box">
                <label>Date Created</label>
                <div style="display: flex; gap: 5px; align-items: center;">
                    <input type="date" id="filterDateMin" class="form-user-input" style="width: 110px; padding: 9px; border:1px solid #ccc; border-radius:4px;">
                    <span>-</span>
                    <input type="date" id="filterDateMax" class="form-user-input" style="width: 110px; padding: 9px; border:1px solid #ccc; border-radius:4px;">
                </div>
            </div>

            <div style="flex: 1;"></div>

            <div class="item-count" style="margin-right: 15px; margin-top: 25px; align-self: center;">
                <span id="totalItems">0</span> items found
            </div>

            <a href="add-product.php" class="add-product-btn" style="text-decoration:none;">+ Add Product</a>
        </div>

        <div id="productGridContainer" class="product-card-grid">
        </div>

        <div class="pagination-wrapper" style="display: flex; justify-content: flex-end; align-items: center; gap: 15px; margin-top: 20px;">
            <div id="paginationContainer" class="pagination-container" style="margin-top: 0;"></div>
            <div class="rows-per-page">
                <select id="rowsPerPage" class="table-select" style="width: auto; padding: 5px 10px; height: 32px;">
                    <option value="8">8 / page</option>
                    <option value="12">12 / page</option>
                    <option value="20">20 / page</option>
                    <option value="40">40 / page</option>
                </select>
            </div>
        </div>
    </div>
</div>

<script>
    window.dbProducts = <?php echo $jsonProducts; ?>;
    window.dbColors = <?php echo $jsonColors; ?>;
</script>

<script src="/Apparel4U/js/common.js"></script>
<script src="/Apparel4U/js/product-list.js"></script>