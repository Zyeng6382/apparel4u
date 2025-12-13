<?php
// page/member/payment_gateway.php
session_start();

// 1. Validate Access
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: cart.php");
    exit();
}

// 2. Capture Data from Checkout
// We need to pass these to the final place_order.php
$post_data = $_POST;
$method = $post_data['payment_method'];
$total = $post_data['final_total'];

$_title = 'Secure Payment | Apparel4U';
include '../../layout/shop_header.php';
?>

<div class="shop-wrapper" style="background-color: #f5f5f5; min-height: 90vh; padding: 50px 0;">

    <div class="shop-container" style="max-width: 500px;">

        <div class="checkout-card" style="text-align: center; padding: 40px;">

            <h2 style="font-family: 'Playfair Display', serif; margin-bottom: 5px;">Secure Payment</h2>
            <p style="color: #777; margin-bottom: 30px;">Complete your purchase</p>

            <div style="background: #fafafa; padding: 15px; border-radius: 4px; margin-bottom: 30px; border: 1px dashed #ddd;">
                <span style="display: block; font-size: 13px; color: #888;">Total Amount</span>
                <strong style="font-size: 28px; color: #5e3f44;">RM <?php echo number_format($total, 2); ?></strong>
            </div>

            <form action="place_order.php" method="POST" id="paymentForm" novalidate>
                
                <?php foreach ($post_data as $key => $val): ?>
                    <input type="hidden" name="<?php echo htmlspecialchars($key); ?>" value="<?php echo htmlspecialchars($val); ?>">
                <?php endforeach; ?>


                <?php if ($method === 'TNG'): ?>
                    <div class="gateway-ui tng-ui">
                        <img src="https://upload.wikimedia.org/wikipedia/commons/4/46/Touch_%27n_Go_eWallet_logo.svg" alt="TNG" style="height: 40px; margin-bottom: 20px;">

                        <div class="form-group" style="text-align: left; margin-bottom: 15px;">
                            <label style="font-size: 12px; font-weight: bold;">TNG Phone Number</label>
                            <input type="text" class="co-input" placeholder="012-3456789" required>
                        </div>

                        <div class="form-group" style="text-align: left;">
                            <label style="font-size: 12px; font-weight: bold;">6-Digit PIN</label>
                            <div style="display: flex; gap: 10px;">
                                <input type="password" id="tng-pin" class="co-input" maxlength="6" pattern="\d{6}" title="Please enter exactly 6 digits" placeholder="******" style="letter-spacing: 5px; font-size: 18px; text-align: center;" required>
                            </div>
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
                            <option value="rhb">RHB Now</option>
                            <option value="hongleong">Hong Leong Connect</option>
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

<script src="../../js/shop.js?v=6"></script>

<?php include '../../layout/_foot.php'; ?>