<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $_title ?? 'Untitled' ?></title>
    <link rel="stylesheet" href="/Apparel4U/css/pc_reset.css">
    <link rel="stylesheet" href="/Apparel4U/css/style.css">
    <link rel="stylesheet" href="/Apparel4U/css/member.css">
    <link rel="stylesheet" href="/Apparel4U/css/shop.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

    <?php
    $currentScript = basename($_SERVER['PHP_SELF']);

    $shareScripts = ['add-product.php', 'forgot-password.php', 'login.php', 'register.php', 'reset-password.php', 'verify.php'];
    ?>

    <?php if ($currentScript === 'stocks.php'): ?>
        <link rel="stylesheet" href="/Apparel4U/css/stocks.css">
    <?php elseif (in_array($currentScript, $shareScripts)): ?>
        <link rel="stylesheet" href="/Apparel4U/css/add-product.css">
    <?php elseif ($currentScript === 'dashboard.php'): ?>
        <link rel="stylesheet" href="/Apparel4U/css/dashboard.css">
    <?php elseif ($currentScript === 'products.php'): ?>
        <link rel="stylesheet" href="/Apparel4U/css/products.css">
    <?php endif; ?>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
</head>

<body>