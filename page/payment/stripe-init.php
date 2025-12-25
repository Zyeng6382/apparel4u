<?php
require '../../_base.php';

auth('Customer');

// 1. LOAD STRIPE LIBRARY
require_once '../../library/stripe-php/init.php';

// 2. SET API KEY
\Stripe\Stripe::setApiKey('STRIPE_SECRET_REMOVED');

// 3. GET DATA
$fullname = $_POST['fullname'] ?? 'Customer';
$address  = $_POST['address'] ?? '';
$keys_str = $_POST['purchased_keys'] ?? '';
$discount = floatval($_POST['discount_amount'] ?? 0);
$voucher_code = $_POST['voucher_code'] ?? 'DISCOUNT';
$keys_arr = explode(',', $keys_str);

// 4. PREPARE LINE ITEMS
$line_items = [];

foreach ($keys_arr as $key) {
    if (isset($_SESSION['cart'][$key])) {
        $item = $_SESSION['cart'][$key];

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

// 5. ADD SHIPPING FEE
$line_items[] = [
    'price_data' => [
        'currency' => 'myr',
        'product_data' => ['name' => 'Shipping Fee'],
        'unit_amount' => 1000, // RM 10.00
    ],
    'quantity' => 1,
];

// 6. HANDLE DISCOUNT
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

// 7. CREATE CHECKOUT SESSION
$domain = "http://localhost/Apparel4U/page/payment";

$session_params = [
    'payment_method_types' => ['card'],
    'line_items' => $line_items,
    'mode' => 'payment',
    'success_url' => $domain . '/stripe-success.php?session_id={CHECKOUT_SESSION_ID}&fullname=' . urlencode($fullname) . '&address=' . urlencode($address) . '&keys=' . $keys_str . '&discount=' . $discount . '&voucher=' . urlencode($voucher_code),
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
