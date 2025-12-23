<?php
require '_base.php';
header('Content-Type: application/json');

$id = $_POST['id'] ?? null;
if (!$id) {
    echo json_encode(['success' => false, 'message' => 'Missing ID']);
    exit;
}

// 🔐 Optional security check
// if ($id != $_SESSION['user_id'] && !is_admin()) {
//     exit(json_encode(['success'=>false,'message'=>'Permission denied']));
// }

$result = upload_and_update_photo(
    fileKey: 'photo',
    table: 'users',
    idColumn: 'user_id',
    idValue: $id,
    photoColumn: 'profile_photo',
    folder: '/uploads/users'
);

echo json_encode($result);
