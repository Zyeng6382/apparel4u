<?php
require '../../_base.php';

auth('Admin', 'Customer');

header('Content-Type: application/json');

$id = $_POST['id'] ?? null;
$table = $_POST['table'] ?? null;
$idColumn = $_POST['idColumn'] ?? null;
$photoColumn = $_POST['photoColumn'] ?? null;
$folder = $_POST['folder'] ?? '/uploads/default';

if (!$id || !$table || !$idColumn || !$photoColumn) {
    echo json_encode(['success' => false, 'message' => 'Missing required parameters']);
    exit;
}

// sanitize folder
$folder = preg_replace('#[^a-zA-Z0-9/_-]#', '', $folder);

function upload_and_update_photo($fileKey, $table, $idColumn, $idValue, $photoColumn, $folder)
{
    global $_db;

    if (!isset($_FILES[$fileKey]) || $_FILES[$fileKey]['error'] !== 0) {
        return ['success' => false, 'message' => 'No file uploaded or upload error'];
    }

    $file = $_FILES[$fileKey];
    $allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];

    if (!in_array($file['type'], $allowedTypes)) {
        return ['success' => false, 'message' => 'Invalid image type'];
    }

    // Ensure folder exists
    $targetDir = $_SERVER['DOCUMENT_ROOT'] . $folder . '/';

    if (!is_dir($targetDir)) mkdir($targetDir, 0777, true);

    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid() . '.' . $ext;
    $target = $targetDir . $filename;

    if (!move_uploaded_file($file['tmp_name'], $target)) {
        return ['success' => false, 'message' => 'Failed to move uploaded file'];
    }

    // Update DB
    $stmt = $_db->prepare("UPDATE `$table` SET `$photoColumn` = ? WHERE `$idColumn` = ?");

    if (!$stmt->execute([$folder . '/' . $filename, $idValue])) {
        return ['success' => false, 'message' => 'Failed to update database'];
    }

    return ['success' => true, 'url' => $folder . '/' . $filename];
}

// Call reusable function
$result = upload_and_update_photo(
    fileKey: 'photo',
    table: $table,
    idColumn: $idColumn,
    idValue: $id,
    photoColumn: $photoColumn,
    folder: $folder
);

echo json_encode($result);
