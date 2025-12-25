<?php
require '../../_base.php';

$token = $_GET['token'] ?? '';

// Clean up expired tokens
$_db->query("DELETE FROM password_resets WHERE expires_at <= NOW()");

// Fetch the token
$stmt = $_db->prepare(
    "SELECT * FROM password_resets
     WHERE token = :token AND expires_at > NOW() LIMIT 1"
);
$stmt->execute(['token' => $token]);
$data = $stmt->fetch(PDO::FETCH_OBJ);

if (!$data) {
    die('Invalid or expired reset token.');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    // Check if passwords match
    if ($password !== $confirm) {
        $error = 'Passwords do not match!';
    } else {
        // Hash the new password
        $hash = password_hash($password, PASSWORD_DEFAULT);

        // Determine the table based on user type
        $table = $data->user_type === 'admin' ? 'admin' : 'customer';

        // Update password
        $stmt = $_db->prepare(
            "UPDATE $table SET password = :pw WHERE email = :email"
        );

        $stmt->execute([
            'pw'    => $hash,
            'email' => $data->email
        ]);

        // Delete all reset tokens for this user
        $_db->prepare("DELETE FROM password_resets WHERE email = :email")
            ->execute(['email' => $data->email]);

        echo 'Password reset successful. You may <a href="login.php">login</a> now.';
        exit;
    }
}

$_title = 'Reset Password';
include '../../layout/_head.php';
include '../../layout/_shop-header.php';
?>

<div class="card" style="max-width:400px;height:80vh;margin:5% auto;background:#d8c8bf;">
    <h2 style="margin:0 0 20px 0;font-size:24px;color:#5e3f44">Reset Password</h2>

    <form method="POST">
        <div class="form-group">
            <label for="password">New Password</label>
            <input type="password" id="password" name="password" required>
        </div>

        <div class="form-group">
            <label for="confirm_password">Confirm Password</label>
            <input type="password" id="confirm_password" name="confirm_password" required>
        </div>

        <?php if ($error): ?>
            <p style="color:red;margin:15px 0;"><?php echo $error; ?></p>
        <?php endif; ?>

        <button class="btn-save">Reset Password</button>
    </form>
</div>

</body>

</html>