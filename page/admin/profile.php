<?php
require '../../_base.php';

auth('Admin');

// --- FETCH ADMIN DATA ---
$stmt = $_db->prepare("SELECT * FROM admin WHERE admin_id = ?");
$stmt->execute([$_user['id']]);
$admin = $stmt->fetch(PDO::FETCH_OBJ);

if (!$admin) {
    die('Admin not found.');
}

$update_msg = '';
$pw_msg = '';

// --- UPDATE PROFILE ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $fname   = trim($_POST['first_name']);
    $lname   = trim($_POST['last_name']);
    $email   = trim($_POST['email']);
    $phone   = trim($_POST['contact_no']);

    if ($fname && $lname && $email && $phone) {
        $stmt = $_db->prepare("
            UPDATE admin 
            SET first_name = ?, 
                last_name  = ?, 
                email      = ?, 
                contact_no = ?
            WHERE admin_id = ?
        ");

        $stmt->execute([
            $fname,
            $lname,
            $email,
            $phone,
            $_user['id']
        ]);

        $update_msg = 'Profile updated successfully.';

        // Update local object
        $admin->first_name = $fname;
        $admin->last_name  = $lname;
        $admin->email      = $email;
        $admin->contact_no = $phone;
    } else {
        $update_msg = 'All fields are required.';
    }
}

// --- UPDATE PASSWORD ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_password'])) {
    $current = $_POST['current-password'];
    $new     = $_POST['new-password'];
    $confirm = $_POST['confirm-password'];

    if (!password_verify($current, $admin->password)) {
        $pw_msg = 'Current password is incorrect.';
    } elseif ($new !== $confirm) {
        $pw_msg = 'New passwords do not match.';
    } elseif (strlen($new) < 8) {
        $pw_msg = 'Password must be at least 8 characters.';
    } else {
        $hash = password_hash($new, PASSWORD_DEFAULT);

        $stmt = $_db->prepare("
            UPDATE admin SET password = ? WHERE admin_id = ?
        ");

        $stmt->execute([$hash, $_user['id']]);

        $pw_msg = 'Password updated successfully.';
    }
}

$_title = 'Admin Profile';
include '../../layout/_head.php';
include '../../layout/_shop-header.php';
?>

