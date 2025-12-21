<?php
session_start();

$currentPage = 'customer-delivery';
$_title = 'My Orders & Deliveries';

include '../../_base.php';
include '../../layout/_head.php';
include '../../layout/_shop-header.php';

/* ===== TEMP CUSTOMER ===== */
$customerId = 'CUS-001';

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
    /* ===== PROFILE STYLE TABS ===== */
    .shop-wrapper {
        width: 100%;
    }

    .profile-tabs {
        display: flex;
        gap: 30px;
        margin-bottom: 25px;
        border-bottom: 1px solid #eee;
    }

    .profile-tab {
        background: none;
        border: none;
        padding: 10px 0;
        font-size: 15px;
        font-weight: 600;
        color: #777;
        cursor: pointer;
        position: relative;
    }

    .profile-tab.active {
        color: #5e3f44;
    }

    .profile-tab.active::after {
        content: '';
        position: absolute;
        bottom: -1px;
        left: 0;
        width: 100%;
        height: 3px;
        background: #5e3f44;
        border-radius: 3px 3px 0 0;
    }

    /* ===== DELIVERY CARD ===== */
    .status-badge {
        padding: 6px 14px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
    }

    .status-Preparing {
        background: #fff3cd;
        color: #856404;
    }

    .status-Shipping {
        background: #cce5ff;
        color: #004085;
    }

    .status-Completed {
        background: #d4edda;
        color: #155724;
    }

    .status-Cancelled {
        background: #f8f9fa;
        color: #6c757d;
    }

    .empty {
        background: #fff;
        padding: 40px;
        border-radius: 14px;
        text-align: center;
        color: #777;
    }

    /* ===== ACTION BUTTON ALIGNMENT ===== */
    .card-actions {
        display: flex;
        justify-content: flex-end;
        margin-top: 15px;
    }
</style>

<div class="shop-wrapper" style="background-color:#fafafa;">
    <div class="profile-layout">
        <!-- MAIN CONTENT -->
        <main class="profile-content">

            <section class="content-section">
                <h2 class="section-title">My Orders & Deliveries</h2>
                <p style="color:#777;font-size:14px;">
                    Track delivery status and manage your orders
                </p>
            </section>

            <!-- PROFILE STYLE TABS -->
            <div class="profile-tabs">
                <button class="profile-tab active" onclick="switchTab('upcoming', this)">
                    Upcoming Orders
                </button>
                <button class="profile-tab" onclick="switchTab('history', this)">
                    Order History
                </button>
            </div>

            <!-- UPCOMING -->
            <div id="upcoming-tab">
                <div id="upcoming-empty" class="empty" style="display:none;">
                    <h3>No Upcoming Deliveries 🚚</h3>
                    <p>You have no deliveries in progress.</p>
                </div>
            </div>

            <!-- HISTORY -->
            <div id="history-tab" style="display:none;">
                <div id="history-empty" class="empty" style="display:none;">
                    <h3>No Order History 📦</h3>
                    <p>You have no completed or cancelled orders.</p>
                </div>
            </div>

            <?php foreach ($deliveries as $d): ?>
                <section class="content-section"
                    id="card-<?= $d->delivery_id ?>"
                    data-status="<?= $d->status ?>">

                    <div class="profile-card">

                        <div class="card-header">
                            <div>
                                <strong>#<?= $d->order_id ?></strong><br>
                                <span style="font-size:13px;color:#777;">
                                    Delivery Date: <?= $d->delivery_date ?>
                                </span>
                            </div>

                            <span class="status-badge status-<?= $d->status ?>">
                                <?= $d->status ?>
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
                                    <td><?= $item->name ?></td>
                                    <td><?= $item->order_qty ?></td>
                                    <td>RM <?= number_format($item->price, 2) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </table>

                        <div style="text-align:right;margin-top:10px;font-weight:600;">
                            Total: RM <?= number_format($d->total_amount, 2) ?>
                        </div>

                        <div class="card-actions">
                            <?php if ($d->status === 'Preparing'): ?>
                                <button class="btn-cancel"
                                    onclick="cancelDelivery('<?= $d->delivery_id ?>')">
                                    Cancel Order
                                </button>
                            <?php endif; ?>

                            <?php if ($d->status === 'Shipping'): ?>
                                <button class="btn btn-success"
                                    onclick="completeDelivery('<?= $d->delivery_id ?>')">
                                    Order Received
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </section>
            <?php endforeach; ?>


        </main>
    </div>
</div>
<?php include '../../layout/_foot.php'; ?>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('[data-status]').forEach(card => {
            const status = card.dataset.status;
            const target = (status === 'Completed' || status === 'Cancelled') ?
                'history-tab' :
                'upcoming-tab';

            document.getElementById(target).appendChild(card);
        });

        updateEmpty();
    });

    function switchTab(tab, btn) {
        document.getElementById('upcoming-tab').style.display =
            tab === 'upcoming' ? 'block' : 'none';

        document.getElementById('history-tab').style.display =
            tab === 'history' ? 'block' : 'none';

        document.querySelectorAll('.profile-tab')
            .forEach(b => b.classList.remove('active'));

        btn.classList.add('active');
    }

    function updateEmpty() {
        document.getElementById('upcoming-empty').style.display =
            document.getElementById('upcoming-tab').querySelector('.content-section') ?
            'none' : 'block';

        document.getElementById('history-empty').style.display =
            document.getElementById('history-tab').querySelector('.content-section') ?
            'none' : 'block';
    }

    function cancelDelivery(id) {
        if (!confirm('Cancel this order?')) return;
        sendAction(id, 'cancel', 'Cancelled');
    }

    function completeDelivery(id) {
        if (!confirm('Confirm order received?')) return;
        sendAction(id, 'complete', 'Completed');
    }

    function sendAction(id, action, newStatus) {
        fetch('customer-update-delivery-status.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: `delivery_id=${id}&action=${action}`
            })
            .then(r => r.json())
            .then(d => {
                if (d.success) {
                    const card = document.getElementById('card-' + id);
                    card.dataset.status = newStatus;
                    card.querySelector('.status-badge').textContent = newStatus;
                    card.querySelector('.status-badge').className =
                        'status-badge status-' + newStatus;

                    document.getElementById('history-tab').appendChild(card);
                    updateEmpty();
                }
                alert(d.message);
            })
            .catch(() => alert('Network error'));
    }
</script>