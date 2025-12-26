<?php
require '../../_base.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email']);
    $password = $_POST['password'];

    // Check duplicate email
    $stmt = $_db->prepare(
        "SELECT email FROM admin WHERE email = :email
         UNION
         SELECT email FROM customer WHERE email = :email"
    );
    $stmt->execute(['email' => $email]);

    if ($stmt->fetch()) {
        $error = 'Email already registered';
    } else {
        $dob    = $_POST['dob'];
        $gender = $_POST['gender'];
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $id = generate_new_id('customer', 'customer_id', 'CUS-', 7);

        $_db->beginTransaction();

        // Insert customer (status = Inactive)
        $stmt = $_db->prepare(
            "INSERT INTO customer (customer_id, first_name, last_name, dob, gender, email, password, status, membership_lvl)
            VALUES (:id, :fn, :ln, :dob, :gender, :email, :pw, 'Inactive', 'Bronze')"
        );

        $stmt->execute([
            'id'     => $id,
            'fn'     => $_POST['first_name'],
            'ln'     => $_POST['last_name'],
            'dob'    => $dob,
            'gender' => $gender,
            'email'  => $email,
            'pw'     => $hash
        ]);

        // Generate cart ID
        $cart_id = generate_new_id('cart', 'cart_id', 'CRT-', 7);

        // Create empty cart for customer
        $stmt = $_db->prepare("INSERT INTO cart (cart_id, customer_id) VALUES (:cart_id, :customer_id)");

        $stmt->execute([
            'cart_id'     => $cart_id,
            'customer_id' => $id
        ]);

        // Generate verification token
        $token = bin2hex(random_bytes(32));
        $expires = date('Y-m-d H:i:s', strtotime('+1 day'));

        $stmt = $_db->prepare(
            "INSERT INTO customer_verifications (customer_id, token, expires_at)
             VALUES (:id, :token, :expires)"
        );

        $stmt->execute([
            'id' => $id,
            'token' => $token,
            'expires' => $expires
        ]);

        $_db->commit();

        // Send verification email using PHPMailer
        $verifyLink = "https://localhost/Apparel4U/page/security/verify.php?token=$token";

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
            $mail->addAddress($email, $_POST['first_name']);

            $mail->isHTML(false);
            $mail->Subject = 'Verify your email';
            $mail->Body    = "Hi {$_POST['first_name']},\n\nPlease verify your email by clicking the link below:\n$verifyLink\n\nLink expires in 24 hours.";

            $mail->send();
            $success = 'Registration successful! Please check your email to verify your account.';
        } catch (Exception $e) {
            $error = "Registration saved but email could not be sent. Mailer Error: {$mail->ErrorInfo}";
        }
    }
}

$_title = 'Register';
include '../../layout/_head.php';
include '../../layout/_shop-header.php';
?>

<div class="content">
    <h2>Register</h2>

    <hr>

    <?php if ($error): ?>
        <p class="message" style="color:red; margin-bottom:15px;"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <?php if ($success): ?>
        <p class="message" style="color:green; margin-bottom:15px;"><?= htmlspecialchars($success) ?></p>
    <?php endif; ?>

    <form method="POST" class="form">
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:15px;">
            <div class="form-group">
                <label for="first_name">First Name</label>
                <input type="text" id="first_name" name="first_name" placeholder="First Name" required>
            </div>

            <div class="form-group">
                <label for="last_name">Last Name</label>
                <input type="text" id="last_name" name="last_name" placeholder="Last Name" required>
            </div>
        </div>

        <div style="display:grid; grid-template-columns:1fr 1fr; gap:15px;">
            <div class="form-group">
                <label for="dob">Date of Birth</label>
                <input type="date" id="dob" name="dob" required max="<?= date('Y-m-d') ?>">
            </div>

            <div class="form-group">
                <label for="gender">Gender</label>
                <select id="gender" name="gender" required>
                    <option value="">-- Select --</option>
                    <option value="M">Male</option>
                    <option value="F">Female</option>
                </select>
            </div>
        </div>

        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" placeholder="xxx@example.com" required>
        </div>

        <div class="form-group">
            <label for="password">Password</label>

            <div class="password-input">
                <input type="password" id="password" name="password" placeholder="********" required>
                <span class="toggle-password" onclick="togglePassword(this)">👁</span>
            </div>
        </div>

        <button class="form-button">Register</button>
    </form>
</div>

<script src="/Apparel4U/js/password.js"></script>

</body>

</html>