<?php
require '../../_base.php';

auth('Admin');

require 'functions.php';

// CASE 1: Delete Entire Product (From Edit Page)
if (isset($_GET['id'])) {
    $product_id = $_GET['id'];
    $result = delete_product($product_id);

    if ($result === true) {
        redirect('products.php');
        exit;
    } else {
        echo "<script>alert('Error: " . addslashes($result) . "'); window.location.href='products.php';</script>";
    }
} else if (isset($_GET['sku'])) {
    // CASE 2: Delete Single Variant (From Table Row)
    $sku = $_GET['sku'];
    $result = delete_variant_by_sku($sku);

    if ($result === true) {
        header("Location: " . $_SERVER['HTTP_REFERER']);
        exit;
    } else {
        echo "<script>alert('Error: " . addslashes($result) . "'); window.location.href='products.php';</script>";
    }
} else {
    redirect('products.php');
    exit;
}
