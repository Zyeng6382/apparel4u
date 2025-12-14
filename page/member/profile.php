<?php

include '../../_base.php'; 

// --- 1. MOCK LOGIN (Demo User: Jun Wei Goh) ---
$current_user_id = 'CUS-025'; 

// --- 2. HANDLE ORDER CANCELLATION ---
$cancel_msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_order_id'])) {
    $oid_to_cancel = $_POST['cancel_order_id'];
    
    // Validate that order belongs to user AND is Preparing
    $stmt = $_db->prepare("UPDATE delivery d 
                           JOIN `order` o ON d.order_id = o.order_id 
                           JOIN cart c ON o.cart_id = c.cart_id
                           SET d.status = 'Cancelled' 
                           WHERE d.order_id = ? AND d.status = 'Preparing' AND c.customer_id = ?");
    $stmt->execute([$oid_to_cancel, $current_user_id]);
    
    if ($stmt->rowCount() > 0) {
        $cancel_msg = "Order #$oid_to_cancel has been successfully cancelled.";
    } else {
        $cancel_msg = "Unable to cancel order. It may have already been shipped.";
    }
}

// --- 3. FETCH USER DATA ---
$stmt = $_db->prepare("SELECT * FROM customer WHERE customer_id = ?");
$stmt->execute([$current_user_id]);
$user = $stmt->fetch();