<div class="shop-wrapper" style="background-color: #fafafa;">
    <div class="profile-layout">
        <!-- SIDEBAR -->
        <aside class="profile-sidebar">
            <div class="user-badge">
                <div class="user-avatar photo-uploader"
                    data-upload-url="/Apparel4U/page/reusable/update-photo.php"
                    data-id="<?= $_user['id'] ?>"
                    data-table="admin"
                    data-id-column="admin_id"
                    data-column="profile_pic"
                    data-folder="/Apparel4U/image/user">
                    <img src="<?php echo $admin->profile_pic ?? '/Apparel4U/image/user/noprofilepic.jpg'; ?>"
                        alt="User Avatar"
                        style="width:100%; height:100%; border-radius:50%; object-fit:cover; cursor:pointer;">
                </div>

                <h3 style="margin: 10px 0 5px;"><?= htmlspecialchars($admin->first_name . ' ' . $admin->last_name) ?></h3>

                <span style="color: #FFD700; font-weight:bold; font-size:12px; letter-spacing:1px; text-transform: uppercase;">
                    <i class="fa-solid fa-crown"></i> Admin
                </span>
            </div>

            <nav class="profile-nav">
                <a href="profile.php#details" class="active">
                    <i class="fa-regular fa-user"></i> My Details
                </a>

                <a href="profile.php#password">
                    <i class="fa-solid fa-key"></i> Update Password
                </a>

                <hr>

                <a href="../security/logout.php"
                    onclick="return confirm('Are you sure you want to logout?');"
                    style="color:#c62828; margin-top:10px; border-top:1px solid #f0f0f0;">
                    <i class="fa-solid fa-right-from-bracket"></i> Logout
                </a>
            </nav>
        </aside>

        <!-- MAIN CONTENT -->
        <main class="profile-content">
            <!-- MY DETAILS -->
            <section id="details" class="content-section">
                <?php if (!empty($update_msg)): ?>
                    <div id="statusAlert" class="alert-box success">
                        <i class="fa-solid fa-check-circle"></i> <?php echo $update_msg; ?>
                    </div>
                <?php endif; ?>

                <div class="profile-card">
                    <div class="card-header">
                        <h2 class="section-title">My Details</h2>

                        <button type="button" id="editBtn" class="btn btn-primary btn-sm" onclick="toggleEdit(true)">
                            <i class="fa-solid fa-pen"></i> Edit Profile
                        </button>

                        <div id="editActions" class="action-buttons" style="display: none;">
                            <button type="button" class="btn btn-secondary" onclick="toggleEdit(false)">Cancel</button>
                            <button type="submit" form="profileForm" class="btn btn-success">Save Changes</button>
                        </div>
                    </div>

                    <form id="profileForm" method="POST" action="#info">
                        <input type="hidden" name="update_profile">

                        <div class="profile-grid">
                            <div class="form-group">
                                <label>First Name</label>
                                <div class="input-wrapper">
                                    <span class="view-text"><?php echo htmlspecialchars($admin->first_name); ?></span>
                                    <input type="text" name="first_name" class="form-input"
                                        value="<?php echo htmlspecialchars($admin->first_name); ?>" required>
                                </div>
                            </div>

                            <div class="form-group">
                                <label>Last Name</label>
                                <div class="input-wrapper">
                                    <span class="view-text"><?php echo htmlspecialchars($admin->last_name); ?></span>
                                    <input type="text" name="last_name" class="form-input"
                                        value="<?php echo htmlspecialchars($admin->last_name); ?>" required>
                                </div>
                            </div>

                            <div class="form-group">
                                <label>Email Address</label>
                                <div id="emailViewMode" class="input-wrapper">
                                    <span class="view-text"><?php echo htmlspecialchars($admin->email); ?></span>
                                </div>

                                <div id="emailEditMode" class="input-wrapper" style="display: none; gap: 10px;">
                                    <input type="email" id="emailInput" name="email" class="form-input"
                                        value="<?php echo htmlspecialchars($admin->email); ?>"
                                        data-original="<?php echo htmlspecialchars($admin->email); ?>"
                                        required>
                                </div>

                                <div id="otpContainer" style="display: none; margin-top: 10px; padding: 10px; background: #f8f9fa; border: 1px solid #ddd;">
                                    <label style="font-size: 0.9em; color: #666;">Enter 6-digit code:</label>
                                    <div style="display: flex; gap: 10px;">
                                        <input type="text" id="otpInput" class="form-input" placeholder="123456" maxlength="6" style="width: 120px;">
                                        <button type="button" id="verifyOtpBtn" class="btn-confirm">Confirm</button>
                                    </div>
                                    <span id="otpMessage" style="font-size: 0.9em;"></span>
                                </div>

                                <input type="hidden" id="isEmailVerified" name="isEmailVerified" value="false">
                            </div>

                            <div class="form-group">
                                <label>Phone Number</label>
                                <div id="phoneViewMode" class="input-wrapper">
                                    <span class="view-text"><?php echo htmlspecialchars($admin->contact_no); ?></span>
                                </div>

                                <div id="phoneEditMode" class="input-wrapper" style="display: none; gap: 10px; align-items: center;">
                                    <input type="text" id="phoneInput" name="contact_no" class="form-input"
                                        value="<?php echo htmlspecialchars($admin->contact_no); ?>"
                                        data-original="<?php echo htmlspecialchars($admin->contact_no); ?>"
                                        required>
                                </div>

                                <div id="phoneOtpContainer" style="display: none; margin-top: 10px; padding: 10px; background: #f8f9fa; border: 1px solid #ddd;">
                                    <label style="font-size: 0.9em; color: #666;">Enter SMS Code (Check otp-log.txt):</label>
                                    <div style="display: flex; gap: 10px;">
                                        <input type="text" id="phoneOtpInput" class="form-input" placeholder="654321" maxlength="6" style="width: 120px;">
                                        <button type="button" id="verifyPhoneOtpBtn" class="btn-confirm">Confirm</button>
                                    </div>
                                    <span id="phoneOtpMessage" style="font-size: 0.9em; display:block; margin-top:5px;"></span>
                                </div>

                                <input type="hidden" id="isPhoneVerified" name="isPhoneVerified" value="false">
                            </div>

                            <div class="form-group">
                                <label>IC</label>
                                <div class="input-wrapper">
                                    <span class="static-text">
                                        <?php echo $admin->ic; ?>
                                    </span>
                                </div>
                            </div>

                            <div class="form-group">
                                <label>Date of Birth</label>
                                <div class="input-wrapper">
                                    <span class="static-text">
                                        <?php echo $admin->dob; ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </section>

            <!-- UPDATE PASSWORD -->
            <section id="password" class="content-section">
                <?php if (!empty($pw_msg)): ?>
                    <div id="statusAlert" class="alert-box <?= str_contains($pw_msg, 'successfully') ? 'success' : 'error' ?>">
                        <i class="fa-solid <?= str_contains($pw_msg, 'successfully')
                                                ? 'fa-check-circle'
                                                : 'fa-circle-exclamation'
                                            ?>"></i>
                        <?php echo htmlspecialchars($pw_msg); ?>
                    </div>
                <?php endif; ?>

                <div class="profile-card">
                    <div class="card-header">
                        <h2 class="section-title">Update Password</h2>

                        <button type="button"
                            id="pwEditBtn"
                            class="btn btn-primary btn-sm"
                            onclick="togglePasswordEdit(true)">
                            <i class="fa-solid fa-pen"></i> Update Password
                        </button>

                        <div id="pwEditActions" class="action-buttons" style="display:none;">
                            <button type="button"
                                class="btn btn-secondary"
                                onclick="togglePasswordEdit(false)">
                                Cancel
                            </button>

                            <button type="submit"
                                form="passwordForm"
                                class="btn btn-success">
                                Save Changes
                            </button>
                        </div>
                    </div>

                    <form method="POST" id="passwordForm">
                        <input type="hidden" name="update_password" value="1">
                        <input type="hidden" id="pwHasError"
                            value="<?= !empty($pw_msg) && !str_contains($pw_msg, 'successfully') ? '1' : '0' ?>">

                        <div class="profile-grid" style="grid-template-columns:1fr;max-width:400px;">
                            <div class="form-group">
                                <label for="current-password">Current Password</label>

                                <div class="password-input">
                                    <input type="password" id="current-password" name="current-password" class="form-input pw-input" placeholder="********" disabled required>
                                    <span class="toggle-password disabled" onclick="togglePassword(this)">👁</span>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="new-password">New Password</label>

                                <div class="password-input">
                                    <input type="password" id="new-password" name="new-password" class="form-input pw-input" placeholder="********" disabled required>
                                    <span class="toggle-password disabled" onclick="togglePassword(this)">👁</span>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="confirm-password">Confirm New Password</label>

                                <div class="password-input">
                                    <input type="password" id="confirm-password" name="confirm-password" class="form-input pw-input" placeholder="********" disabled required>
                                    <span class="toggle-password disabled" onclick="togglePassword(this)">👁</span>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </section>
        </main>
    </div>
</div>

<script src="/Apparel4U/js/member.js"></script>
<script src="/Apparel4U/js/photo-uploader.js"></script>
<script src="/Apparel4U/js/password.js"></script>