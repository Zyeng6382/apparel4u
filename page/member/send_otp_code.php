<?php
session_start();
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['target']) && isset($_POST['type'])) {
    $target = $_POST['target']; // 这里的 target 可能是邮箱，也可能是电话
    $type = $_POST['type'];     // 'email' 或 'phone'
    
    // 生成验证码
    $otp = rand(100000, 999999);
    
    // 根据类型分发逻辑
    if ($type === 'email') {
        // --- 邮箱逻辑 ---
        $_SESSION['temp_email_otp'] = $otp;      // 存入邮箱专用的 session
        $_SESSION['temp_email_target'] = $target;

        // 发送邮件 (本地测试用 file_put_contents，上线改回 mail)
        // mail($target, "Code", "Your code: $otp"); 
        
        // 为了方便你测试，邮箱也写入 log 吧 (或者你自己改回 mail)
        file_put_contents('otp_log.txt', "[Email] To $target: Code $otp\n", FILE_APPEND);

    } elseif ($type === 'phone') {
        // --- 电话逻辑 ---
        $_SESSION['temp_phone_otp'] = $otp;      // 存入电话专用的 session
        $_SESSION['temp_phone_target'] = $target;

        // 写入 log 文件模拟发短信
        file_put_contents('otp_log.txt', "[SMS] To $target: Code $otp\n", FILE_APPEND);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Invalid type']);
        exit;
    }

    echo json_encode(['status' => 'success']);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request']);
}
?>