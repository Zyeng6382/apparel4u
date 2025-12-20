<?php
session_start();
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['otp']) && isset($_POST['type'])) {
    $user_otp = $_POST['otp'];
    $type = $_POST['type']; // 'email' 或 'phone'

    $session_otp = null;

    // 1. 根据类型取出对应的 Session 验证码
    if ($type === 'email') {
        $session_otp = isset($_SESSION['temp_email_otp']) ? $_SESSION['temp_email_otp'] : null;
    } elseif ($type === 'phone') {
        $session_otp = isset($_SESSION['temp_phone_otp']) ? $_SESSION['temp_phone_otp'] : null;
    }

    // 2. 进行比对
    if ($session_otp && $user_otp == $session_otp) {
        
        // 验证成功，设置对应的成功标记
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
?>