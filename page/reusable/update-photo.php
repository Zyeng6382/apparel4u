<?php
require '_base.php';

$userId = $_SESSION['user_id'] ?? null;

if (!$userId) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

if (!isset($_FILES['photo'])) {
    echo json_encode(['success' => false, 'message' => 'No file']);
    exit;
}

$file = $_FILES['photo'];

$allowed = ['image/jpeg', 'image/png', 'image/webp'];
if (!in_array($file['type'], $allowed)) {
    echo json_encode(['success' => false, 'message' => 'Invalid image type']);
    exit;
}

$ext = pathinfo($file['name'], PATHINFO_EXTENSION);
$filename = 'user_' . $userId . '_' . time() . '.' . $ext;

$path = '/uploads/users/' . $filename;
$target = $_SERVER['DOCUMENT_ROOT'] . $path;

if (!move_uploaded_file($file['tmp_name'], $target)) {
    echo json_encode(['success' => false, 'message' => 'Upload failed']);
    exit;
}

// ✅ DB update
$stmt = $_db->prepare("UPDATE users SET profile_photo = ? WHERE user_id = ?");
$stmt->execute([$path, $userId]);

echo json_encode([
    'success' => true,
    'url' => $path
]);
