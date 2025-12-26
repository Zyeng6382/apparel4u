<?php
require '../../_base.php';

auth('Admin');

$_title = 'Add New Admin';
include '../../layout/_head.php';
include '../../layout/_shop-header.php';

$error = '';
$success = '';

// Generate Admin ID
$generated_id = generate_new_id('admin', 'admin_id', 'ADMN-', 7);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $admin_id   = $_POST['admin_id'];
    $first_name = trim($_POST['first_name']);
    $last_name  = trim($_POST['last_name']);
    $ic         = trim($_POST['ic']);
    $email      = trim($_POST['email']);
    $contact_no = trim($_POST['contact_no']);
    $dob        = $_POST['dob'];
    $password   = password_hash($_POST['password'], PASSWORD_DEFAULT);

    if (
        !$first_name ||
        !$last_name ||
        !$ic ||
        !$email ||
        !$contact_no ||
        !$dob ||
        empty($_POST['password'])
    ) {
        $error = 'Please fill in all required fields.';
    } else {
        $stmt = $_db->prepare("
            SELECT COUNT(*) FROM admin
            WHERE ic = ? OR email = ?
        ");

        $stmt->execute([$ic, $email]);

        if ($stmt->fetchColumn() > 0) {
            $error = 'IC or Email already exists.';
        } else {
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
    .detail-card {
        background: #fff;
        padding: 25px;
        border-radius: 12px;
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.08);
        margin-top: 20px;
        max-width: 700px;
    }

    .info-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 12px;
        margin-top: 20px;
    }

    .info-item {
        background: #f9f9f9;
        padding: 10px 14px;
        border-radius: 8px;
    }

    .info-item input {
        width: 100%;
        padding: 8px;
        margin-top: 5px;
    }

    .form-actions {
        margin-top: 20px;
        display: flex;
        gap: 10px;
    }
</style>

<div id="contentArea">
    <h2>Add New Admin</h2>

    <div class="detail-card">
        <?php if ($error): ?>
            <div style="color:#721c24;background:#f8d7da;padding:10px;border-radius:6px;">
                <?= $error ?>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div style="color:#155724;background:#d4edda;padding:10px;border-radius:6px;">
                <?= $success ?>
            </div>
        <?php endif; ?>

        <form method="post">
            <input type="hidden" name="admin_id" value="<?= $generated_id ?>">

            <div class="info-grid">
                <div class="info-item">
                    <strong>Admin ID</strong>
                    <div><?= $generated_id ?></div>
                </div>

                <div class="info-item">
                    <strong>IC Number *</strong>
                    <input type="text" name="ic" required>
                </div>

                <div class="info-item">
                    <strong>First Name *</strong>
                    <input type="text" name="first_name" required>
                </div>

                <div class="info-item">
                    <strong>Last Name *</strong>
                    <input type="text" name="last_name" required>
                </div>

                <div class="info-item">
                    <strong>Email *</strong>
                    <input type="email" name="email" required>
                </div>

                <div class="info-item">
                    <strong>Contact Number *</strong>
                    <input type="text" name="contact_no" required>
                </div>

                <div class="info-item">
                    <strong>Date of Birth *</strong>
                    <input type="date" name="dob" required>
                </div>

                <div class="info-item">
                    <strong>Password *</strong>
                    <input type="password" name="password" required>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="view-btn">Save Admin</button>
                <a href="user-listing.php?tab=admin" class="view-btn" style="background:#999">Cancel</a>
            </div>
        </form>
    </div>
</div>