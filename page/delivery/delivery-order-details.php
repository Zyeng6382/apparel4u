<?php
session_start();
require '../../_base.php';

/* ================= AJAX HANDLER ================= */
if (isset($_POST['ajax']) && $_POST['ajax'] === 'updateStatus') {
    header('Content-Type: application/json');

    if (!isset($_SESSION['admin_id'])) {
        echo json_encode(['success' => false, 'error' => 'Unauthorized']);
        exit;
    }

    $delivery_id = $_POST['delivery_id'] ?? null;
    $newStatus   = $_POST['status'] ?? null;

    $allowed = [
        'Preparing' => ['Shipping', 'Cancelled'],
        'Shipping'  => ['Completed', 'Returned']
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

/* ================= NORMAL PAGE LOAD ================= */
$currentPage = 'admin-orders';
$_title = 'Order Details | Apparel4U';
include '../../layout/_head.php';

if (!isset($_SESSION['admin_id'])) header("Location: ../login.php");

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
    SELECT p.name, oi.order_qty, p.price
    FROM order_item oi
    JOIN product p ON oi.product_id=p.product_id
    WHERE oi.order_id=?
");
$itemStmt->execute([$order_id]);
$items = $itemStmt->fetchAll();

/* ================= STATUS RULES ================= */
$finalStatuses = ['Completed', 'Returned', 'Cancelled'];
$nextStatus = ['Preparing' => ['Shipping', 'Cancelled'], 'Shipping' => ['Completed', 'Returned']];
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

<div class="main">
    <?php include '../../layout/_admin-header.php'; ?>

    <div id="contentArea">
        <h2>Order Details</h2>

        <!-- ORDER INFO -->
        <div class="detail-box">
            <div class="detail-grid">
                <div>
                    <strong>Order ID:</strong> <?= $order->order_id ?><br>
                    <strong>Date:</strong> <?= $order->order_date ?><br>
                    <strong>Total Items:</strong> <?= $order->total_qty ?>
                </div>
                <div>
                    <strong>Customer:</strong> <?= htmlspecialchars($order->first_name . ' ' . $order->last_name) ?><br>
                    <strong>Email:</strong> <?= htmlspecialchars($order->email) ?>
                </div>
            </div>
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

        <!-- PRODUCT LIST -->
        <div class="detail-box">
            <strong>Products Purchased</strong><br><br>
            <table class="admin-table">
                <tr>
                    <th>Product</th>
                    <th>Qty</th>
                    <th>Price (RM)</th>
                    <th>Subtotal (RM)</th>
                </tr>
                <?php $total = 0;
                foreach ($items as $i): $sub = $i->order_qty * $i->price;
                    $total += $sub; ?>
                    <tr>
                        <td><?= htmlspecialchars($i->name) ?></td>
                        <td><?= $i->order_qty ?></td>
                        <td><?= number_format($i->price, 2) ?></td>
                        <td><?= number_format($sub, 2) ?></td>
                    </tr>
                <?php endforeach; ?>
                <tr>
                    <th colspan="3" style="text-align:right">Total</th>
                    <th>RM <?= number_format($total, 2) ?></th>
                </tr>
            </table>
        </div>

        <a href="admin-delivery.php" class="btn-small">Back</a>
    </div>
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

<?php include '../../layout/_foot.php'; ?>