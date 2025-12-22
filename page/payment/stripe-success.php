<?php
// page/member/stripe_success.php
require '../../_base.php';

auth('Customer');

// 1. CHECK SESSION ID
if (!isset($_GET['session_id'])) {
    redirect("/Apparel4U/index.php");
    exit();
}

// 1. Generate New ID
function generate_next_id($pdo, $prefix, $table, $column)
{
    $stmt = $pdo->prepare("SELECT $column FROM `$table` 
                           WHERE $column REGEXP ? 
                           ORDER BY LENGTH($column) DESC, $column DESC 
                           LIMIT 1");

    $pattern = "^" . $prefix . "-[0-9]+$";
    $stmt->execute([$pattern]);

    $last_id = $stmt->fetchColumn();

    if ($last_id) {
        $num = intval(substr($last_id, strlen($prefix) + 1));
        $new_num = $num + 1;
    } else {
        $new_num = 1;
    }
    return sprintf("%s-%03d", $prefix, $new_num);
}

// 2. Variable
$purchased_keys_arr = explode(',', $keys_str);
$current_user_id    = $_SESSION['customer_id'] ?? 'CUS-022';
$payment_method     = "Credit Card (Stripe)";
$current_date       = date("d M Y, h:i A");

$order_id   = generate_next_id($_db, 'ORD', 'order', 'order_id');
$pay_id     = generate_next_id($_db, 'PAY', 'payment', 'payment_id');
$del_id     = generate_next_id($_db, 'DEL', 'delivery', 'delivery_id');
$inv_id     = generate_next_id($_db, 'INV', 'e_invoice', 'invoice_id');

// 3. Calculate Amount
$total_amount = 0;
$total_qty = 0;

foreach ($purchased_keys_arr as $key) {
    if (isset($_SESSION['cart'][$key])) {
        $item = $_SESSION['cart'][$key];
        $total_amount += ($item['price'] * $item['qty']);
        $total_qty += $item['qty'];
    }
}
$final_total = ($total_amount + 10) - $discount;
$final_total = ($total_amount + 10) - $discount;

$order_id = 'ORD-' . strtoupper(uniqid());
$current_date = date("d M Y, h:i A");
$user_id = $_user['id'];

// A. Insert Order
// Note: You need to implement your SQL INSERTs here similar to how your system handles logic.
// Based on your previous DB dump, assuming you have logic to insert into `order`, `order_item`, `payment`, `delivery`.

// Mocking the DB Insert for this example (You should use your actual Insert SQL here)
/*
$stmt = $_db->prepare("INSERT INTO `order` ...");
$stmt->execute([...]);
*/

// 5. CLEAR CART
if (isset($_SESSION['cart']) && !empty($_SESSION['cart'])) {
    foreach ($purchased_keys_arr as $keyToDelete) {
        if (isset($_SESSION['cart'][$keyToDelete])) {
            unset($_SESSION['cart'][$keyToDelete]);
        }
    }
}

$_title = 'Payment Successful';
include '../../layout/_head.php';
include '../../layout/_shop-header.php';
?>

<div class="receipt-wrapper">
    <div id="receipt-content" style="background: white; width: 100%; max-width: 500px; padding: 40px; border-radius: 8px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); text-align: center; margin: 0 auto 30px auto;">

        <i class="fa-regular fa-circle-check" style="font-size: 60px; color: #6772e5; margin-bottom: 20px;"></i>

        <h2 style="font-family: 'Playfair Display', serif; color: #5e3f44; margin: 0 0 10px 0;">Payment Successful</h2>
        <p style="color: #777; margin-bottom: 30px;">Paid via Stripe Secure Checkout</p>

        <div class="receipt-details" style="text-align: left; background: #fafafa; padding: 20px; border-radius: 6px; border: 1px dashed #ddd;">
            <div style="display: flex; justify-content: space-between; margin-bottom: 10px; font-size: 14px;">
                <span style="color: #666;">Order ID:</span>
                <strong style="color: #333;"><?php echo $order_id; ?></strong>
            </div>
            <div style="display: flex; justify-content: space-between; margin-bottom: 10px; font-size: 14px;">
                <span style="color: #666;">Date:</span>
                <span style="color: #333;"><?php echo $current_date; ?></span>
            </div>
            <div style="display: flex; justify-content: space-between; margin-bottom: 10px; font-size: 14px;">
                <span style="color: #666;">Customer:</span>
                <span style="color: #333;"><?php echo htmlspecialchars($fullname); ?></span>
            </div>
            <div style="display: flex; justify-content: space-between; margin-bottom: 10px; font-size: 14px;">
                <span style="color: #666;">Payment Method:</span>
                <span style="color: #333;">Stripe (Credit Card)</span>
            </div>

            <hr style="border:0; border-top:1px dashed #ccc; margin: 15px 0;">

            <div style="display: flex; justify-content: space-between; font-size: 18px; font-weight: bold; color: #5e3f44;">
                <span>Total Paid:</span>
                <span>RM <?php echo number_format($final_total, 2); ?></span>
            </div>
        </div>

        <p style="font-size: 13px; color: #999; margin-top: 30px; margin-bottom: 5px;">
            Your parcel(s) will be sent to:
        </p>
        <p style="font-size: 14px; color: #333; font-weight: 500; margin: 0; padding: 0 20px; line-height: 1.5;">
            <?php echo nl2br(htmlspecialchars($address)); ?>
        </p>
    </div>

    <div style="text-align: center;">
        <button id="downloadPdfBtn" class="action-btn btn-dark" data-filename="Receipt_<?php echo $order_id; ?>.pdf">
            <i class="fa-solid fa-file-pdf"></i> Download Receipt
        </button>
        <a href="/Apparel4U/index.php" class="action-btn btn-theme">Continue Shopping</a>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>

<?php include '../../layout/_foot.php'; ?>