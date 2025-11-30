<?php
$currentPage = 'dashboard';
$pageTitle = 'Dashboard';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <title>Dashboard - Apparel4U</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>

<body>

    <?php include '../../layout/sidebar.php'; ?>

    <div class="main">
        <?php include '../../layout/admin-header.php'; ?>

        <div id="contentArea">
            <h1>Welcome Back!</h1>
            <p>Select "Product" from the sidebar to manage your inventory.</p>
        </div>
    </div>

</body>

</html>