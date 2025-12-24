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

// Auto login via Remember Me cookie
// Cookie-based auto login (NO DATABASE)
$currentPage = basename($_SERVER['PHP_SELF']);

if (
    $currentPage !== 'logout.php' &&
    !isset($_SESSION['user_id']) &&
    isset($_COOKIE['user_id'], $_COOKIE['role'], $_COOKIE['email'])
) {
    $_SESSION['user_id'] = $_COOKIE['user_id'];
    $_SESSION['role']    = $_COOKIE['role'];
    $_SESSION['email']   = $_COOKIE['email'];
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

// Validation
function is_email($value)
{
    $value = trim($value);
    return filter_var($value, FILTER_VALIDATE_EMAIL) !== false;
}

function is_phone($value)
{
    $clean_number = preg_replace('/[\s\-\(\)]+/', '', $value);
    return preg_match('/^(\+?6)?(01)[0-46-9][0-9]{7,8}$/', $clean_number);
}

function is_pin($value)
{
    $value = trim($value);
    return preg_match('/^\d{6}$/', $value);
}

function is_strong_password($value)
{
    if (strlen($value) < 8) return false;

    if (!preg_match("#[0-9]+#", $value)) return false;

    if (!preg_match("#[A-Z]+#", $value)) return false;

    if (!preg_match("#[a-z]+#", $value)) return false;

    return true;
}

function is_date($value, $format = 'Y-m-d')
{
    $d = DateTime::createFromFormat($format, $value);
    return $d && $d->format($format) === $value;
}

function get_active_cart_count()
{
    global $_db;

    if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
        return 0;
    }

    $valid_count = 0;

    $sql = "SELECT pv.product_status, pv.product_qty 
            FROM product_variant pv
            JOIN product_color pc ON pv.color_id = pc.color_id
            WHERE pv.product_id = ? 
            AND pc.color_name = ? 
            AND pv.size = ? 
            LIMIT 1";

    $stmt = $_db->prepare($sql);

    foreach ($_SESSION['cart'] as $item) {
        $stmt->execute([
            $item['product_id'],
            $item['color'],
            $item['size']
        ]);

        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($result && $result['product_status'] === 'Active' && $result['product_qty'] > 0) {
            $valid_count += $item['qty'];
        }
    }

    return $valid_count;
}

//phpmailer setup
require_once __DIR__ . '/library/PHPMailer/src/Exception.php';
require_once __DIR__ . '/library/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/library/PHPMailer/src/SMTP.php';
