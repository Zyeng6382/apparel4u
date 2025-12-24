<?php
require '../../_base.php';
auth('Admin');

$_title = 'Admin Detail';
include '../../layout/_head.php';
include '../../layout/_shop-header.php';

/* =========================
   CSRF TOKEN
   ========================= */
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

/* =========================
   HANDLE FORM SUBMISSION
   ========================= */
$success_msg = '';
$error_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        $error_msg = 'Invalid CSRF token';
    } else {
        $email = $_POST['email'] ?? '';
        $contact_no = $_POST['contact_no'] ?? '';
        $admin_id = $_POST['admin_id'] ?? '';

        if ($email && $contact_no && $admin_id) {
            $stmt = $_db->prepare("UPDATE admin SET email = ?, contact_no = ? WHERE admin_id = ?");
            $stmt->execute([$email, $contact_no, $admin_id]);
            $success_msg = 'Admin details updated successfully!';
        } else {
            $error_msg = 'Please fill in all fields';
        }
    }
}

/* =========================
   FETCH ADMIN DETAIL
   ========================= */
$id = $_GET['id'] ?? '';
if (!$id) die('Admin ID missing');

$stmt = $_db->prepare("SELECT * FROM admin WHERE admin_id = ?");
$stmt->execute([$id]);
$admin = $stmt->fetch();

if (!$admin) die('Admin not found');
?>

<style>
    .detail-card {
        background: #fff;
        padding: 25px;
        border-radius: 12px;
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.08);
        margin-top: 20px;
    }

    .profile-section {
        text-align: center;
    }

    .profile-section img {
        width: 140px;
        height: 140px;
        border-radius: 50%;
        object-fit: cover;
        border: 3px solid #eee;
        margin-bottom: 12px;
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

    input.editable {
        width: 100%;
        padding: 8px;
        border-radius: 6px;
        border: 1px solid #ccc;
    }

    button.edit-btn,
    button.save-btn {
        margin-top: 20px;
        padding: 10px 20px;
        border-radius: 8px;
        border: none;
        font-weight: 600;
        cursor: pointer;
    }

    button.edit-btn {
        background: #007bff;
        color: white;
    }

    button.save-btn {
        background: #28a745;
        color: white;
        display: none;
        /* hidden by default */
    }

    .message-success {
        color: #155724;
        background: #d4edda;
        padding: 8px 12px;
        border-radius: 6px;
        margin-bottom: 10px;
    }

    .message-error {
        color: #721c24;
        background: #f8d7da;
        padding: 8px 12px;
        border-radius: 6px;
        margin-bottom: 10px;
    }
</style>

<div id="contentArea">
    <h2>Admin Detail</h2>

    <div class="detail-card">

        <?php if ($success_msg): ?>
            <div class="message-success"><?= $success_msg ?></div>
        <?php endif; ?>

        <?php if ($error_msg): ?>
            <div class="message-error"><?= $error_msg ?></div>
        <?php endif; ?>

        <div class="profile-section">
            <img src="<?= !empty($admin->profile_pic)
                            ? $admin->profile_pic
                            : '/Apparel4U/image/user/noprofilepic.jpg'; ?>"
                alt="Profile Picture">
            <h3><?= htmlspecialchars($admin->first_name . ' ' . $admin->last_name) ?></h3>
        </div>

        <form method="POST" id="adminForm">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
            <input type="hidden" name="admin_id" value="<?= $admin->admin_id ?>">

            <div class="info-grid">
                <div class="info-item"><strong>Admin ID:</strong> <?= $admin->admin_id ?></div>
                <div class="info-item"><strong>IC:</strong> <?= htmlspecialchars($admin->ic) ?></div>
                <div class="info-item"><strong>Date of Birth:</strong> <?= htmlspecialchars($admin->dob) ?></div>

                <div class="info-item">
                    <strong>Email:</strong>
                    <input class="editable" type="email" name="email" value="<?= htmlspecialchars($admin->email) ?>" readonly required>
                </div>

                <div class="info-item">
                    <strong>Contact:</strong>
                    <input class="editable" type="text" name="contact_no" value="<?= htmlspecialchars($admin->contact_no) ?>" readonly required>
                </div>
            </div>

            <button type="button" class="edit-btn" onclick="enableEdit()">Edit</button>
            <button type="submit" class="save-btn" id="saveBtn">Save Changes</button>
        </form>
    </div>
</div>

<script>
    function enableEdit() {
        const inputs = document.querySelectorAll('input.editable');
        inputs.forEach(input => input.removeAttribute('readonly'));

        document.querySelector('.edit-btn').style.display = 'none';
        document.getElementById('saveBtn').style.display = 'inline-block';
    }
</script>