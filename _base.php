<?php
date_default_timezone_set('Asia/Kuala_Lumpur');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database setup
$_db = new PDO('mysql:dbname=apparel4u', 'root', '', [
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_OBJ,
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
]);

// Redirect to URL
function redirect($url = null)
{
    $url ??= $_SERVER['REQUEST_URI'];
    header("Location: $url");
    exit();
}

// Global auth user data
$_user = [
    'id'    => $_SESSION['user_id'] ?? null,
    'role'  => $_SESSION['role'] ?? null,
    'email' => $_SESSION['email'] ?? null,
];

function auth($role = null)
{
    if (empty($_SESSION['user_id'])) {
        redirect('/Apparel4U/page/security/login.php');
        exit;
    }

    // Optional role check
    if ($role && $_SESSION['role'] !== $role) {
        redirect('/Apparel4U/page/security/login.php');
        exit;
    }

    return $_SESSION['role'];
}

// Generate new ID with prefix
function generate_new_id($table, $column, $prefix)
{
    global $_db;
    $totalLength = 7;

    $sql = "SELECT MAX($column) as max_id FROM $table WHERE $column LIKE '$prefix%'";
    $stmt = $_db->query($sql);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    $max_id = $row['max_id'];

    if (!$max_id) {
        $padLength = $totalLength - strlen($prefix);
        return $prefix . str_pad('1', $padLength, '0', STR_PAD_LEFT);
    }

    $numberPart = substr($max_id, strlen($prefix));
    $val = intval($numberPart);
    $padLength = $totalLength - strlen($prefix);

    return $prefix . str_pad($val + 1, $padLength, '0', STR_PAD_LEFT);
}

//phpmailer setup
require_once __DIR__ . '/library/PHPMailer/src/Exception.php';
require_once __DIR__ . '/library/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/library/PHPMailer/src/SMTP.php';
