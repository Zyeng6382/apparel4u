<?php
require '../../_base.php';

auth('Admin', 'Customer');

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['target']) && isset($_POST['type'])) {
    $target = $_POST['target'];
    $type = $_POST['type'];

    // Random 6 digit verify code
    $otp = rand(100000, 999999);

    if ($type === 'email') {
        // --- Email ---
        $_SESSION['temp_email_otp'] = $otp;
        $_SESSION['temp_email_target'] = $target;

        file_put_contents('otp-log.txt', "[Email] To $target: Code $otp\n", FILE_APPEND);
    } elseif ($type === 'phone') {
        // --- Phone ---
        $_SESSION['temp_phone_otp'] = $otp;      // 存入电话专用的 session
        $_SESSION['temp_phone_target'] = $target;

        // 写入 log 文件模拟发短信
        file_put_contents('otp-log.txt', "[SMS] To $target: Code $otp\n", FILE_APPEND);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Invalid type']);
        exit;
    }

    echo json_encode(['status' => 'success']);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request']);
}
