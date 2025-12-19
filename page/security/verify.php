<?php
require '../../_base.php';

$token = $_GET['token'] ?? '';
$message = '';

if ($token) {
    // Check token validity and expiration
    $stmt = $_db->prepare(
        "SELECT cv.customer_id, c.status 
         FROM customer_verifications cv
         JOIN customer c ON c.customer_id = cv.customer_id
         WHERE cv.token = :token AND cv.expires_at > NOW() AND cv.verified = 0"
    );
    $stmt->execute(['token' => $token]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($row) {
        // Activate customer
        $_db->beginTransaction();
        $_db->prepare("UPDATE customer SET status='Active' WHERE customer_id=:id")
            ->execute(['id' => $row['customer_id']]);
        $_db->prepare("UPDATE customer_verifications SET verified=1 WHERE customer_id=:id")
            ->execute(['id' => $row['customer_id']]);
        $_db->commit();

        $message = 'Email verified! You can now <a href="login.php">login</a>.';
    } else {
        $message = 'Invalid or expired verification link.';
    }
} else {
    $message = 'No verification token provided.';
}

$_title = 'Email Verification';
include '../../layout/_head.php';
?>

<div class="card" style="max-width:400px;margin:5% auto;background:#d8c8bf;padding:20px;">
    <p><?= $message ?></p>
</div>

<?php include '../../layout/_foot.php'; ?>