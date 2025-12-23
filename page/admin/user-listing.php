<?php
require '../../_base.php';
auth('Admin');

$_title = 'User Listing';
include '../../layout/_head.php';
include '../../layout/_shop-header.php';


// Search logic
$search = $_GET['search'] ?? '';
$tab = $_GET['tab'] ?? 'member';

if ($tab === 'admin') {
    if ($search) {
        $stmt = $_db->prepare("
            SELECT * FROM admin
            WHERE first_name LIKE :s
               OR last_name LIKE :s
               OR email LIKE :s
            ORDER BY admin_id ASC
        ");
        $stmt->execute([':s' => "%$search%"]);
        $admins = $stmt->fetchAll();
    } else {
        $admins = $_db->query("SELECT * FROM admin ORDER BY admin_id ASC")->fetchAll();
    }
} else {
    if ($search) {
        $stmt = $_db->prepare("
            SELECT * FROM customer
            WHERE first_name LIKE :s
               OR last_name LIKE :s
               OR email LIKE :s
            ORDER BY customer_id ASC
        ");
        $stmt->execute([':s' => "%$search%"]);
        $members = $stmt->fetchAll();
    } else {
        $members = $_db->query("SELECT * FROM customer ORDER BY customer_id ASC")->fetchAll();
    }
}
?>

<style>
    .admin-title {
        font-size: 26px;
        font-weight: 700;
        color: #3e2f34;
        margin-bottom: 18px;
        padding-bottom: 10px;
        border-bottom: 3px solid #5e3f44;
        letter-spacing: 0.5px;
    }

    .admin-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 20px;
        background: white;
    }

    .admin-table th,
    .admin-table td {
        border: 1px solid #ddd;
        padding: 12px;
        text-align: left;
    }

    .admin-table th {
        background-color: #f4f4f4;
    }

    .status-active {
        color: green;
        font-weight: bold;
    }

    .status-inactive {
        color: red;
        font-weight: bold;
    }

    .search-box {
        margin-bottom: 20px;
        padding: 10px;
        border: 1px solid #ccc;
        width: 300px;
        border-radius: 5px;
    }

    .view-btn {
        text-decoration: none;
        background: #5e3f44;
        color: white;
        padding: 6px 12px;
        border-radius: 4px;
    }

    .view-btn:hover {
        background: #3e2f34;
    }
</style>

<div id="contentArea">
    <h2 class="admin-title">
        <?= $tab === 'admin' ? 'Admin Listing' : 'Member Listing' ?>
    </h2>

    <div style="margin-bottom: 20px;">
        <a href="?tab=member" class="view-btn" style="<?= $tab === 'member' ? 'background:#3e2f34' : '' ?>">Members</a>
        <a href="?tab=admin" class="view-btn" style="<?= $tab === 'admin' ? 'background:#3e2f34' : '' ?>">Admins</a>
    </div>

    <?php if ($tab === 'admin'): ?>
        <div style="margin-bottom: 20px;">
            <a href="add-admin.php" class="view-btn">
                + Add New Admin
            </a>
        </div>
    <?php endif; ?>

    <form method="get">
        <input type="hidden" name="tab" value="<?= $tab ?>">
        <input type="text" name="search" class="search-box"
            placeholder="Search by name or email"
            value="<?= htmlspecialchars($search) ?>">
        <button type="submit" class="btn-small">Search</button>
    </form>

    <?php if ($tab === 'member'): ?>
        <div class="item-count" style="margin-right: 15px; margin-top: 25px; align-self: center;">
            <span id="totalItems">0</span> items found
        </div>

        <table class="admin-table">
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Email</th>
                <th>Status</th>
                <th>Membership</th>
                <th>Action</th>
            </tr>

            <?php foreach ($members as $m): ?>
                <tr>
                    <td><?= $m->customer_id ?></td>
                    <td><?= htmlspecialchars($m->first_name . ' ' . $m->last_name) ?></td>
                    <td><?= htmlspecialchars($m->email) ?></td>
                    <td class="<?= $m->status === 'Active' ? 'status-active' : 'status-inactive' ?>">
                        <?= $m->status ?>
                    </td>
                    <td><?= htmlspecialchars($m->membership_lvl) ?></td>
                    <td>
                        <a href="../member/member-details.php?id=<?= $m->customer_id ?>" class="view-btn">
                            View
                        </a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>

        <div class="pagination-wrapper" style="display: flex; justify-content: flex-end; align-items: center; gap: 15px; margin-top: 20px;">

            <div id="paginationContainer" class="pagination-container"></div>

            <div class="rows-per-page">
                <select id="rowsPerPage" class="table-select" style="width: auto; padding: 5px 10px; height: 32px;">
                    <option value="10">10 / page</option>
                    <option value="20">20 / page</option>
                    <option value="50">50 / page</option>
                    <option value="100">100 / page</option>
                </select>
            </div>

        </div>
    <?php else: ?>
        <div class="item-count" style="margin-right: 15px; margin-top: 25px; align-self: center;">
            <span id="totalItems">0</span> items found
        </div>

        <table class="admin-table">
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Email</th>
                <th>Contact</th>
                <th>DOB</th>
                <th>Action</th>
            </tr>

            <?php foreach ($admins as $a): ?>
                <tr>
                    <td><?= $a->admin_id ?></td>
                    <td><?= htmlspecialchars($a->first_name . ' ' . $a->last_name) ?></td>
                    <td><?= htmlspecialchars($a->email) ?></td>
                    <td><?= htmlspecialchars($a->contact_no) ?></td>
                    <td><?= $a->dob ?></td>
                    <td>
                        <a href="../admin/admin-details.php?id=<?= $a->admin_id ?>" class="view-btn">
                            View
                        </a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>

        <div class="pagination-wrapper" style="display: flex; justify-content: flex-end; align-items: center; gap: 15px; margin-top: 20px;">

            <div id="paginationContainer" class="pagination-container"></div>

            <div class="rows-per-page">
                <select id="rowsPerPage" class="table-select" style="width: auto; padding: 5px 10px; height: 32px;">
                    <option value="10">10 / page</option>
                    <option value="20">20 / page</option>
                    <option value="50">50 / page</option>
                    <option value="100">100 / page</option>
                </select>
            </div>

        </div>
    <?php endif; ?>

</div>
<script src="/Apparel4U/js/user-listing.js"></script>

<?php include '../../layout/_foot.php'; ?>