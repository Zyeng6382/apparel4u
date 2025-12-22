<?php
// save_pdf.php

// 使用 __DIR__ 自动获取当前 save_pdf.php 所在的绝对路径
// 结果会自动变成: C:\xampp\htdocs\Apparel4U\image\invoice\
$target_dir = __DIR__ . "/image/invoice/";

// 检查并创建文件夹
if (!file_exists($target_dir)) {
    // true 表示允许创建多级目录 (比如 image 不存在也能创建)
    if (!mkdir($target_dir, 0777, true)) {
        die("Error: Failed to create directory at: " . $target_dir);
    }
}

if (isset($_FILES['pdf_file'])) {
    $filename = $_POST['filename']; 
    $target_file = $target_dir . basename($filename);

    if (move_uploaded_file($_FILES['pdf_file']['tmp_name'], $target_file)) {
        echo "Success: File saved to " . $target_file;
    } else {
        echo "Error: Move failed. Check permissions.";
    }
} else {
    echo "Error: No file received.";
}
?>