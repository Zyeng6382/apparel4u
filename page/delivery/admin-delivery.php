<?php
require '../../_base.php';

auth('Admin');

$_title = 'Admin Delivery';
include '../../layout/_head.php';
include '../../layout/_shop-header.php';

/* ================= SEARCH ================= */
$search = $_GET['search'] ?? '';
$status = $_GET['status'] ?? '';

$where = [];
$params = [];

if ($search) {
    $where[] = "(
        d.delivery_id LIKE :search
        OR o.order_id LIKE :search
        OR c.first_name LIKE :search
        OR c.last_name LIKE :search
    )";
    $params[':search'] = "%$search%";
}

if ($status) {
    $where[] = "d.status = :status";
    $params[':status'] = $status;
}

$whereSQL = $where ? 'WHERE ' . implode(' AND ', $where) : '';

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
    $whereSQL
    ORDER BY d.delivery_date DESC
");

$stmt->execute($params);
$deliveries = $stmt->fetchAll();
?>

<style>
    .status-preparing {
        color: #ffc107;
        background-color: rgb(255, 253, 231);
        border-color: #ffc107;
    }

    .status-shipping {
        color: #004085;
        background-color: #cce5ff;
        border-color: #004085;
    }

    .status-completed {
        color: #28a745;
        background-color: rgb(233, 255, 233);
        border: #28a745 1px solid;
    }

    .status-cancelled {
        color: #6c757d;
        background-color: #f8fbffff;
        border-color: #6c757d;
    }

    .view-btn {
        background: #5e3f44;
        color: #fff;
        padding: 6px 12px;
        border-radius: 4px;
        text-decoration: none
    }
</style>

<div id="contentArea">
    <div class="product-controls">
        <form method="get" style="margin: 0; display:flex; gap:8px;">
            <input type="text" name="search" class="search-box" style="width: 220px;"
                placeholder="Search delivery, order or customer"
                value="<?= htmlspecialchars($search) ?>">

            <select name="status" class="search-box">
                <option value="">All Status</option>
                <?php
                $statuses = ['Preparing', 'Shipping', 'Completed', 'Cancelled'];
                foreach ($statuses as $s):
                ?>
                    <option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>>
                        <?= $s ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <button type="submit" class="btn-small">Filter</button>
        </form>
    </div>

    <div class="product-table">
        <table>
            <thead>
                <tr>
                    <th>Delivery ID</th>
                    <th>Order ID</th>
                    <th>Customer</th>
                    <th>Delivery Date</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($deliveries): foreach ($deliveries as $d): ?>
                        <tr>
                            <td><?= htmlspecialchars($d->delivery_id) ?></td>
                            <td><?= htmlspecialchars($d->order_id ?? '—') ?></td>
                            <td><?= htmlspecialchars(trim(($d->first_name ?? '') . ' ' . ($d->last_name ?? ''))) ?: '—' ?></td>
                            <td><?= htmlspecialchars($d->delivery_date ?? '—') ?></td>
                            <td>
                                <?php $rowStatus = strtolower(trim($d->status)); ?>
                                <span class="status-tag status-<?= $rowStatus ?>">
                                    <?= htmlspecialchars($d->status) ?>
                                </span>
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
            </tbody>
        </table>
        <div class="pagination-wrapper">
            <div id="paginationContainer" class="pagination-container"></div>
            <div class="rows-per-page">
                <select id="rowsPerPage" class="table-select">
                    <option value="10">10 / page</option>
                    <option value="20">20 / page</option>
                    <option value="50">50 / page</option>
                    <option value="100">100 / page</option>
                </select>
            </div>
        </div>
    </div>
</div>

<script src="/Apparel4U/js/common.js"></script>
<script src="/Apparel4U/js/delivery.js"></script>