<?php
require '../../_base.php';

auth('Admin');

$_title = 'Dashboard';
include '../../layout/_head.php';
include '../../layout/_shop-header.php';
?>

<div class="main">
    <div id="contentArea">
        <h1>Welcome Back!</h1>
        <p>Select "Product" from the sidebar to manage your inventory.</p>
    </div>
</div>

<?php include '../../layout/_foot.php'; ?>