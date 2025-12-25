<?php
require '../../_base.php';

auth('Customer');

// 1. LOAD STRIPE LIBRARY
require_once '../../library/stripe-php/init.php';

// 2. SET API KEY
\Stripe\Stripe::setApiKey('STRIPE_SECRET_REMOVED');

$checkout_mode = $_POST['checkout_mode'] ?? 'cart'; 
$fullname = $_POST['fullname'] ?? 'Customer';
$address  = $_POST['address'] ?? '';
$keys_str = $_POST['purchased_keys'] ?? '';
$discount = floatval($_POST['discount_amount'] ?? 0);
$voucher_code = $_POST['voucher_code'] ?? 'DISCOUNT';

$line_items = [];


if ($checkout_mode == 'buy_now') {
    // --- Buy Now ---
    if (isset($_SESSION['direct_checkout_item'])) {
        $item = $_SESSION['direct_checkout_item'];

        $unit_amount = (int) round($item['price'] * 100);
        $color = $item['color'] ?? '-';
        $size  = $item['size'] ?? '-';
        $variant_desc = "Color: $color | Size: $size";
        $line_items[] = [
            'price_data' => [
                'currency' => 'myr',
                'product_data' => [
                    'name' => $item['name'],
                    'description' => $variant_desc,
                ],
                'unit_amount' => $unit_amount,
            ],
            'quantity' => $item['qty'],
        ];
    }
} else {
    // Cart Checkout 
    $keys_arr = explode(',', $keys_str);
    
    $db_cart_items = [];
    $userId = $_user['id']; 

    $stmt = $_db->prepare("SELECT cart_id FROM cart WHERE customer_id = ? LIMIT 1");
    $stmt->execute([$userId]);
    $myCartId = $stmt->fetchColumn();

    if ($myCartId) {
        $sql = "SELECT 
                    ci.cart_qty as qty, 
                    p.product_id, p.name, p.price,
                    pc.color_name as color, pv.size
                FROM cart_item ci
                JOIN product p ON ci.product_id = p.product_id
                JOIN product_variant pv ON ci.variant_id = pv.variant_id
                JOIN product_color pc ON pv.color_id = pc.color_id
                WHERE ci.cart_id = ?";
        
        $stmt = $_db->prepare($sql);
        $stmt->execute([$myCartId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as $row) {
            $key = $row['product_id'] . '_' . $row['color'] . '_' . $row['size'];
            
            $db_cart_items[$key] = [
                'name'  => $row['name'],
                'price' => (float)$row['price'],
                'color' => $row['color'],
                'size'  => $row['size'],
                'qty'   => (int)$row['qty']
            ];
        }
    }

    foreach ($keys_arr as $key) {
        if (isset($db_cart_items[$key])) {
            $item = $db_cart_items[$key];
    
            $unit_amount = (int) round($item['price'] * 100);
            
            $color = $item['color'] ?? '-';
            $size  = $item['size'] ?? '-';
    
            $variant_desc = "Color: $color | Size: $size";
    
            $line_items[] = [
                'price_data' => [
                    'currency' => 'myr',
                    'product_data' => [
                        'name' => $item['name'],
                        'description' => $variant_desc, 
                    ],
                    'unit_amount' => $unit_amount,
                ],
                'quantity' => $item['qty'],
            ];
        }
    }
}

// ADD SHIPPING FEE
$line_items[] = [
    'price_data' => [
        'currency' => 'myr',
        'product_data' => ['name' => 'Shipping Fee'],
        'unit_amount' => 1000, // RM 10.00
    ],
    'quantity' => 1,
];

// HANDLE DISCOUNT
$coupon_id = null;

if ($discount > 0) {
    try {
        $coupon = \Stripe\Coupon::create([
            'amount_off' => (int) round($discount * 100),
            'currency'   => 'myr',
            'duration'   => 'once',
            'name'       => 'Voucher: ' . $voucher_code
        ]);

        $coupon_id = $coupon->id;
    } catch (Exception $e) {
    }
}

// CREATE CHECKOUT SESSION
$domain = "http://localhost/Apparel4U/page/payment";

$session_params = [
    'payment_method_types' => ['card'],
    'line_items' => $line_items,
    'mode' => 'payment',
    'success_url' => $domain . '/stripe-success.php?session_id={CHECKOUT_SESSION_ID}&fullname=' . urlencode($fullname) . '&address=' . urlencode($address) . '&keys=' . $keys_str . '&discount=' . $discount . '&voucher=' . urlencode($voucher_code) . '&mode=' . $checkout_mode,
    'cancel_url' => $domain . '/../cart/cart.php',
];

if ($coupon_id) {
    $session_params['discounts'] = [[
        'coupon' => $coupon_id,
    ]];
}

try {
    $checkout_session = \Stripe\Checkout\Session::create($session_params);

    header("HTTP/1.1 303 See Other");
    redirect($checkout_session->url);
} catch (Error $e) {
    echo "Error: " . $e->getMessage();
} catch (\Stripe\Exception\ApiErrorException $e) {
    echo "Stripe Error: " . $e->getMessage();
}
?>