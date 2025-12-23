<?php
require '../../_base.php';
auth('Admin');

$_title = 'Add New Admin';
include '../../layout/_head.php';
include '../../layout/_shop-header.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $admin_id   = trim($_POST['admin_id']);
    $first_name = trim($_POST['first_name']);
    $last_name  = trim($_POST['last_name']);
    $ic         = trim($_POST['ic']);
    $email      = trim($_POST['email']);
    $contact_no = trim($_POST['contact_no']);
    $dob        = $_POST['dob'];
    $password   = password_hash($_POST['password'], PASSWORD_DEFAULT);

    // Validate required fields
    if (!$admin_id || !$first_name || !$last_name || !$ic || !$email || !$password) {
        $error = 'Please fill in all required fields.';
    } else {

        // Check duplicate admin ID, IC, or email
        $stmt = $_db->prepare("
            SELECT COUNT(*) FROM admin
            WHERE admin_id = ? OR ic = ? OR email = ?
        ");
        $stmt->execute([$admin_id, $ic, $email]);

        if ($stmt->fetchColumn() > 0) {
            $error = 'Admin ID, IC, or Email already exists.';
        } else {

            // Insert into database
            $stmt = $_db->prepare("
                INSERT INTO admin
                (admin_id, first_name, last_name, ic, email, contact_no, dob, password)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");

            $stmt->execute([
                $admin_id,
                $first_name,
                $last_name,
                $ic,
                $email,
                $contact_no,
                $dob,
                $password
            ]);

            $success = 'New admin added successfully!';
        }
    }
}
?>

<style>
    .form-box {
        max-width: 500px;
        background: #fff;
        padding: 25px;
        border-radius: 8px;
    }

    .form-box input {
        width: 100%;
        padding: 10px;
        margin-bottom: 15px;
    }
</style>

<div id="contentArea">
    <h2 class="admin-title">Add New Admin</h2>

    <?php if ($error): ?>
        <p style="color:red"><?= $error ?></p>
    <?php endif; ?>

    <?php if ($success): ?>
        <p style="color:green"><?= $success ?></p>
    <?php endif; ?>

    <form method="post" class="form-box">

        <input type="text" name="admin_id" placeholder="Admin ID (e.g. ADMN-05)" required>
        <input type="text" name="first_name" placeholder="First Name" required>
        <input type="text" name="last_name" placeholder="Last Name" required>
        <input type="text" name="ic" placeholder="IC Number" required>
        <input type="email" name="email" placeholder="Email" required>
        <input type="text" name="contact_no" placeholder="Contact Number">
        <input type="date" name="dob">
        <input type="password" name="password" placeholder="Password" required>

        <button type="submit" class="view-btn">Save Admin</button>
        <a href="user-listing.php?tab=admin" class="view-btn" style="background:#999">Cancel</a>

    </form>
</div>

<?php include '../../layout/_foot.php'; ?>