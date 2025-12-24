<?php
// page/member/payment_gateway.php
require '../../_base.php';

auth('Customer');

// 1. RECEIVE DATA
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('../cart/cart.php');
    exit();
}

$post_data = $_POST;
$method = $_POST['payment_method'] ?? 'COD';
$form_action = ($method === 'STRIPE') ? 'stripe-init.php' : 'place-order.php';

$_title = 'Payment Gateway';
include '../../layout/_head.php';
include '../../layout/_shop-header.php';
?>

<div class="shop-wrapper" style="background-color: #fafafa; min-height: 80vh; padding-bottom: 50px;">
    <div class="shop-container" style="padding-top: 60px; max-width: 550px; margin: 0 auto;">

        <div class="checkout-card">

            <h2 style="margin-bottom: 5px; color: #333; font-weight: 400;">Complete Payment</h2>
            <p style="color: #999; font-size: 14px; margin-bottom: 35px;">Secure Transaction</p>

            <div style="background: #fdfdfd; padding: 20px; border: 1px dashed #ddd; margin-bottom: 30px;">
                <p style="color: #777; margin: 0; font-size: 14px;">Total Amount</p>
                <div class="price-tag">RM <?php echo number_format($_POST['final_total'] ?? 0, 2); ?></div>
            </div>

            <form action="<?php echo $form_action; ?>" method="POST" id="paymentForm">

                <?php foreach ($post_data as $key => $val): ?>
                    <input type="hidden" name="<?php echo htmlspecialchars($key); ?>" value="<?php echo htmlspecialchars($val); ?>">
                <?php endforeach; ?>

                <?php if ($method === 'STRIPE'): ?>
                    <div class="gateway-ui stripe-ui">
                        <i class="fa-brands fa-stripe" style="font-size: 60px; color: #6772e5; margin-bottom: 20px;"></i>
                        <p style="font-size: 14px; color: #555; line-height: 1.6;">
                            You will be redirected to Stripe's hosted checkout page to complete the payment securely.
                        </p>
                    </div>

                <?php elseif ($method === 'TNG'): ?>
                    <div class="gateway-ui tng-ui">
                        <img src="https://i0.wp.com/vsdaily.com/wp-content/uploads/2023/04/TNG-eWallet.png?w=915&ssl=1" alt="TNG" style="height: 35px; margin-bottom: 25px;">

                        <div class="form-group" style="margin-bottom: 20px; text-align: left;">
                            <label style="font-size: 12px; font-weight: bold; color: #555;">TNG eWallet Number</label>

                            <input type="text" name="tng_phone" id="tng_phone" class="co-input"
                                placeholder="e.g. 012-3456789" required oninput="clearError()">

                            <div id="phone_error" class="error-msg">
                                Invalid Phone Number Format.
                            </div>
                        </div>

                        <div class="form-group" style="margin-bottom: 15px; text-align: left;">
                            <label style="font-size: 12px; font-weight: bold; color: #555;">6-Digit PIN</label>
                            <input type="password" name="tng_pin" class="co-input" maxlength="6" pattern="\d{6}" placeholder="******" style="letter-spacing: 5px; text-align: center;" required>
                        </div>
                    </div>

                <?php elseif ($method === 'BANK'): ?>
                    <div class="gateway-ui bank-ui">
                        <i class="fa-solid fa-building-columns" style="font-size: 40px; color: #5e3f44; margin-bottom: 20px;"></i>
                        <div class="form-group">
                            <label class="form-label">Select Bank</label>
                            <select class="co-input" name="bank_code" style="cursor: pointer;" required>
                                <option value="">-- Select Your Bank --</option>
                                <option value="maybank">Maybank2u</option>
                                <option value="cimb">CIMB Clicks</option>
                                <option value="public">Public Bank</option>
                                <option value="rhb">RHB Now</option>
                            </select>
                        </div>
                    </div>

                <?php else: ?>
                    <div class="gateway-ui cod-ui">
                        <div style="background: #f9f9f9; padding: 20px; border-radius: 50%; width: 80px; height: 80px; margin: 0 auto 20px; display: flex; align-items: center; justify-content: center;">
                            <i class="fa-solid fa-truck-fast" style="font-size: 30px; color: #5e3f44;"></i>
                        </div>
                        <h4 style="margin: 0 0 10px 0; color: #333;">Cash on Delivery</h4>
                        <p style="font-size: 13px; color: #777;">Please ensure you have the exact amount ready upon delivery.</p>
                    </div>
                <?php endif; ?>

                <button type="submit" id="payBtn" class="btn-buy"
                    style="width: 100%; margin-top: 30px; font-size: 16px; padding: 15px;"
                    data-original-text="<?php echo ($method === 'COD') ? 'Confirm Order' : 'Pay Now'; ?>">
                    <?php echo ($method === 'COD') ? 'Confirm Order' : 'Pay Now'; ?>
                </button>

                <a href="../cart/cart.php" style="display: block; margin-top: 20px; font-size: 13px; color: #999; text-decoration: none; transition: color 0.2s;">
                    Cancel and Return to Cart
                </a>
            </form>
        </div>
    </div>
</div>

<script>
    function clearError() {
        const input = document.getElementById('tng_phone');
        const errorMsg = document.getElementById('phone_error');
        if (input) {
            input.classList.remove('input-error');
            errorMsg.style.display = 'none';
        }
    }

    const form = document.getElementById('paymentForm');

    if (form) {
        form.addEventListener('submit', function(e) {
            const phoneInput = document.getElementById('tng_phone');

            if (!phoneInput) return;

            let rawValue = phoneInput.value;
            let cleanNumber = rawValue.replace(/[\s\-\(\)]+/g, '');
            const regex = /^(\+?6)?(01)[0-46-9][0-9]{7,8}$/;

            // If Invalid
            if (!regex.test(cleanNumber)) {
                e.preventDefault();
                e.stopImmediatePropagation();

                document.getElementById('phone_error').style.display = 'block';
                phoneInput.classList.add('input-error');

                const btn = document.getElementById('payBtn');
                if (btn) {
                    btn.disabled = false;
                    btn.innerText = btn.getAttribute('data-original-text');
                    btn.style.opacity = '1';
                    btn.style.cursor = 'pointer';
                }
            }
        });
    }
</script>

<?php include '../../layout/_foot.php'; ?>