<?php
// page/member/payment_gateway.php
include '../../_base.php';

// 1. RECEIVE DATA FROM CHECKOUT
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: cart.php");
    exit();
}

// 2. EXTRACT DATA
$post_data = $_POST; 
$method = $_POST['payment_method'] ?? 'COD';



// 3. DETERMINE NEXT ACTION
if ($method === 'STRIPE') {
    $form_action = 'stripe_init.php'; 
} else {
    // 如果是会员升级，跳去 process_upgrade.php
    if ($purchase_type === 'membership') {
        $form_action = '../../page/member/process_upgrade.php';
    } else {
        // 否则跳去普通的下单页面
        $form_action = 'place_order.php';
    }
}

$_title = 'Payment Gateway | Apparel4U';
include '../../layout/_shop-header.php';
?>

<form action="<?php echo $form_action; ?>" method="POST" id="paymentForm">
    
    <?php foreach ($_POST as $key => $val): ?>
        <input type="hidden" name="<?php echo htmlspecialchars($key); ?>" value="<?php echo htmlspecialchars($val); ?>">
    <?php endforeach; ?>

    </form>

<link rel="stylesheet" href="../../css/shop.css">

<div class="shop-wrapper" style="background-color: #f5f5f5; padding-bottom: 50px;">
    <div class="shop-container" style="padding-top: 50px; max-width: 600px;">

        <div class="checkout-card" style="text-align: center; padding: 40px;">

            <h2 style="margin-bottom: 10px; color: #5e3f44;">Complete Your Payment</h2>
            <p style="color: #777; margin-bottom: 30px;">Total Amount: <strong style="color:#333; font-size:18px;">RM <?php echo number_format($_POST['final_total'] ?? 0, 2); ?></strong></p>

            <form action="<?php echo $form_action; ?>" method="POST" id="paymentForm">

                <?php foreach ($post_data as $key => $val): ?>
                    <input type="hidden" name="<?php echo htmlspecialchars($key); ?>" value="<?php echo htmlspecialchars($val); ?>">
                <?php endforeach; ?>

                <?php if ($method === 'STRIPE'): ?>
                    <div class="gateway-ui stripe-ui">
                        <i class="fa-brands fa-stripe" style="font-size: 60px; color: #6772e5; margin-bottom: 20px;"></i>
                        <p style="font-size: 14px; color: #555;">
                            You will be redirected to Stripe's secure checkout page.
                        </p>
                        <div style="margin-top: 15px; display:flex; gap:10px; justify-content:center;">
                            <i class="fa-brands fa-cc-visa" style="font-size:24px; color:#1a1f71;"></i>
                            <i class="fa-brands fa-cc-mastercard" style="font-size:24px; color:#eb001b;"></i>
                            <i class="fa-brands fa-cc-amex" style="font-size:24px; color:#006fcf;"></i>
                        </div>
                    </div>

                <?php elseif ($method === 'TNG'): ?>
                    <div class="gateway-ui tng-ui">
                        <img src="https://upload.wikimedia.org/wikipedia/commons/4/46/Touch_%27n_Go_eWallet_logo.svg" alt="TNG" style="height: 40px; margin-bottom: 20px;">
                        <div class="form-group" style="text-align: left; margin-bottom: 15px;">
                            <label style="font-size: 12px; font-weight: bold;">TNG Phone Number</label>
                            <input type="text" class="co-input" placeholder="012-3456789" required>
                        </div>
                        <div class="form-group" style="text-align: left;  margin-bottom: 15px;">
                            <label style="font-size: 12px; font-weight: bold;">6-Digit PIN</label>
                            <input type="password" id="tng-pin" class="co-input" maxlength="6" pattern="\d{6}" placeholder="******" style="letter-spacing: 5px; font-size: 18px; text-align: center;" required>
                        </div>
                    </div>

                <?php elseif ($method === 'BANK'): ?>
                    <div class="gateway-ui bank-ui">
                        <i class="fa-solid fa-building-columns" style="font-size: 40px; color: #5e3f44; margin-bottom: 20px;"></i>
                        <h4 style="margin: 0 0 20px 0;">Select Your Bank</h4>
                        <select class="co-input" style="padding: 12px;" required>
                            <option value="">-- Choose Bank --</option>
                            <option value="maybank">Maybank2u</option>
                            <option value="cimb">CIMB Clicks</option>
                            <option value="public">Public Bank</option>
                        </select>
                    </div>

                <?php else: ?>
                    <div class="gateway-ui cod-ui">
                        <i class="fa-solid fa-truck-fast" style="font-size: 50px; color: #28a745; margin-bottom: 20px;"></i>
                        <p>Please prepare exact change upon delivery.</p>
                    </div>
                <?php endif; ?>

                <button type="submit" id="payBtn" class="btn-buy" style="width: 100%; margin-top: 30px; font-size: 16px; padding: 15px;">
                    <?php echo ($method === 'COD') ? 'Confirm Order' : 'Pay Now'; ?>
                </button>

                <a href="javascript:history.back()" style="display: block; margin-top: 15px; font-size: 13px; color: #999; text-decoration: none;">Cancel</a>

            </form>
        </div>
    </div>
</div>

<?php include '../../layout/_foot.php'; ?>