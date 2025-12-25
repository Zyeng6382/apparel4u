<?php
require '../../_base.php';

auth('Admin');

/* ================= NORMAL PAGE LOAD ================= */
$_title = 'Order Details';
include '../../layout/_head.php';
include '../../layout/_shop-header.php';

/* ================= AJAX HANDLER ================= */
if (isset($_POST['ajax']) && $_POST['ajax'] === 'updateStatus') {
    header('Content-Type: application/json');

    $delivery_id = $_POST['delivery_id'] ?? null;
    $newStatus   = $_POST['status'] ?? null;

    $allowed = [
        'Preparing' => ['Shipping', 'Cancelled'],
    ];

    $stmt = $_db->prepare("SELECT status FROM delivery WHERE delivery_id=?");
    $stmt->execute([$delivery_id]);
    $current = $stmt->fetchColumn();

    if (!$current) {
        echo json_encode(['success' => false, 'error' => 'Delivery not found']);
        exit;
    }

    if (!isset($allowed[$current]) || !in_array($newStatus, $allowed[$current])) {
        echo json_encode(['success' => false, 'error' => 'Invalid status transition']);
        exit;
    }

    $upd = $_db->prepare("UPDATE delivery SET status=? WHERE delivery_id=?");
    $upd->execute([$newStatus, $delivery_id]);
    echo json_encode(['success' => true]);
    exit;
}

$order_id = $_GET['order_id'] ?? null;
if (!$order_id) die('Invalid order');

