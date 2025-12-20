<?php
session_start();

$currentPage = 'customer-delivery';
$_title = 'My Deliveries';
include '../../_base.php';
include '../../layout/_head.php';

// --- TEMP: HARDCODE CUSTOMER (FOR TESTING ONLY) ---
$customerId = 'CUS-001'; // must exist in cart.customer_id

/* ================= MODEL ================= */

$stmt = $_db->prepare("
    SELECT d.delivery_id, d.delivery_date, d.status,
           o.order_id, o.total_amount
    FROM delivery d
    INNER JOIN `order` o ON d.order_id = o.order_id
    INNER JOIN cart c ON o.cart_id = c.cart_id
    WHERE c.customer_id = ?
    ORDER BY d.delivery_date ASC
    ");
// AND d.status IN ('Preparing','Shipping')

$stmt->execute([$customerId]);
$deliveries = $stmt->fetchAll();

/* ===== N+1 FIX ===== */
$orderItems = [];

if ($deliveries) {
    $orderIds = array_column($deliveries, 'order_id');
    $placeholders = implode(',', array_fill(0, count($orderIds), '?'));

    $itemStmt = $_db->prepare("
        SELECT oi.order_id, p.name, oi.order_qty, p.price
        FROM order_item oi
        JOIN product p ON oi.product_id = p.product_id
        WHERE oi.order_id IN ($placeholders)
    ");
    $itemStmt->execute($orderIds);

    foreach ($itemStmt as $item) {
        $orderItems[$item->order_id][] = $item;
    }
}
?>

<style>
    body {
        background: #f5f7fb;
        font-family: Arial, sans-serif;
    }

    .container {
        max-width: 1100px;
        margin: 40px auto;
    }

    h1 {
        margin-bottom: 25px;
        color: #333;
    }

    .card {
        background: #fff;
        border-radius: 14px;
        padding: 22px 26px;
        margin-bottom: 28px;
        box-shadow: 0 10px 25px rgba(0, 0, 0, .08);
        transition: .25s;
    }

    .card:hover {
        transform: translateY(-3px);
        box-shadow: 0 14px 32px rgba(0, 0, 0, .12);
    }

    .header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 20px;
    }

    .header strong {
        font-size: 18px;
        color: #222;
    }

    .info {
        line-height: 1.6;
        font-size: 14px;
        color: #555;
    }

    .badge {
        padding: 7px 18px;
        border-radius: 30px;
        font-size: 13px;
        font-weight: 600;
        white-space: nowrap;
    }

    /* STATUS COLORS */
    .badge[data-status="Preparing"] {
        background: #fff3cd;
        color: #856404;
    }

    .badge[data-status="Shipping"] {
        background: #cce5ff;
        color: #004085;
    }

    /* TABLE */
    .table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 18px;
        font-size: 14px;
    }

    .table th {
        background: #f8f9fb;
        padding: 12px 10px;
        text-align: left;
        font-weight: 600;
        color: #444;
        border-bottom: 1px solid #e0e0e0;
    }

    .table td {
        padding: 12px 10px;
        border-bottom: 1px solid #eee;
        color: #555;
    }

    .table tr:last-child td {
        border-bottom: none;
    }

    /* EMPTY STATE */
    .empty {
        background: #fff;
        padding: 40px;
        border-radius: 14px;
        text-align: center;
        color: #777;
        box-shadow: 0 10px 25px rgba(0, 0, 0, .08);
    }
</style>

<div class="container">
    <h1>My Upcoming Deliveries</h1>

    <?php if (!$deliveries): ?>
        <div class="empty">
            <h3>No Upcoming Deliveries 🚚</h3>
            <p>Your orders are all up to date.</p>
        </div>
    <?php endif; ?>

    <?php foreach ($deliveries as $d): ?>
        <div class="card">
            <div class="header">
                <div class="info">
                    <strong>Delivery #<?= htmlspecialchars($d->delivery_id) ?></strong><br>
                    Order ID: <?= htmlspecialchars($d->order_id) ?><br>
                    Delivery Date: <?= htmlspecialchars($d->delivery_date) ?><br>
                    Total: RM <?= number_format($d->total_amount, 2) ?>
                </div>

                <span class="badge" data-status="<?= htmlspecialchars($d->status) ?>">
                    <?= htmlspecialchars($d->status) ?>
                </span>
            </div>

            <table class="table">
                <tr>
                    <th>Product</th>
                    <th>Qty</th>
                    <th>Price</th>
                </tr>

                <?php foreach ($orderItems[$d->order_id] ?? [] as $item): ?>
                    <tr>
                        <td><?= htmlspecialchars($item->name) ?></td>
                        <td><?= $item->order_qty ?></td>
                        <td>RM <?= number_format($item->price, 2) ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    <?php endforeach; ?>
</div>

<?php include '../../layout/_foot.php'; ?>