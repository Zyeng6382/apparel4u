<?php
require '../../_base.php';
header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    echo json_encode(['success' => false, 'message' => 'No data received']);
    exit;
}

$name = trim($input['name']);
$code = strtoupper(trim($input['code']));

if (preg_match('/[0-9]/', $name) || preg_match('/[0-9]/', $code)) {
    echo json_encode(['success' => false, 'message' => 'Numbers are not allowed in Name or Code!']);
    exit;
}

try {
    $check = $_db->prepare("SELECT color_id FROM product_color WHERE color_code = ? OR color_name = ?");
    $check->execute([$code, $name]);
    if ($check->rowCount() > 0) {
        echo json_encode(['success' => false, 'message' => 'This Color Name or Code already exists!']);
        exit;
    }
    $stmt = $_db->prepare("INSERT INTO product_color (color_name, color_code) VALUES (?, ?)");
    $stmt->execute([$name, $code]);

    echo json_encode(['success' => true]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Database Error: ' . $e->getMessage()]);
}