/* ================= FETCH ORDER + DELIVERY ================= */
$stmt = $_db->prepare("
    SELECT 
        o.order_id,
        o.date_time AS order_date,
        o.total_qty,
        o.total_amount,
        c.first_name,
        c.last_name,
        c.email,
        d.delivery_id,
        d.delivery_date,
        d.status AS delivery_status
    FROM `order` o
    JOIN cart ct ON o.cart_id=ct.cart_id
    JOIN customer c ON ct.customer_id=c.customer_id
    LEFT JOIN delivery d ON o.order_id=d.order_id
    WHERE o.order_id=?
");

$stmt->execute([$order_id]);
$order = $stmt->fetch();

if (!$order) die('Order not found');

/* ================= FETCH ORDER ITEMS ================= */
$itemStmt = $_db->prepare("
    SELECT 
        p.name AS product_name,
        oi.order_qty,
        p.price,

        v.sku,
        v.size,

        c.color_name,
        c.color_code,

        img.image_url,
        img.alt_text

    FROM order_item oi
    JOIN product p 
        ON oi.product_id = p.product_id

    JOIN product_variant v 
        ON oi.variant_id = v.variant_id

    LEFT JOIN product_color c 
        ON v.color_id = c.color_id

    LEFT JOIN (
        SELECT i1.*
        FROM image i1
        GROUP BY i1.product_id, i1.color_id
    ) img
        ON img.product_id = p.product_id
       AND img.color_id = v.color_id

    WHERE oi.order_id = ?
    ");

$itemStmt->execute([$order_id]);
$items = $itemStmt->fetchAll();

/* ================= STATUS RULES ================= */
$finalStatuses = ['Shipping', 'Completed', 'Cancelled'];
$nextStatus = ['Preparing' => ['Shipping', 'Cancelled']];
?>

<style>
    .detail-box {
        background: #fff;
        padding: 20px;
        border-radius: 8px;
        margin-bottom: 20px
    }

    .detail-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px
    }

    .admin-table {
        width: 100%;
        border-collapse: collapse
    }

    .admin-table th,
    .admin-table td {
        padding: 10px;
        border: 1px solid #ddd
    }

    .admin-table th {
        background: #f4f4f4
    }

    .status-preparing {
        color: #856404;
        font-weight: bold
    }

    .status-shipping {
        color: #004085;
        font-weight: bold
    }

    .status-completed {
        color: #155724;
        font-weight: bold
    }

    .status-returned {
        color: #721c24;
        font-weight: bold
    }

    .status-cancelled {
        color: #6c757d;
        font-weight: bold
    }
</style>

<div id="contentArea">
    <h2>Order Details</h2>

    <!-- ORDER INFO -->
    <div class="detail-box">
        <strong>Products Purchased</strong><br><br>
        <table class="admin-table">
            <tr>
                <th>Product</th>
                <th>Variant</th>
                <th>Qty</th>
                <th>Price (RM)</th>
                <th>Subtotal (RM)</th>
            </tr>

            <?php
            $itemsTotal = 0;
            foreach ($items as $i):
                $sub = $i->order_qty * $i->price;
                $itemsTotal += $sub;
            ?>
                <tr>
                    <td style="display:flex;align-items:center;gap:12px;">
                        <img src="<?= $i->image_url ?>"
                            alt="<?= $i->alt_text ?? $i->product_name ?>"
                            style="width:50px;height:50px;object-fit:cover;border-radius:6px;">
                        <div>
                            <strong><?= htmlspecialchars($i->product_name) ?></strong><br>
                            <small style="color:#777;">SKU: <?= $i->sku ?></small>
                        </div>
                    </td>

                    <td>
                        Size: <?= $i->size ?><br>
                        Color: <?= $i->color_name ?>
                    </td>

                    <td><?= $i->order_qty ?></td>

                    <td><?= number_format($i->price, 2) ?></td>

                    <td><?= number_format($sub, 2) ?></td>
                </tr>
            <?php endforeach; ?>

            <!-- Items total -->
            <tr>
                <th colspan="4" style="text-align:right">Items Total</th>
                <th>RM <?= number_format($itemsTotal, 2) ?></th>
            </tr>

            <!-- Delivery Fee -->
            <?php $deliveryFee = 10;
            $totalWithDelivery = $itemsTotal + $deliveryFee; ?>

            <tr>
                <th colspan="4" style="text-align:right">Delivery Fee</th>
                <th>RM <?= number_format($deliveryFee, 2) ?></th>
            </tr>

            <!-- Total including delivery -->
            <tr>
                <th colspan="4" style="text-align:right">Total (Including Delivery)</th>
                <th>RM <?= number_format($totalWithDelivery, 2) ?></th>
            </tr>

            <!-- Discount -->
            <?php $discount = $totalWithDelivery - $order->total_amount; ?>

            <tr>
                <th colspan="4" style="text-align:right">Discount</th>
                <th>RM <?= number_format($discount, 2) ?></th>
            </tr>

            <!-- Final Amount from DB -->
            <tr>
                <th colspan="4" style="text-align:right">Final Amount</th>
                <th>RM <?= number_format($order->total_amount, 2) ?></th>
            </tr>
        </table>
    </div>

    <!-- DELIVERY INFO -->
    <div class="detail-box">
        <strong>Delivery Information</strong><br><br>

        Delivery ID: <?= $order->delivery_id ?? '—' ?><br>
        Delivery Date: <?= $order->delivery_date ?? '—' ?><br>
        Status: <span id="statusBadge" class="status-<?= strtolower($order->delivery_status) ?>"><?= $order->delivery_status ?></span>

        <?php if (!in_array($order->delivery_status, $finalStatuses)): ?>
            <div style="margin-top:10px">
                <select id="statusSelect">
                    <?php foreach ($nextStatus[$order->delivery_status] ?? [] as $s): ?>
                        <option value="<?= $s ?>"><?= $s ?></option>
                    <?php endforeach; ?>
                </select>
                <button class="btn-small" onclick="updateStatus()">Update</button>
            </div>
        <?php endif; ?>

        <div id="statusMsg" style="margin-top:8px;font-size:14px"></div>
    </div>

    <a href="admin-delivery.php" class="btn-small">Back</a>
</div>

<script>
    function updateStatus() {
        const status = document.getElementById('statusSelect').value;
        const msg = document.getElementById('statusMsg');

        fetch('delivery-order-details.php?order_id=<?= $order_id ?>', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: new URLSearchParams({
                    ajax: 'updateStatus',
                    delivery_id: '<?= $order->delivery_id ?>',
                    status: status
                })
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    document.getElementById('statusBadge').innerText = status;
                    document.getElementById('statusBadge').className = 'status-' + status.toLowerCase();
                    msg.style.color = 'green';
                    msg.innerText = 'Status updated successfully';
                } else {
                    msg.style.color = 'red';
                    msg.innerText = data.error;
                }
            })
            .catch(() => {
                msg.style.color = 'red';
                msg.innerText = 'Network error';
            });
    }
</script>