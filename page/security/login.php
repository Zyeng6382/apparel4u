<?php
require '../../_base.php';

$error = '';
$max_attempts = 3;
$lockout_time = 15 * 60; // 15 minutes

// Initialize login attempts
if (!isset($_SESSION['login_attempts'])) {
    $_SESSION['login_attempts'] = 0;
    $_SESSION['last_attempt_time'] = 0;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email']);
    $password = $_POST['password'];
    $remember = isset($_POST['remember']); // Remember Me checkbox

    // Check if user is temporarily blocked due to failed attempts
    if ($_SESSION['login_attempts'] >= $max_attempts && (time() - $_SESSION['last_attempt_time'] < $lockout_time)) {
        $error = "Too many login attempts. Please try again after " . ceil(($lockout_time - (time() - $_SESSION['last_attempt_time'])) / 60) . " minutes.";
    } else {
        // Verify CAPTCHA
        $captcha_response = $_POST['g-recaptcha-response'] ?? '';
        $secret_key = '6Lcl2DAsAAAAALX0p8gOT35i_Z4CDKMaDA70-GTl';

        $verify = file_get_contents("https://www.google.com/recaptcha/api/siteverify?secret={$secret_key}&response={$captcha_response}");
        $captcha_success = json_decode($verify)->success;

        if (!$captcha_success) {
            $error = "Captcha verification failed. Please try again.";
        } else {
            $user = null;
            $role = '';
            $redirect_url = '';

            // 1️⃣ Check ADMIN
            $stmt = $_db->prepare("SELECT * FROM admin WHERE email = :email LIMIT 1");
            $stmt->execute(['email' => $email]);
            $admin = $stmt->fetch();

            if ($admin && password_verify($password, $admin->password)) {
                $user = $admin;
                $role = 'Admin';
                $redirect_url = '/Apparel4U/page/admin/dashboard.php';
            }

            // 2️⃣ Check CUSTOMER only if admin login failed
            if (!$user) {
                $stmt = $_db->prepare("SELECT * FROM customer WHERE email = :email LIMIT 1");
                $stmt->execute(['email' => $email]);
                $customer = $stmt->fetch();

                if ($customer) {
                    if ($customer->status === 'Inactive') {
                        $error = "Your account is inactive. Please verify your email or contact the administrator.";
                    } elseif (password_verify($password, $customer->password)) {
                        $user = $customer;
                        $role = 'Customer';
                        $redirect_url = '/Apparel4U/index.php';
                    } else {
                        $error = "Invalid email or password.";
                    }
                } else {
                    $error = "Invalid email or password.";
                }
            }

            // If login successful
            if ($user) {
                $_SESSION['user_id'] = $role === 'Admin' ? $user->admin_id : $user->customer_id;
                $_SESSION['role']    = $role;
                $_SESSION['email']   = $user->email;

                // Remember Me
                if ($remember) {
                    $id = $role === 'Admin' ? $user->admin_id : $user->customer_id;
                    setcookie('user_id', $id, time() + (30 * 24 * 60 * 60), "/");
                    setcookie('role', $role, time() + (30 * 24 * 60 * 60), "/");
                    setcookie('email', $user->email, time() + (30 * 24 * 60 * 60), "/");
                }

                $_SESSION['login_attempts'] = 0; // Reset attempts
                redirect($redirect_url);
                exit;
            }

            // Increment login attempts on failure
            if ($error) {
                $_SESSION['login_attempts']++;
                $_SESSION['last_attempt_time'] = time();
            }
        }
    }
}

$_title = 'Login';
include '../../layout/_head.php';
include '../../layout/_shop-header.php';
?>

<div class="card" style="max-width:400px;height:80vh;margin:5% auto;background:#d8c8bf;">
    <h2 style="margin:0 0 20px 0;font-size:24px;color:#5e3f44">Login</h2>

    <form method="POST">
        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
        </div>

        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required>
        </div>

        <div class="form-group" style="flex-direction:row;align-items:center;">
            <input type="checkbox" name="remember" id="remember" <?= isset($_POST['remember']) ? 'checked' : '' ?>>
            <label for="remember" style="margin:0;">Remember Me</label>
        </div>

        <!-- Google reCAPTCHA -->
        <div class="form-group">
            <div class="g-recaptcha" data-sitekey="6Lcl2DAsAAAAAEOgRh2d86cW61YmV6J1C39t9i5F"></div>
        </div>

        <?php if ($error): ?>
            <p style="color:red;margin:15px 0;"><?= htmlspecialchars($error) ?></p>
            <?php if (str_contains($error, 'inactive')): ?>
                <p style="margin:15px 0;">
                    <a href="mailto:apparel4u.onlineshopping@gmail.com">Contact Administrator</a>
                </p>
            <?php endif; ?>
        <?php endif; ?>

        <button class="btn-save">Login</button><br><br>
        <a href="register.php">Register</a> |
        <a href="forgot-password.php">Forgot Password?</a>
    </form>
</div>

<script src="https://www.google.com/recaptcha/api.js" async defer></script>

</body>

</html>