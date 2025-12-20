<?php
include '../../_base.php';

// --- HELPER FUNCTION: AUTO GENERATE NEXT ID (e.g., ORD-013) ---
function generate_next_id($pdo, $prefix, $table, $column)
{
    // 查找当前最大的 ID (例如 ORD-012)
    $stmt = $pdo->prepare("SELECT $column FROM `$table` WHERE $column LIKE ? ORDER BY LENGTH($column) DESC, $column DESC LIMIT 1");
    $stmt->execute(["$prefix-%"]);
    $last_id = $stmt->fetchColumn();

    if ($last_id) {
        // 提取数字部分 (ORD-012 -> 12)
        $num = intval(substr($last_id, 4));
        $new_num = $num + 1;
    } else {
        $new_num = 1;
    }

    // 格式化为 ORD-001, ORD-013 这种格式 (补零)
    return sprintf("%s-%03d", $prefix, $new_num);
}

// 1. VALIDATE REQUEST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: dashboard.php");
    exit();
}

// 2. GET POST DATA
$fullname       = $_POST['fullname'] ?? 'Customer';
$address        = $_POST['address'] ?? 'Self Collect';
$payment_method = $_POST['payment_method'] ?? 'COD';
// 注意：为了安全，真实金额应该在后端根据 Session 重新计算，这里为了演示暂时信任前端传值或你可自行添加重算逻辑
$final_total    = floatval($_POST['final_total'] ?? 0);
$discount       = floatval($_POST['discount_amount'] ?? 0);

// Get items
$purchased_keys_str = $_POST['purchased_keys'] ?? '';
$purchased_keys_arr = explode(',', $purchased_keys_str);

// 3. DATABASE INSERTION (TRANSACTION)
$current_user_id = 'CUS-025'; // 这里的用户 ID 应该跟 checkout.php 一致

