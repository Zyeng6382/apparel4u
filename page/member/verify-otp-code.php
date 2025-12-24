<?php
require '../../_base.php';

auth('Admin', 'Customer');

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['otp']) && isset($_POST['type'])) {
    $user_otp = $_POST['otp'];
    $type = $_POST['type']; // 'email' or 'phone'

    $session_otp = null;

    if ($type === 'email') {
        $session_otp = isset($_SESSION['temp_email_otp']) ? $_SESSION['temp_email_otp'] : null;
    } elseif ($type === 'phone') {
        $session_otp = isset($_SESSION['temp_phone_otp']) ? $_SESSION['temp_phone_otp'] : null;
    }

    if ($session_otp && $user_otp == $session_otp) {
        if ($type === 'email') {
            $_SESSION['email_verified_status'] = true;
        } elseif ($type === 'phone') {
            $_SESSION['phone_verified_status'] = true;
        }

        echo json_encode(['status' => 'success']);
    } else {
        echo json_encode(['status' => 'error']);
    }
}
