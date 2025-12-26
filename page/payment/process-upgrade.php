<?php
require '../../_base.php';

auth('Customer');

if (!function_exists('local_generate_id')) {
    function local_generate_id($table, $col, $prefix, $pad_length = 7) {
        global $_db;
        
        $stmt = $_db->query("SELECT $col FROM `$table` WHERE $col LIKE '$prefix%' ORDER BY length($col) DESC, $col DESC LIMIT 1");
        $last_id = $stmt->fetchColumn();

        if ($last_id) {
            $num = (int)str_replace($prefix, '', $last_id);
            $new_num = $num + 1;
        } else {
            $new_num = 1;
        }

        return $prefix . str_pad($new_num, $pad_length, '0', STR_PAD_LEFT);
    }
}

$current_user_id = $_user['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $upgrade_level  = $_POST['upgrade_level'] ?? '';
    $amount         = floatval($_POST['amount'] ?? 0);
    $payment_method = $_POST['payment_method'] ?? 'Unknown';

    // --- Validation Logic ---
    $errors = [];

    if (empty($upgrade_level)) {
        $errors[] = "Upgrade level data is missing.";
    }

    if ($payment_method === 'TNG E-Wallet') {
        $phone = $_POST['tng_phone'] ?? '';
        $clean_phone = preg_replace('/[^0-9]/', '', $phone);
        
        if (!preg_match('/^01[0-9]{8,9}$/', $clean_phone)) {
            $errors[] = "Invalid TNG phone number. Format should be like 0123456789.";
        }
    } 
    elseif ($payment_method === 'Credit Card') {
        $card_num = str_replace(' ', '', $_POST['card_number'] ?? '');
        $expiry   = $_POST['card_expiry'] ?? '';
        $cvc      = $_POST['card_cvc'] ?? '';

        if (!preg_match('/^[0-9]{16}$/', $card_num)) {
            $errors[] = "Invalid Card Number. Must be 16 digits.";
        }
        if (!preg_match('/^(0[1-9]|1[0-2])\/[0-9]{2}$/', $expiry)) {
            $errors[] = "Invalid Expiry Date. Format must be MM/YY.";
        }
        if (!preg_match('/^[0-9]{3}$/', $cvc)) {
            $errors[] = "Invalid CVC. Must be 3 digits.";
        }
    }

    if (!empty($errors)) {
        $error_msg = implode("\\n", $errors);
        echo "<script>alert('$error_msg'); window.history.back();</script>";
        exit();
    }

    try {
        $_db->beginTransaction();

        $pay_id = local_generate_id('payment', 'payment_id', 'PAY-', 3);
        $inv_id = local_generate_id('e_invoice', 'invoice_id', 'INV-', 3);

        // Insert Payment
        $stmt = $_db->prepare("INSERT INTO payment (payment_id, method, status, order_id) VALUES (?, ?, 'Successful', NULL)");
        $stmt->execute([$pay_id, $payment_method]);

        // Insert Invoice
        $stmt = $_db->prepare("INSERT INTO e_invoice (invoice_id, balance, payment_id) VALUES (?, ?, ?)");
        $stmt->execute([$inv_id, $amount, $pay_id]);

        // Update Membership Level
        $stmt = $_db->prepare("UPDATE customer SET membership_lvl = ? WHERE customer_id = ?");
        $stmt->execute([$upgrade_level, $current_user_id]);

        $_db->commit();

        echo "<script>
                alert('Payment Successful! You are now a $upgrade_level member.');
                window.location.href = '../../page/member/profile.php'; 
              </script>";

        exit();
    } catch (Exception $e) {
        if ($_db->inTransaction()) {
            $_db->rollBack();
        }
        die("Error: " . $e->getMessage());
    }
}

$level_display = $_GET['level'] ?? 'Gold';
if (empty($level_display)) {
    $level_display = 'Gold';
}
$price_display = $_GET['price'] ?? '0.00';

$_title = 'Membership Checkout';
include '../../layout/_head.php';
include '../../layout/_shop-header.php';
?>

