<?php
require '../../_base.php';
require '../../vendor/autoload.php'; // PHPMailer autoload

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $userType = null;

    // Check if email exists in admin
    $stmt = $_db->prepare("SELECT email FROM admin WHERE email = :email");
    $stmt->execute(['email' => $email]);

    if ($stmt->fetch()) {
        $userType = 'admin';
    } else {
        $stmt = $_db->prepare("SELECT email FROM customer WHERE email = :email");
        $stmt->execute(['email' => $email]);

        if ($stmt->fetch()) {
            $userType = 'customer';
        }
    }

    if ($userType) {
        $token  = bin2hex(random_bytes(32));
        $expiry = date('Y-m-d H:i:s', strtotime('+30 minutes'));

        $stmt = $_db->prepare(
            "INSERT INTO password_resets (email, token, expires_at, user_type)
             VALUES (:email, :token, :exp, :type)"
        );

        $stmt->execute([
            'email' => $email,
            'token' => $token,
            'exp'   => $expiry,
            'type'  => $userType
        ]);

        // Reset link
        $link = "http://localhost/Apparel4U/page/security/reset-password.php?token=$token";

        // Send email using PHPMailer
        $mail = new PHPMailer(true);

        try {
            $mail->isSMTP();
            $mail->Host       = 'smtp.gmail.com';
            $mail->SMTPAuth   = true;
            $mail->Username   = 'apparel4u.onlineshopping@gmail.com';
            $mail->Password   = 'qahwojrgrjsglkia';
            $mail->SMTPSecure = 'tls';
            $mail->Port       = 587;

            $mail->setFrom('apparel4u.onlineshopping@gmail.com', 'Apparel4U');
            $mail->addAddress($email);

            $mail->isHTML(false);
            $mail->Subject = 'Reset Your Password';
            $mail->Body    = "Hi,\n\nYou requested a password reset. Click the link below to reset your password:\n$link\n\nThis link will expire in 30 minutes.";

            $mail->send();
            $msg = 'Password reset link has been sent to your email.';
        } catch (Exception $e) {
            $msg = "Could not send reset email. Mailer Error: {$mail->ErrorInfo}";
        }
    } else {
        $msg = 'Email not found.';
    }
}

$_title = 'Forgot Password';
include '../../layout/_head.php';
?>

<div class="card" style="max-width:400px;height:80vh;margin:5% auto;background:#d8c8bf;">
    <h2 style="margin:0 0 20px 0;font-size:24px;color:#5e3f44">Forgot Password</h2>

    <form method="POST">
        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" required>
        </div>
        <button class="btn-save">Send Reset Link</button>
    </form>

    <p style="margin:15px 0;"><?= htmlspecialchars($msg) ?></p>
</div>

<?php include '../../layout/_foot.php'; ?>