// --- 4. FETCH ADDRESSES ---
$stmt = $_db->prepare("
    SELECT a.* FROM customer_address ca
    JOIN address a ON ca.address_id = a.address_id
    WHERE ca.customer_id = ?
");
$stmt->execute([$current_user_id]);
$addresses = $stmt->fetchAll();

// --- 5. FETCH ORDERS ---
$stmt = $_db->prepare("
    SELECT o.order_id, o.date_time, o.total_amount, o.total_qty, d.status as delivery_status
    FROM `order` o
    JOIN cart c ON o.cart_id = c.cart_id
    LEFT JOIN delivery d ON o.order_id = d.order_id
    WHERE c.customer_id = ?
    ORDER BY o.date_time DESC
");
$stmt->execute([$current_user_id]);
$orders = $stmt->fetchAll();

// --- 6. FETCH WISHLIST PRODUCTS ---
$stmt = $_db->prepare("
    SELECT p.product_id, p.name, p.price,
    (SELECT image_url FROM image WHERE product_id = p.product_id LIMIT 1) as image
    FROM wishlist w
    JOIN product p ON w.product_id = p.product_id
    WHERE w.customer_id = ?
");
$stmt->execute([$current_user_id]);
$wishlist_items = $stmt->fetchAll();

$_title = 'My Profile | Apparel4U';
include '../../layout/shop_header.php'; 
?>

<div class="shop-wrapper" style="background-color: #fafafa;">

    <div class="profile-layout">
        
        <aside class="profile-sidebar">
            <div class="user-badge">
                <div class="user-avatar">
                    <?php echo strtoupper(substr($user->first_name, 0, 1)); ?>
                </div>
                <h3 style="margin: 10px 0 5px;"><?php echo $user->first_name . ' ' . $user->last_name; ?></h3>
                <span style="color: #FFD700; font-weight:bold; font-size:12px; letter-spacing:1px; text-transform: uppercase;">
                    <i class="fa-solid fa-crown"></i> <?php echo $user->membership_lvl; ?> Member
                </span>
            </div>
            
            <nav class="profile-nav">
                <a href="#info" onclick="scrollToSection('info')"><i class="fa-regular fa-user"></i> My Details</a>
                <a href="#address" onclick="scrollToSection('address')"><i class="fa-solid fa-location-dot"></i> Address Book</a>
                <a href="#wishlist" onclick="scrollToSection('wishlist')"><i class="fa-solid fa-heart"></i> My Wishlist</a>
                <a href="#orders" onclick="scrollToSection('orders')"><i class="fa-solid fa-box-open"></i> Order History</a>
                <a href="#" style="color:#c62828; margin-top:10px; border-top:1px solid #f0f0f0;">
                    <i class="fa-solid fa-right-from-bracket"></i> Logout
                </a>
            </nav>
        </aside>

        <main class="profile-content">
            
            <section id="info" class="content-section">
                <h2 class="section-title">Personal Information</h2>
                <div class="info-grid">
                    <div class="info-box">
                        <label>First Name</label>
                        <div><?php echo $user->first_name; ?></div>
                    </div>
                    <div class="info-box">
                        <label>Last Name</label>
                        <div><?php echo $user->last_name; ?></div>
                    </div>
                    <div class="info-box">
                        <label>Email Address</label>
                        <div><?php echo $user->email; ?></div>
                    </div>
                    <div class="info-box">
                        <label>Phone Number</label>
                        <div><?php echo $user->contact_no; ?></div>
                    </div>
                    <div class="info-box">
                        <label>Gender</label>
                        <div><?php echo ($user->gender == 'M') ? 'Male' : 'Female'; ?></div>
                    </div>
                    <div class="info-box">
                        <label>Date of Birth</label>
                        <div><?php echo $user->dob; ?></div>
                    </div>
                </div>
            </section>

            <section id="address" class="content-section">
                <h2 class="section-title">Address Book</h2>
                
                <?php if(!empty($addresses)): ?>
                    <div class="address-grid">
                        <?php foreach($addresses as $addr): ?>
                            <div class="address-card">
                                <div class="addr-header">
                                    <strong style="color:#5e3f44;"><?php echo $addr->address_type; ?></strong>
                                    <i class="fa-solid fa-map-pin" style="color:#ccc;"></i>
                                </div>
                                <p style="margin: 0; color: #555; font-size: 14px; line-height: 1.6;">
                                    <?php echo $addr->house_no . ', ' . $addr->street_line; ?><br>
                                    <?php echo $addr->postal_code . ' ' . $addr->city; ?><br>
                                    <?php echo $addr->state; ?>
                                </p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p style="color:#999;">No addresses saved.</p>
                <?php endif; ?>
            </section>

           <section id="wishlist" class="content-section">
                <h2 class="section-title">My Wishlist</h2>

                <?php if(!empty($wishlist_items)): ?>
                    <div class="product-grid" style="grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 20px;">
                        
                        <?php 
                        $i = 0; 
                        foreach ($wishlist_items as $p): 
                            $i++;
                            $img = $p->image ? $p->image : '../../image/testjeans.jpg'; 
                            
                            // Hide items > 3 by default
                            $display_style = ($i > 3) ? 'display: none;' : '';
                            $extra_class   = ($i > 3) ? 'extra-wishlist-item' : '';
                        ?>
                            <a href="product_detail.php?id=<?php echo $p->product_id; ?>" 
                               class="product-card <?php echo $extra_class; ?>" 
                               style="<?php echo $display_style; ?> transition: opacity 0.3s ease;">
                               
                               <div class="card-image" style="background: #eee url('<?php echo $img; ?>') center/cover; height: 250px;">
                                    <button class="wishlist-btn active" 
                                            onclick="toggleWishlist(event, '<?php echo $p->product_id; ?>', this)"
                                            title="Remove from Wishlist">
                                        <i class="fa-solid fa-heart" style="color: #dc3545;"></i>
                                    </button>
                                </div>
                                <div class="card-info">
                                    <div class="card-title" style="font-size:14px;"><?php echo $p->name; ?></div>
                                    <div class="card-price" style="font-size:14px;">RM <?php echo number_format($p->price, 2); ?></div>
                                </div>
                            </a>

                        <?php endforeach; ?>
                    </div>

                    <?php if (count($wishlist_items) > 3): ?>
                        <div style="text-align: center; margin-top: 20px;">
                            <button id="seeAllWishlistBtn" 
                                    class="see-all-btn" 
                                    onclick="toggleWishlistVisibility(this)" 
                                    data-expanded="false" 
                                    style="cursor: pointer;">
                                See All Wishlist
                            </button>
                        </div>
                    <?php endif; ?>

                <?php else: ?>
                    <div style="text-align:center; padding:40px; color:#999;">
                        <i class="fa-regular fa-heart" style="font-size:40px; margin-bottom:15px; color:#ddd;"></i>
                        <p>Your wishlist is empty.</p>
                        <a href="dashboard.php" style="color:#5e3f44; font-weight:bold; font-size:13px;">Explore Products</a>
                    </div>
                <?php endif; ?>
            </section>

            <section id="orders" class="content-section">
                <h2 class="section-title">Order History</h2>
                
                <?php if(!empty($cancel_msg)): ?>
                    <div class="alert-success">
                        <i class="fa-solid fa-circle-info"></i> <?php echo $cancel_msg; ?>
                    </div>
                <?php endif; ?>

                <?php if(!empty($orders)): ?>
                    <?php foreach($orders as $o): ?>
                        <div class="order-card">
                            <div class="order-header">
                                <div class="order-meta">
                                    <strong style="color:#333;">#<?php echo $o->order_id; ?></strong>
                                    <span><?php echo date('d M Y', strtotime($o->date_time)); ?></span>
                                    <span><?php echo $o->total_qty; ?> Items</span>
                                </div>
                                <span class="status-badge status-<?php echo $o->delivery_status; ?>">
                                    <?php echo $o->delivery_status ? $o->delivery_status : 'Processing'; ?>
                                </span>
                            </div>
                            
                            <div class="order-body">
                                <?php
                                    $stmt_items = $_db->prepare("
                                        SELECT p.name, oi.order_qty
                                        FROM order_item oi 
                                        JOIN product p ON oi.product_id = p.product_id 
                                        WHERE oi.order_id = ?
                                    ");
                                    $stmt_items->execute([$o->order_id]);
                                    $items = $stmt_items->fetchAll();
                                ?>
                                <ul class="order-items">
                                    <?php foreach($items as $i): ?>
                                        <li>
                                            <span><?php echo $i->name; ?></span>
                                            <span style="color:#888;">x<?php echo $i->order_qty; ?></span>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>

                                <div class="order-footer">
                                    <div class="total-price">Total: RM <?php echo number_format($o->total_amount, 2); ?></div>
                                    
                                    <?php if($o->delivery_status === 'Preparing'): ?>
                                        <form method="POST" onsubmit="return confirm('Confirm cancellation of Order #<?php echo $o->order_id; ?>?');">
                                            <input type="hidden" name="cancel_order_id" value="<?php echo $o->order_id; ?>">
                                            <button type="submit" class="btn-cancel">Cancel Order</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div style="text-align:center; padding:30px; color:#999;">No orders found.</div>
                <?php endif; ?>
            </section>

        </main>
    </div>
</div>

<?php include '../../layout/_foot.php'; ?>