<style>
    body { background-color: #f9f9f9; }
    .checkout-container { max-width: 500px; margin: 50px auto; background: #fff; padding: 40px; border-radius: 8px; box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05); text-align: center; }
    .summary-box { background: #f4f4f4; padding: 20px; border-radius: 5px; margin-bottom: 30px; }
    .price-tag { font-size: 32px; color: #5e3f44; font-weight: bold; margin: 10px 0; }
    .form-group { text-align: left; margin-bottom: 20px; }
    .form-group label { display: block; margin-bottom: 8px; font-weight: bold; color: #555; }
    .form-control { width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; }
    .btn-pay { background-color: #5e3f44; color: white; border: none; width: 100%; padding: 15px; font-size: 16px; border-radius: 4px; cursor: pointer; transition: 0.3s; }
    .btn-pay:hover { background-color: #4a3236; }
    .back-link { display: block; margin-top: 15px; color: #999; text-decoration: none; font-size: 13px; }
</style>

<div class="checkout-container">
    <h2 style="color: #5e3f44; margin-bottom: 25px;">Upgrade Membership</h2>

    <div class="summary-box">
        <p style="margin:0; color:#777;">You are upgrading to</p>
        <h3 style="margin: 5px 0 15px 0; text-transform: uppercase;"><?php echo htmlspecialchars($level_display); ?></h3>
        <hr style="border: 0; border-top: 1px solid #ddd;">
        <div class="price-tag">RM <?php echo number_format($price_display, 2); ?></div>
    </div>

    <form method="POST" id="upgradeForm">
        <input type="hidden" name="upgrade_level" value="<?php echo htmlspecialchars($level_display); ?>">
        <input type="hidden" name="amount" value="<?php echo htmlspecialchars($price_display); ?>">

        <div class="form-group">
            <label>Select Payment Method</label>
            <select name="payment_method" id="methodSelect" class="form-control" onchange="toggleFields()" required>
                <option value="Credit Card">Credit / Debit Card</option>
                <option value="TNG E-Wallet">Touch 'n Go eWallet</option>
            </select>
        </div>

        <div id="card-fields" class="payment-fields">
            <div class="form-group">
                <label>Card Number</label>
                <input type="text" name="card_number" class="form-control card-input" 
                       placeholder="0000 0000 0000 0000" maxlength="16" pattern="\d{16}" title="16 digit card number">
            </div>

            <div style="display:flex; gap:15px;">
                <div class="form-group" style="flex:1">
                    <label>Expiry</label>
                    <input type="text" name="card_expiry" class="form-control card-input" 
                           placeholder="MM/YY" maxlength="5" pattern="(0[1-9]|1[0-2])\/\d{2}" title="Format: MM/YY">
                </div>

                <div class="form-group" style="flex:1">
                    <label>CVC</label>
                    <input type="text" name="card_cvc" class="form-control card-input" 
                           placeholder="123" maxlength="3" pattern="\d{3}" title="3 digit CVC">
                </div>
            </div>
        </div>

        <div id="tng-fields" class="payment-fields" style="display:none;">
            <div class="form-group">
                <label>TNG Wallet Number</label>
                <input type="text" name="tng_phone" class="form-control tng-input" 
                       placeholder="0123456789" pattern="^01[0-9]{8,9}$" title="Format: 01xxxxxxxx">
                <small style="color:#888; display:block; margin-top:5px;">Format: 0123456789</small>
            </div>
        </div>

        <button type="submit" class="btn-pay">
            Confirm & Pay RM <?php echo number_format($price_display, 2); ?>
        </button>

        <a href="../member/profile.php" class="back-link">Cancel Upgrade</a>
    </form>
</div>

<script>
    function toggleFields() {
        const method = document.getElementById('methodSelect').value;
        const cardInputs = document.querySelectorAll('.card-input');
        const tngInputs = document.querySelectorAll('.tng-input');

        document.getElementById('card-fields').style.display = 'none';
        document.getElementById('tng-fields').style.display = 'none';

        if (method === 'Credit Card') {
            document.getElementById('card-fields').style.display = 'block';
            
            cardInputs.forEach(input => input.setAttribute('required', 'required'));
            tngInputs.forEach(input => input.removeAttribute('required'));

        } else if (method === 'TNG E-Wallet') {
            document.getElementById('tng-fields').style.display = 'block';
            
            tngInputs.forEach(input => input.setAttribute('required', 'required'));
            cardInputs.forEach(input => input.removeAttribute('required'));
        }
    }

    window.onload = function() {
        toggleFields();
    };
</script>

<?php include '../../layout/_foot.php'; ?>