<?php
require '../../_base.php';

auth('Admin');

$_title = 'User Listing';
include '../../layout/_head.php';
include '../../layout/_shop-header.php';

// ================= DELETE ADMIN =================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_admin_id'])) {

    $delete_id = $_POST['delete_admin_id'];

    // Optional: prevent deleting yourself
    if ($delete_id === $_user['id']) {
        die('You cannot delete your own account.');
    }

    $stmt = $_db->prepare("DELETE FROM admin WHERE admin_id = ?");
    $stmt->execute([$delete_id]);

    header("Location: user-listing.php?tab=admin");
    exit;
}

// Search logic
$search = $_GET['search'] ?? '';
$tab = $_GET['tab'] ?? 'member';
$status = $_GET['status'] ?? '';

$search = $_GET['search'] ?? '';
$tab = $_GET['tab'] ?? 'member';
$status = $_GET['status'] ?? '';

if ($tab === 'member') {

    $conditions = [];
    $params = [];

    if ($search) {
        $conditions[] = "(first_name LIKE :s OR last_name LIKE :s OR email LIKE :s)";
        $params[':s'] = "%$search%";
    }

    if ($status) {
        $conditions[] = "status = :status";
        $params[':status'] = $status;
    }

    $sql = "SELECT * FROM customer";

    if ($conditions) {
        $sql .= " WHERE " . implode(" AND ", $conditions);
    }

    $sql .= " ORDER BY customer_id ASC";

    $stmt = $_db->prepare($sql);
    $stmt->execute($params);
    $members = $stmt->fetchAll();
} elseif ($tab === 'admin') {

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

    .ant-tabs-nav {
        display: flex;
        gap: 32px;
    }

    .ant-tabs-tab {
        position: relative;
        text-decoration: none;
        color: rgba(0, 0, 0, 0.85);
        border-bottom: 2px solid transparent;
        transition: all 0.3s;
        line-height: 1;
        font-size: large;
    }

    .ant-tabs-tab:hover {
        color: #5e3f44;
    }

    .ant-tabs-tab.active {
        color: #3e2f34;
        border-bottom-color: #3e2f34;
        font-weight: 500;
    }

    .actions-group {
        margin-left: auto;
        display: flex;
        gap: 10px;
        align-items: center;
    }

    .status-active {
        color: #28a745;
        background-color: rgb(233, 255, 233);
        border: #28a745 1px solid;
    }

    .status-inactive {
        color: #ed2939;
        background-color: #ffebee;
        border-color: #ed2939;
    }

    .search-box {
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

    .delete-btn {
        background: #800000;
        color: white;
        padding: 6px 12px;
        border-radius: 4px;
        margin-left: 8px;
        /* spacing from View button */
        border: none;
        cursor: pointer;
        text-decoration: none;
        display: inline-block;
        transition: background 0.3s;
    }

    .delete-btn:hover {
        background: #a00000;
    }
</style>

<div id="contentArea">
    <h2 class="admin-title">
        <?= $tab === 'admin' ? 'Admin Listing' : 'Member Listing' ?>
    </h2>

    <div class="product-controls">
        <div class="ant-tabs-nav">
            <a href="?tab=member" class="ant-tabs-tab <?= $tab === 'member' ? 'active' : '' ?>">
                Member
            </a>
            <a href="?tab=admin" class="ant-tabs-tab <?= $tab === 'admin' ? 'active' : '' ?>">
                Admin
            </a>
        </div>
        <div class="actions-group">
            <?php if ($tab === 'admin'): ?>
                <a href="add-admin.php" class="view-btn">
                    + Add New Admin
                </a>
            <?php endif; ?>

            <form method="get" style="margin: 0;">
                <input type="hidden" name="tab" value="<?= $tab ?>">

                <input type="text" name="search" class="search-box"
                    placeholder="Search by name or email"
                    value="<?= htmlspecialchars($search) ?>">

                <?php if ($tab === 'member'): ?>
                    <select name="status" class="table-select">
                        <option value="">All Status</option>
                        <option value="Active" <?= $status === 'Active' ? 'selected' : '' ?>>Active</option>
                        <option value="Inactive" <?= $status === 'Inactive' ? 'selected' : '' ?>>Inactive</option>
                    </select>
                <?php endif; ?>

                <button type="submit" class="btn-small">Search</button>
            </form>
        </div>
    </div>

    <?php if ($tab === 'member'): ?>
        <div class="item-count" style="margin-right: 15px; margin-top: 25px; align-self: center;">
            <span id="totalItems">0</span> items found
        </div>

        <div class="product-table">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Status</th>
                        <th>Membership</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($members as $m): ?>
                        <tr>
                            <td><?= $m->customer_id ?></td>
                            <td><?= htmlspecialchars($m->first_name . ' ' . $m->last_name) ?></td>
                            <td><?= htmlspecialchars($m->email) ?></td>
                            <td>
                                <span class="status-tag <?= $m->status === 'Active' ? 'status-active' : 'status-inactive' ?>">
                                    <?= $m->status ?>
                                </span>
                            </td>
                            <td><?= htmlspecialchars($m->membership_lvl) ?></td>
                            <td>
                                <a href="../member/member-details.php?id=<?= $m->customer_id ?>" class="view-btn">
                                    View
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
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
    <?php else: ?>
        <div class="item-count" style="margin-right: 15px; margin-top: 25px; align-self: center;">
            <span id="totalItems">0</span> items found
        </div>

        <div class="product-table">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Contact</th>
                        <th>DOB</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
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

                                <form method="post" style="display:inline;"
                                    onsubmit="return confirm('Are you sure you want to delete this admin?');">
                                    <input type="hidden" name="delete_admin_id" value="<?= $a->admin_id ?>">
                                    <button type="submit" class="delete-btn">
                                        Delete
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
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
    <?php endif; ?>
</div>
<script src="/Apparel4U/js/common.js"></script>
<script src="/Apparel4U/js/user-listing.js"></script>