try {
    $_db->beginTransaction();

    // A. 获取或创建用户的 Cart ID (数据库要求 Order 必须关联 Cart ID)
    $stmt = $_db->prepare("SELECT cart_id FROM cart WHERE customer_id = ?");
    $stmt->execute([$current_user_id]);
    $cart_id = $stmt->fetchColumn();

    if (!$cart_id) {
        // 如果该用户还没有数据库 Cart 记录，创建一个
        $cart_id = generate_next_id($_db, 'CRT', 'cart', 'cart_id');
        $stmt = $_db->prepare("INSERT INTO cart (cart_id, customer_id) VALUES (?, ?)");
        $stmt->execute([$cart_id, $current_user_id]);
    }

    // B. 生成所有需要的 ID
    $order_id   = generate_next_id($_db, 'ORD', 'order', 'order_id');
    $pay_id     = generate_next_id($_db, 'PAY', 'payment', 'payment_id');
    $del_id     = generate_next_id($_db, 'DEL', 'delivery', 'delivery_id');
    $inv_id     = generate_next_id($_db, 'INV', 'e_invoice', 'invoice_id');

    // 假设 Admin ID (用于 Delivery 表)，默认取第一个或指定一个
    $admin_id   = 'ADMN-01';

    // C. 插入 ORDER 表
    // Calculate total quantity from session
    $total_qty_count = 0;
    if (isset($_SESSION['cart'])) {
        foreach ($purchased_keys_arr as $k) {
            if (isset($_SESSION['cart'][$k])) {
                $total_qty_count += $_SESSION['cart'][$k]['qty'];
            }
        }
    }

    $date_now = date('Y-m-d H:i:s');
    $stmt = $_db->prepare("INSERT INTO `order` (order_id, date_time, total_qty, total_amount, cart_id) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$order_id, $date_now, $total_qty_count, $final_total, $cart_id]);

    // D. 插入 ORDER_ITEM 表
    if (isset($_SESSION['cart'])) {
        $stmt_item = $_db->prepare("INSERT INTO order_item (order_id, product_id, order_qty) VALUES (?, ?, ?)");

        foreach ($purchased_keys_arr as $k) {
            if (isset($_SESSION['cart'][$k])) {
                $item = $_SESSION['cart'][$k];
                $pid  = $item['product_id'];
                $qty  = $item['qty'];

                $stmt_item->execute([$order_id, $pid, $qty]);
            }
        }
    }

    // E. 插入 PAYMENT 表
    $pay_status = ($payment_method == 'COD') ? 'Unsuccessful' : 'Successful'; // COD 通常在送达时才算 Success，或者你可以先设为 Successful
    if ($payment_method == 'COD') $pay_status = 'Successful'; // 为了演示方便，假设 COD 下单即视为流程成功

    // Mapping payment method name to DB enum/varchar
    $method_map = [
        'TNG' => 'TNG E-Wallet',
        'STRIPE' => 'Credit Card',
        'COD' => 'Cash On Delivery' // 注意检查数据库字段长度是否够 18
    ];
    $db_method = $method_map[$payment_method] ?? 'Credit Card';

    $stmt = $_db->prepare("INSERT INTO payment (payment_id, method, status, order_id) VALUES (?, ?, ?, ?)");
    $stmt->execute([$pay_id, $db_method, $pay_status, $order_id]);

    // F. 插入 DELIVERY 表
    $del_date = date('Y-m-d', strtotime('+3 days')); // 预计3天后发货
    $stmt = $_db->prepare("INSERT INTO delivery (delivery_id, delivery_date, status, admin_id, order_id) VALUES (?, ?, 'Preparing', ?, ?)");
    $stmt->execute([$del_id, $del_date, $admin_id, $order_id]);

    // G. 插入 E_INVOICE 表
    // 这里的 Invoice URL 暂时存一个假的路径，或者指向生成 PDF 的脚本
    $inv_url = "image/invoice/" . $inv_id . ".pdf";
    $stmt = $_db->prepare("INSERT INTO e_invoice (invoice_id, balance, invoice_url, payment_id) VALUES (?, ?, ?, ?)");
    $stmt->execute([$inv_id, $final_total, $inv_url, $pay_id]);

    // save_pdf.php

    $_db->commit();
} catch (Exception $e) {
    $_db->rollBack();
    die("Error creating order: " . $e->getMessage());
}

// 4. CLEAR PURCHASED ITEMS FROM SESSION
if (isset($_SESSION['cart']) && !empty($_SESSION['cart'])) {
    foreach ($purchased_keys_arr as $keyToDelete) {
        if (isset($_SESSION['cart'][$keyToDelete])) {
            unset($_SESSION['cart'][$keyToDelete]);
        }
    }
}

// Formatting for display
$current_date_display = date("d M Y, h:i A");

$_title = 'Order Confirmed | Apparel4U';
include '../../layout/_shop-header.php';
?>

<link rel="stylesheet" href="../../css/shop.css">

<div class="receipt-wrapper">

    <div id="receipt-content" style="background: white; width: 100%; max-width: 500px; padding: 40px; border-radius: 8px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); text-align: center; margin: 0 auto 30px auto;">

        <i class="fa-regular fa-circle-check" style="font-size: 60px; color: #28a745; margin-bottom: 20px;"></i>

        <h2 style="font-family: 'Playfair Display', serif; color: #5e3f44; margin: 0 0 10px 0;">Payment Successful</h2>
        <p style="color: #777; margin-bottom: 30px;">Thank you for your purchase!</p>

        <div class="receipt-details" style="text-align: left; background: #fafafa; padding: 20px; border-radius: 6px; border: 1px dashed #ddd;">

            <div style="display: flex; justify-content: space-between; margin-bottom: 10px; font-size: 14px;">
                <span style="color: #666;">Order ID:</span>
                <strong style="color: #333;"><?php echo $order_id; ?></strong>
            </div>
            <div style="display: flex; justify-content: space-between; margin-bottom: 10px; font-size: 14px;">
                <span style="color: #666;">Invoice ID:</span>
                <strong style="color: #333;"><?php echo $inv_id; ?></strong>
            </div>

            <div style="display: flex; justify-content: space-between; margin-bottom: 10px; font-size: 14px;">
                <span style="color: #666;">Date:</span>
                <span style="color: #333;"><?php echo $current_date_display; ?></span>
            </div>

            <div style="display: flex; justify-content: space-between; margin-bottom: 10px; font-size: 14px;">
                <span style="color: #666;">Customer:</span>
                <span style="color: #333;"><?php echo htmlspecialchars($fullname); ?></span>
            </div>

            <div style="display: flex; justify-content: space-between; margin-bottom: 10px; font-size: 14px;">
                <span style="color: #666;">Payment Method:</span>
                <span style="color: #333;"><?php echo htmlspecialchars($db_method); ?></span>
            </div>

            <hr style="border:0; border-top:1px dashed #ccc; margin: 15px 0;">

            <?php if ($discount > 0): ?>
                <div style="display: flex; justify-content: space-between; margin-bottom: 10px; font-size: 14px; color: #28a745;">
                    <span>Discount:</span>
                    <span>- RM <?php echo number_format($discount, 2); ?></span>
                </div>
            <?php endif; ?>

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
        <div id="receipt-content">
        </div>
        <button id="downloadPdfBtn" class="action-btn btn-dark"
            data-filename="Apparel4U_<?php echo $inv_id; ?>.pdf">
            <i class="fa-solid fa-file-pdf"></i> Download Receipt
        </button>

        <a href="../../page/member/profile.php#orders" class="action-btn btn-theme">
            View Order History
        </a>
    </div>

</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>


<script>
    document.addEventListener('DOMContentLoaded', function() {

        const btn = document.getElementById('downloadPdfBtn');

        // 检查按钮是否存在
        if (!btn) {
            console.error("错误：找不到 ID 为 'downloadPdfBtn' 的按钮");
            return;
        }

        btn.addEventListener('click', function() {
            // 步骤 1：测试点击
            // alert("1. 按钮被点击了！正在检查配置..."); 

            // 步骤 2：检查库是否加载
            if (typeof html2pdf === 'undefined') {
                alert("错误：html2pdf 库没有加载成功，请检查网络或 script 标签。");
                return;
            }

            // 步骤 3：检查内容区域
            const element = document.getElementById('receipt-content');
            if (!element) {
                alert("错误：找不到 <div id='receipt-content'>。请把你想要打印的 Invoice 内容包在这个 ID 里。");
                return;
            }

            // 步骤 4：一切正常，开始生成
            const filename = this.getAttribute('data-filename') || 'invoice.pdf';

            const opt = {
                margin: 0.5,
                filename: filename,
                image: {
                    type: 'jpeg',
                    quality: 0.98
                },
                html2canvas: {
                    scale: 2
                },
                jsPDF: {
                    unit: 'in',
                    format: 'letter',
                    orientation: 'portrait'
                }
            };

            // 开始生成 PDF
            html2pdf().set(opt).from(element).outputPdf('blob').then(function(pdfBlob) {

                    // 上传到服务器
                    const formData = new FormData();
                    formData.append('pdf_file', pdfBlob);
                    formData.append('filename', filename);

                    fetch('/Apparel4U/save_pdf.php', {
                            method: 'POST',
                            body: formData
                        })
                        .then(response => response.text())
                        .then(result => console.log('Server Save:', result))
                        .catch(err => console.error('Upload Error:', err));

                    // 下载给用户
                    html2pdf().set(opt).from(element).save();
                })
                .catch(err => {
                    alert("生成 PDF 时出错：" + err);
                });
        });
        // 生成 PDF Blob
        html2pdf().set(opt).from(element).outputPdf('blob').then(function(pdfBlob) {

            var formData = new FormData();
            formData.append('pdf_file', pdfBlob);
            formData.append('filename', filename);

            // 【重要修改】这里手动加上 /Apparel4U/ 前缀，确保一定能找到文件
            fetch('/Apparel4U/save_pdf.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => {
                    if (!response.ok) {
                        throw new Error("HTTP error " + response.status); // 比如 404 就是找不到文件
                    }
                    return response.text();
                })
                .then(result => {
                    console.log('Server response:', result); // 按 F12 在 Console 看这里显示什么

                    // 如果返回的内容包含 Success，说明成功了
                    if (result.includes("Success")) {
                        // alert("Debug: 保存成功！路径正确。"); 
                    } else {
                        alert("Debug: 保存失败。服务器说：" + result);
                    }
                })
                .catch(error => {
                    alert("路径错误！找不到 save_pdf.php。请检查文件名和位置。\nError: " + error);
                });

            // 触发下载
            html2pdf().set(opt).from(element).save();
        });

    });
</script>
<?php include '../../layout/_foot.php'; ?>