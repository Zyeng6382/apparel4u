<?php
include '../../_base.php';

// 1. 验证登录
// if (!isset($_SESSION['customer_id'])) {
//     die("Please login first.");
// }
// $current_user_id = $_SESSION['customer_id'];
$current_user_id = 'CUS-022'; // Testing purpose


// ============================================================================
//  逻辑部分 (POST): 当用户点击 "Pay Now" 提交表单时执行
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // 使用 null coalescing operator (??) 防止 undefined warning
    $upgrade_level  = $_POST['upgrade_level'] ?? '';
    $amount         = floatval($_POST['amount'] ?? 0);
    $payment_method = $_POST['payment_method'] ?? 'Unknown';

    // --------------------------------------------------------
    // 【关键修复】安全阀：如果数据为空，立刻停止！
    // --------------------------------------------------------
    if (empty($upgrade_level)) {
        die("Error: Upgrade level data is missing. Database update aborted to prevent data loss.");
    }
    // --------------------------------------------------------

    try {
        $_db->beginTransaction();

        // A. 生成 ID
        $pay_id = generate_new_id('payment', 'payment_id', 'PAY');
        $inv_id = generate_new_id('e_invoice', 'invoice_id', 'INV');

        // B. 插入 Payment (Order ID 为 NULL)
        $stmt = $_db->prepare("INSERT INTO payment (payment_id, method, status, order_id) VALUES (?, ?, 'Successful', NULL)");
        $stmt->execute([$pay_id, $payment_method]);

        // C. 插入 Invoice
        $stmt = $_db->prepare("INSERT INTO e_invoice (invoice_id, balance, payment_id) VALUES (?, ?, ?)");
        $stmt->execute([$inv_id, $amount, $pay_id]);

        // D. 更新用户等级 (现在是安全的，因为上面检查过了)
        $stmt = $_db->prepare("UPDATE customer SET membership_lvl = ? WHERE customer_id = ?");
        $stmt->execute([$upgrade_level, $current_user_id]);

        $_db->commit();

        // 成功！弹出提示并跳回 Profile
        echo "<script>
                alert('Payment Successful! You are now a $upgrade_level member.');
                window.location.href = '../../page/member/profile.php'; 
              </script>";
        exit();

    } catch (Exception $e) {
        $_db->rollBack();
        die("Error: " . $e->getMessage());
    }
}

// ============================================================================
//  界面部分 (GET): 当用户从 Profile 点击 "Upgrade" 进来时显示
// ============================================================================
// 获取 URL 参数
// 【修复】如果没有参数，默认给个 "Gold"，防止前端 value 为空
$level_display = $_GET['level'] ?? 'Gold'; 
// 如果 $level_display 意外为空字符串，强行设为 Gold
if (empty($level_display)) { $level_display = 'Gold'; }

$price_display = $_GET['price'] ?? '0.00';

$_title = 'Membership Checkout';
include '../../layout/_shop-header.php'; 
?>

<link rel="stylesheet" href="../../css/shop.css">

<style>
    /* 简单的内联样式，保持你的 #5e3f44 风格 */
    body { background-color: #f9f9f9; }
    .checkout-container {
        max-width: 500px;
        margin: 50px auto;
        background: #fff;
        padding: 40px;
        border-radius: 8px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.05);
        text-align: center;
    }
    .summary-box {
        background: #f4f4f4;
        padding: 20px;
        border-radius: 5px;
        margin-bottom: 30px;
    }
    .price-tag {
        font-size: 32px;
        color: #5e3f44;
        font-weight: bold;
        margin: 10px 0;
    }
    .form-group { text-align: left; margin-bottom: 20px; }
    .form-group label { display: block; margin-bottom: 8px; font-weight: bold; color: #555; }
    .form-control {
        width: 100%;
        padding: 12px;
        border: 1px solid #ddd;
        border-radius: 4px;
        font-size: 14px;
    }
    .btn-pay {
        background-color: #5e3f44;
        color: white;
        border: none;
        width: 100%;
        padding: 15px;
        font-size: 16px;
        border-radius: 4px;
        cursor: pointer;
        transition: 0.3s;
    }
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
                <input type="text" class="form-control" placeholder="0000 0000 0000 0000" maxlength="19">
            </div>
            <div style="display:flex; gap:15px;">
                <div class="form-group" style="flex:1">
                    <label>Expiry</label>
                    <input type="text" class="form-control" placeholder="MM/YY">
                </div>
                <div class="form-group" style="flex:1">
                    <label>CVC</label>
                    <input type="text" class="form-control" placeholder="123">
                </div>
            </div>
        </div>

        <div id="tng-fields" class="payment-fields" style="display:none;">
            <div class="form-group">
                <label>TNG Wallet Number</label>
                <input type="text" class="form-control" placeholder="+60 1x - xxxx xxxx">
            </div>
        </div>

        <button type="submit" class="btn-pay">
            Confirm & Pay RM <?php echo number_format($price_display, 2); ?>
        </button>

        <a href="../../page/member/profile.php" class="back-link">Cancel Upgrade</a>
    </form>
</div>

<script>
function toggleFields() {
    const method = document.getElementById('methodSelect').value;
    document.getElementById('card-fields').style.display = 'none';
    document.getElementById('tng-fields').style.display = 'none';

    if (method === 'Credit Card') {
        document.getElementById('card-fields').style.display = 'block';
    } else if (method === 'TNG E-Wallet') {
        document.getElementById('tng-fields').style.display = 'block';
    }
}
</script>

<?php include '../../layout/_foot.php'; ?>