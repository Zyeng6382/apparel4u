<?php
$currentPage = 'members';
$_title = 'Member Listing';
require '../../_base.php';
include '../../layout/_head.php';

session_start();

// Temporary hardcoded admin for development
if (!isset($_SESSION['admin_id'])) {
    $_SESSION['admin_id'] = "ADMN-01";       // dummy admin ID
    $_SESSION['admin_name'] = 'Admin';
}

// Search logic
$search = $_GET['search'] ?? '';

if ($search) {
    $stmt = $_db->prepare("SELECT * FROM customer WHERE first_name LIKE :s OR last_name LIKE :s OR email LIKE :s ORDER BY customer_id ASC");
    $stmt->execute([':s' => "%$search%"]);
    $members = $stmt->fetchAll();
} else {
    $members = $_db->query("SELECT * FROM customer ORDER BY customer_id ASC")->fetchAll();
}
?>

<style>
    /* Embedded CSS for table & search (matching your style) */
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

<div class="main">
    <?php include '../../layout/_admin-header.php'; ?>

    <div id="contentArea">
        <h2>Member Listing</h2>
        <form method="get">
            <input type="text" name="search" class="search-box" placeholder="Search by name or email" value="<?= htmlspecialchars($search) ?>">
            <button type="submit" class="btn-small">Search</button>
        </form>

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
                    <td class="<?= $m->status === 'Active' ? 'status-active' : 'status-inactive' ?>"><?= $m->status ?></td>
                    <td><?= htmlspecialchars($m->membership_lvl) ?></td>
                    <td><a href="member-details.php?id=<?= $m->customer_id ?>" class="view-btn">View</a></td>
                </tr>
            <?php endforeach; ?>
        </table>
    </div>
</div>

<?php include '../../layout/_foot.php'; ?>