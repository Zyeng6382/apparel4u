<?php
require '../../_base.php';
require '../../vendor/autoload.php'; // for PHPMailer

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
        $hash = password_hash($password, PASSWORD_DEFAULT);

        // Generate SEQUENTIAL customer ID
        $_db->beginTransaction();

        $stmt = $_db->prepare(
            "SELECT customer_id FROM customer
                ORDER BY customer_id DESC
                LIMIT 1
                FOR UPDATE"
        );
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        $lastNum = 0;
        if ($row) {
            $lastNum = (int) substr($row['customer_id'], 4); // remove 'CUS-'
        }

        $newNum = $lastNum + 1;
        $id = 'CUS-' . str_pad($newNum, 3, '0', STR_PAD_LEFT);

        // Insert customer (status = Inactive)
        $stmt = $_db->prepare(
            "INSERT INTO customer
            (customer_id, first_name, last_name, email, password, status, membership_lvl)
            VALUES (:id, :fn, :ln, :email, :pw, 'Inactive', 'Bronze')"
        );

        $stmt->execute([
            'id'    => $id,
            'fn'    => $_POST['first_name'],
            'ln'    => $_POST['last_name'],
            'email' => $email,
            'pw'    => $hash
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
?>

<div class="card" style="max-width:400px;height:80vh;margin:5% auto;background:#d8c8bf;">
    <h2 style="margin:0 0 20px 0;font-size:24px;color:#5e3f44">Register</h2>

    <form method="POST">
        <div class="form-group">
            <label for="first_name">First Name</label>
            <input type="text" id="first_name" name="first_name" required>
        </div>

        <div class="form-group">
            <label for="last_name">Last Name</label>
            <input type="text" id="last_name" name="last_name" required>
        </div>

        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" required>
        </div>

        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required>
        </div>

        <button class="btn-save">Register</button>
    </form>

    <?php if ($error): ?>
        <p style="color:red;margin:15px 0;"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <?php if ($success): ?>
        <p style="color:green;margin:15px 0;"><?= $success ?></p>
    <?php endif; ?>
</div>

<?php include '../../layout/_foot.php'; ?>