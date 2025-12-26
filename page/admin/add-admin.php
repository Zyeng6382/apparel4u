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
    $password   = password_hash($_POST['password'], PASSWORD_DEFAULT);

    // ================= IC VALIDATION & DOB EXTRACTION =================
    if (!preg_match('/^\d{6}-\d{2}-\d{4}$/', $ic)) {
        $error = 'Invalid IC format. Use 000000-00-0000';
    } else {

        $yy = substr($ic, 0, 2);
        $mm = substr($ic, 2, 2);
        $dd = substr($ic, 4, 2);

        $currentYear = date('y');
        $fullYear = ($yy <= $currentYear) ? "20$yy" : "19$yy";

        if (!checkdate((int)$mm, (int)$dd, (int)$fullYear)) {
            $error = 'Invalid date in IC number.';
        } else {
            $dob = "$fullYear-$mm-$dd"; // final DOB from IC
        }
    }

    // ================= REQUIRED FIELD CHECK =================
    if (!$error && (
        !$first_name ||
        !$last_name ||
        !$email ||
        !$contact_no ||
        empty($_POST['password'])
    )) {
        $error = 'Please fill in all required fields.';
    }

    // ================= DUPLICATE CHECK =================
    if (!$error) {
        $stmt = $_db->prepare("
            SELECT COUNT(*) FROM admin
            WHERE ic = ? OR email = ?
        ");
        $stmt->execute([$ic, $email]);

        if ($stmt->fetchColumn() > 0) {
            $error = 'IC or Email already exists.';
        }
    }

    // ================= INSERT =================
    if (!$error) {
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
?>

<script>
    function autoFillDOB(ic) {

        const dobInput = document.getElementById('dob');

        // IC format: 000000-00-0000
        const icRegex = /^\d{6}-\d{2}-\d{4}$/;

        if (!icRegex.test(ic)) {
            dobInput.value = '';
            return;
        }

        const yy = ic.substring(0, 2);
        const mm = ic.substring(2, 4);
        const dd = ic.substring(4, 6);

        const currentYear = new Date().getFullYear() % 100;
        const fullYear = (yy <= currentYear) ? `20${yy}` : `19${yy}`;

        // Validate date
        const dateStr = `${fullYear}-${mm}-${dd}`;
        const dateObj = new Date(dateStr);

        if (
            dateObj.getFullYear() != fullYear ||
            dateObj.getMonth() + 1 != mm ||
            dateObj.getDate() != dd
        ) {
            dobInput.value = '';
            return;
        }

        dobInput.value = dateStr;
    }
</script>

<div class="content">
    <h2>Add New Admin</h2>

    <hr>

    <div>
        <?php if ($error): ?>
            <div class="message" style="margin-bottom:15px; color:red;">
                <?= $error ?>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="message" style="margin-bottom:15px; color:green;">
                <?= $success ?>
            </div>
        <?php endif; ?>

        <form method="post" class="form">
            <input type="hidden" name="admin_id" value="<?= $generated_id ?>">

            <div style="display:grid; grid-template-columns:1fr 1fr; gap:15px;">
                <div class="form-group">
                    <label>Admin ID</label>
                    <div><?= $generated_id ?></div>
                </div>

                <div class="form-group">
                    <label for="ic">IC Number *</label>
                    <input
                        type="text"
                        id="ic"
                        name="ic"
                        placeholder="000000-00-0000"
                        pattern="\d{6}-\d{2}-\d{4}"
                        required
                        oninput="autoFillDOB(this.value)">
                </div>
            </div>

            <div style="display:grid; grid-template-columns:1fr 1fr; gap:15px;">
                <div class="form-group">
                    <label for="first_name">First Name *</label>
                    <input type="text" id="first_name" name="first_name" required>
                </div>

                <div class="form-group">
                    <label for="last_name">Last Name *</label>
                    <input type="text" id="last_name" name="last_name" required>
                </div>
            </div>

            <div style="display:grid; grid-template-columns:1fr 1fr; gap:15px;">
                <div class="form-group">
                    <label for="contact_no">Contact Number *</label>
                    <input type="text" id="contact_no" name="contact_no" required>
                </div>

                <div class="form-group">
                    <label>Date of Birth *</label>
                    <input type="date" name="dob" id="dob" required readonly>
                </div>
            </div>

            <div class="form-group">
                <label for="email">Email *</label>
                <input type="email" id="email" name="email" required>
            </div>

            <div class="form-group">
                <label for="password">Password *</label>
                <input type="password" id="password" name="password" required>
            </div>

            <div style="display:grid; grid-template-columns:1fr 1fr; gap:15px;">
                <button type="submit" class="form-button">Save</button>
                <button class="form-button" style="background:#5e3f442d">
                    <a href="user-listing.php?tab=admin">Cancel</a>
                </button>
            </div>
        </form>
    </div>
</div>