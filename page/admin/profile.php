<?php
require '../../_base.php';

auth('Admin');

$_title = 'Admin Profile';
include '../../layout/_head.php';
include '../../layout/_shop-header.php';

// --- HANDLE FORM SUBMISSION ---
$success_msg = '';
$error_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = $_POST['first_name'] ?? '';
    $last_name  = $_POST['last_name'] ?? '';
    $email      = $_POST['email'] ?? '';
    $contact_no = $_POST['contact_no'] ?? '';
    $ic         = $_POST['ic'] ?? '';
    $dob        = $_POST['dob'] ?? '';

    $profile_pic_path = null;

    // Handle profile picture upload
    if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] === 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $filename = $_FILES['profile_pic']['name'];
        $filetmp  = $_FILES['profile_pic']['tmp_name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        if (in_array($ext, $allowed)) {
            $newname = '/Apparel4U/image/user/admin-' . $current_admin_id . '.' . $ext;
            $destination = $_SERVER['DOCUMENT_ROOT'] . $newname;
            if (move_uploaded_file($filetmp, $destination)) {
                $profile_pic_path = $newname;
            } else {
                $error_msg = "Failed to upload profile picture.";
            }
        } else {
            $error_msg = "Invalid file type. Only jpg, jpeg, png, gif allowed.";
        }
    }

    // Update database
    $query = "UPDATE admin SET first_name=?, last_name=?, email=?, contact_no=?, ic=?, dob=?";
    $params = [$first_name, $last_name, $email, $contact_no, $ic, $dob];

    if ($profile_pic_path) {
        $query .= ", profile_pic=?";
        $params[] = $profile_pic_path;
    }

    $query .= " WHERE admin_id=?";
    $params[] = $current_admin_id;

    $stmt = $_db->prepare($query);
    $updated = $stmt->execute($params);

    if ($updated) {
        $success_msg = "Profile updated successfully.";
    } else {
        $error_msg = $error_msg ?: "Failed to update profile. Please try again.";
    }
}

// --- FETCH ADMIN DATA ---
$stmt = $_db->prepare("SELECT * FROM admin WHERE admin_id = ?");
$stmt->execute([$current_admin_id]);
$admin = $stmt->fetch();
?>

<style>
    .profile-wrapper {
        display: flex;
        gap: 30px;
        max-width: 900px;
        margin: 50px auto;
    }

    .profile-sidebar {
        width: 220px;
        background: #fff;
        border-radius: 10px;
        padding: 25px 15px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        text-align: center;
    }

    .profile-sidebar .avatar {
        width: 100px;
        height: 100px;
        border-radius: 50%;
        overflow: hidden;
        margin: 0 auto 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 40px;
        background: #5e3f44;
        color: #fff;
    }

    .profile-sidebar .avatar img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .profile-sidebar h3 {
        margin: 5px 0 5px;
    }

    .profile-sidebar .member-level {
        font-size: 12px;
        color: #FFD700;
        font-weight: bold;
        text-transform: uppercase;
        letter-spacing: 1px;
    }

    .profile-sidebar nav {
        margin-top: 20px;
        display: flex;
        flex-direction: column;
    }

    .profile-sidebar nav a {
        text-decoration: none;
        color: #555;
        font-size: 14px;
        padding: 8px 0;
        display: flex;
        align-items: center;
        gap: 8px;
        border-radius: 5px;
    }

    .profile-sidebar nav a:hover {
        background: #f0f0f0;
    }

    .profile-sidebar nav a.logout {
        color: #c62828;
        margin-top: 15px;
        border-top: 1px solid #eee;
        padding-top: 10px;
    }

    .profile-content {
        flex: 1;
    }

    .card {
        background: #fff;
        border-radius: 10px;
        padding: 20px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
    }

    .card h2 {
        margin-bottom: 15px;
        font-size: 18px;
        color: #5e3f44;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .info-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 15px 30px;
    }

    .info-grid div {
        font-size: 14px;
    }

    .info-grid label {
        font-weight: bold;
        color: #888;
        display: block;
        margin-bottom: 5px;
    }

    .info-grid input {
        width: 100%;
        padding: 8px;
        border-radius: 5px;
        border: 1px solid #ccc;
        font-size: 14px;
    }

    .btn-save {
        margin-top: 20px;
        padding: 10px 25px;
        background: #5e3f44;
        color: #fff;
        border: none;
        border-radius: 5px;
        cursor: pointer;
    }

    .alert {
        padding: 10px 15px;
        border-radius: 5px;
        margin-bottom: 15px;
        font-size: 14px;
    }

    .alert-success {
        background: #d4edda;
        color: #155724;
    }

    .alert-error {
        background: #f8d7da;
        color: #721c24;
    }

    .edit-icon {
        font-size: 18px;
        cursor: pointer;
        color: #5e3f44;
    }
