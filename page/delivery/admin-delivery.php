<?php
$currentPage = 'admin-delivery';
$_title = 'Admin Delivery';
require '../../_base.php';
include '../../layout/_head.php';

/* ================= SEARCH ================= */
$search = $_GET['search'] ?? '';

if ($search) {
    $stmt = $_db->prepare("
        SELECT 
            d.delivery_id,
            d.delivery_date,
            d.status,
            o.order_id,
            c.first_name,
            c.last_name
        FROM delivery d
        LEFT JOIN `order` o ON d.order_id = o.order_id
        LEFT JOIN cart ct ON o.cart_id = ct.cart_id
        LEFT JOIN customer c ON ct.customer_id = c.customer_id
        WHERE 
            d.delivery_id LIKE :s
            OR o.order_id LIKE :s
            OR c.first_name LIKE :s
            OR c.last_name LIKE :s
        ORDER BY d.delivery_date DESC
    ");
    $stmt->execute([':s' => "%$search%"]);
    $deliveries = $stmt->fetchAll();
} else {
    $deliveries = $_db->query("
        SELECT 
            d.delivery_id,
            d.delivery_date,
            d.status,
            o.order_id,
            c.first_name,
            c.last_name
        FROM delivery d
        LEFT JOIN `order` o ON d.order_id = o.order_id
        LEFT JOIN cart ct ON o.cart_id = ct.cart_id
        LEFT JOIN customer c ON ct.customer_id = c.customer_id
        ORDER BY d.delivery_date DESC
    ")->fetchAll();
}
?>

<style>
    .admin-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 20px;
        background: #fff
    }

    .admin-table th,
    .admin-table td {
        border: 1px solid #ddd;
        padding: 12px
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

    .status-cancelled {
        color: #6c757d;
        font-weight: bold
    }

    .view-btn {
        background: #5e3f44;
        color: #fff;
        padding: 6px 12px;
        border-radius: 4px;
        text-decoration: none
    }
</style>

<div class="main">
    <?php include '../../layout/_admin-header.php'; ?>

    <div id="contentArea">
        <h2>Delivery Management</h2>

        <form method="get">
            <input type="text" name="search" class="search-box"
                placeholder="Search delivery, order or customer"
                value="<?= htmlspecialchars($search) ?>">
            <button type="submit" class="btn-small">Search</button>
        </form>

        <table class="admin-table">
            <tr>
                <th>Delivery ID</th>
                <th>Order ID</th>
                <th>Customer</th>
                <th>Delivery Date</th>
                <th>Status</th>
                <th>Action</th>
            </tr>

            <?php if ($deliveries): foreach ($deliveries as $d): ?>
                    <tr>
                        <td><?= htmlspecialchars($d->delivery_id) ?></td>
                        <td><?= htmlspecialchars($d->order_id ?? '—') ?></td>
                        <td><?= htmlspecialchars(trim(($d->first_name ?? '') . ' ' . ($d->last_name ?? ''))) ?: '—' ?></td>
                        <td><?= htmlspecialchars($d->delivery_date ?? '—') ?></td>

                        <?php $status = strtolower(trim($d->status)); ?>
                        <td class="status-<?= $status ?>">
                            <?= htmlspecialchars($d->status) ?>
                        </td>

                        <td>
                            <?php if ($d->order_id): ?>
                                <a href="delivery-order-details.php?order_id=<?= $d->order_id ?>"
                                    class="view-btn">View</a>
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach;
            else: ?>
                <tr>
                    <td colspan="6" style="text-align:center;color:#777">
                        No deliveries found
                    </td>
                </tr>
            <?php endif; ?>
        </table>
    </div>
</div>