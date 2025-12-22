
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

<?php include '../../layout/_foot.php'; ?>