<?php
require '../../_base.php';
auth('Admin');
require 'functions.php';

// CASE 1: Delete Entire Product (From Edit Page)
if (isset($_GET['id'])) {
    $product_id = $_GET['id'];
    $result = delete_product($product_id);

    if ($result === true) {
        redirect('stocks.php');
        exit;
    } else {
        echo "<script>alert('Error: " . addslashes($result) . "'); window.location.href='stocks.php';</script>";
    }
} else {
    redirect('stocks.php');
    exit;
}