</style>

<div class="profile-wrapper">

    <!-- Sidebar -->
    <aside class="profile-sidebar">
        <div class="avatar">
            <?php
            if ($admin->profile_pic) {
                echo '<img src="' . $admin->profile_pic . '" alt="Profile Picture">';
            } else {
                echo strtoupper(substr($admin->first_name, 0, 1));
            }
            ?>
        </div>
        <h3><?php echo $admin->first_name . ' ' . $admin->last_name; ?></h3>
        <div class="member-level"><i class="fa-solid fa-crown"></i> Admin</div>

        <nav>
            <a href="#info"><i class="fa-regular fa-user"></i> My Details</a>
            <a href="../security/logout.php" class="logout"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
        </nav>
    </aside>

    <!-- Main Content -->
    <main class="profile-content">

        <div class="card" id="info">
            <h2 style="display:flex; justify-content:space-between; align-items:center;">
                Personal Information
                <img src="/Apparel4U/image/icons/edit.png"
                    id="editProfile"
                    title="Edit Profile"
                    style="cursor:pointer; width:18px; height:18px;">
            </h2>

            <?php if ($success_msg): ?>
                <div class="alert alert-success"><?php echo $success_msg; ?></div>
            <?php elseif ($error_msg): ?>
                <div class="alert alert-error"><?php echo $error_msg; ?></div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data" id="profileForm">
                <div class="info-grid">
                    <div>
                        <label>First Name</label>
                        <input type="text" name="first_name" value="<?php echo htmlspecialchars($admin->first_name); ?>" readonly required>
                    </div>
                    <div>
                        <label>Last Name</label>
                        <input type="text" name="last_name" value="<?php echo htmlspecialchars($admin->last_name); ?>" readonly required>
                    </div>
                    <div>
                        <label>Email Address</label>
                        <input type="email" name="email" value="<?php echo htmlspecialchars($admin->email); ?>" readonly required>
                    </div>
                    <div>
                        <label>Phone Number</label>
                        <input type="text" name="contact_no" value="<?php echo htmlspecialchars($admin->contact_no); ?>" readonly required>
                    </div>
                    <div>
                        <label>IC Number</label>
                        <input type="text" name="ic" value="<?php echo htmlspecialchars($admin->ic); ?>" readonly required>
                    </div>
                    <div>
                        <label>Date of Birth</label>
                        <input type="date" name="dob" value="<?php echo htmlspecialchars($admin->dob); ?>" readonly required>
                    </div>
                    <div style="grid-column: span 2;">
                        <label>Profile Picture</label>
                        <input type="file" name="profile_pic" accept="image/*" disabled>
                    </div>
                </div>

                <button type="submit" class="btn-save" id="saveBtn" style="display:none;">Save Changes</button>
            </form>

        </div>

    </main>

</div>

<script>
    document.getElementById('editProfile').addEventListener('click', function() {
        // Enable all input fields
        const inputs = document.querySelectorAll('#profileForm input');
        inputs.forEach(input => {
            input.removeAttribute('readonly');
            input.removeAttribute('disabled');
        });

        // Show save button
        document.getElementById('saveBtn').style.display = 'inline-block';

        // Focus first input
        inputs[0].focus();
    });
</script>

<?php include '../../layout/_foot.php'; ?>