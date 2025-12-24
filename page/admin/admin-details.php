<?php
require '../../_base.php';
auth('Admin');

$_title = 'Admin Detail';
include '../../layout/_head.php';
include '../../layout/_shop-header.php';

/* =========================
   FETCH ADMIN DETAIL
   ========================= */
$id = $_GET['id'] ?? '';
if (!$id) die('Admin ID missing');

$stmt = $_db->prepare("SELECT * FROM admin WHERE admin_id = ?");
$stmt->execute([$id]);
$admin = $stmt->fetch(PDO::FETCH_OBJ);

if (!$admin) die('Admin not found');

/* =========================
   PROFILE PICTURE FALLBACK
   ========================= */
$default_avatar = '/Apparel4U/image/user/noprofilepic.jpg';
$profile_pic = !empty($admin->profile_pic)
    ? $admin->profile_pic
    : $default_avatar;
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
</style>

<div id="contentArea">
    <h2>Admin Detail</h2>

    <div class="detail-card">

        <div class="profile-section">
            <img src="<?= !empty($admin->profile_pic)
                            ? $admin->profile_pic
                            : '/Apparel4U/image/user/noprofilepic.jpg'; ?>"
                alt="Profile Picture">
            <h3><?= htmlspecialchars($admin->first_name . ' ' . $admin->last_name) ?></h3>
        </div>

        <div class="info-grid">
            <div class="info-item"><strong>Admin ID:</strong> <?= htmlspecialchars($admin->admin_id) ?></div>
            <div class="info-item"><strong>IC:</strong> <?= htmlspecialchars($admin->ic) ?></div>
            <div class="info-item"><strong>Date of Birth:</strong> <?= htmlspecialchars($admin->dob) ?></div>
            <div class="info-item"><strong>Email:</strong> <?= htmlspecialchars($admin->email) ?></div>
            <div class="info-item"><strong>Contact:</strong> <?= htmlspecialchars($admin->contact_no ?: '-') ?></div>
        </div>

    </div>
</div>

<?php include '../../layout/_foot.php'; ?>