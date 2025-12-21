<style>
    .member-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 20px;
    }

    .member-card {
        border: 1px solid #eee;
        border-radius: 8px;
        padding: 20px;
        background: #fff;
        text-align: center;
    }

    .member-card.active {
        border: 2px solid #FFD700;
        background: #fffbea;
    }

    .member-benefit {
        color: #555;
        font-size: 14px;
        margin: 10px 0;
    }

    .upgrade-price {
        font-size: 14px;
        margin-bottom: 10px;
    }

    .current-label {
        color: #28a745;
        font-weight: bold;
    }

    .disabled-label {
        color: #aaa;
        font-size: 13px;
    }
</style>
<?php
// --- 1. MOCK LOGIN  ---
$current_user_id = 'CUS-006';

// Calculate upgrade cost
function calculateUpgradeCost($current, $target, $levels, $prices)
{
    $total = 0;
    $start = array_search($current, $levels);
    $end   = array_search($target, $levels);

    for ($i = $start + 1; $i <= $end; $i++) {
        $total += $prices[$levels[$i]];
    }
    return $total;
}
?>

<?php

include '../../_base.php';

// Handle Profile Update
// $update_msg = '';
// if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
//     // 1. Get data from form
//     $u_fname   = trim($_POST['first_name']);
//     $u_lname   = trim($_POST['last_name']);
//     $u_email   = trim($_POST['email']);
//     $u_phone   = trim($_POST['contact_no']);

//     // 2. Simple Validation (Optional: Add regex for email/phone here)
//     if ($u_fname && $u_lname && $u_email && $u_phone) {
//         try {
//             // 3. Update Database
//             $sql = "UPDATE customer SET 
//                     first_name = ?, 
//                     last_name = ?, 
//                     email = ?, 
//                     contact_no = ? 
//                     WHERE customer_id = ?";

//             $stmt = $_db->prepare($sql);
//             $stmt->execute([$u_fname, $u_lname, $u_email, $u_phone, $current_user_id]);

//             $update_msg = "Profile updated successfully!";
//         } catch (Exception $e) {
//             $update_msg = "Error updating profile: " . $e->getMessage();
//         }
//     } else {
//         $update_msg = "Please fill in all required fields.";
//     }
// }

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

// Initialize variable to avoid "undefined variable" errors
$update_msg = ''; // Initialize empty

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {

    // 1. Get new data from form and Trim whitespace
    $u_fname = trim($_POST['first_name']);
    $u_lname = trim($_POST['last_name']);
    $u_email = trim($_POST['email']);
    $u_phone = trim($_POST['contact_no']);

    // 2. CHECK: Compare New Data vs Existing Database Data ($user)
    // We check if everything is exactly the same
    if (
        $u_fname == $user->first_name &&
        $u_lname == $user->last_name &&
        $u_email == $user->email &&
        $u_phone == $user->contact_no
    ) {

        // No changes detected. 
        // We leave $update_msg empty, so no alert appears.
        $update_msg = '';
    } else {
        // 3. Changes detected! Proceed with Validation and Update.

        if ($u_fname && $u_lname && $u_email && $u_phone) {
            try {
                $sql = "UPDATE customer SET 
                        first_name = ?, 
                        last_name = ?, 
                        email = ?, 
                        contact_no = ? 
                        WHERE customer_id = ?";

                $stmt = $_db->prepare($sql);
                $stmt->execute([$u_fname, $u_lname, $u_email, $u_phone, $current_user_id]);

                $update_msg = "Profile updated successfully!";

                // IMPORTANT: Update the $user object immediately so the form shows the new data
                $user->first_name = $u_fname;
                $user->last_name  = $u_lname;
                $user->email      = $u_email;
                $user->contact_no = $u_phone;
            } catch (Exception $e) {
                $update_msg = "Error updating profile: " . $e->getMessage();
            }
        } else {
            $update_msg = "Please fill in all required fields.";
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $new_email = $_POST['email'];

    // 如果邮箱发生了改变
    if ($new_email != $user->email) {
        // 检查后端 Session 标记，确保用户不仅仅是修改了前端 JS，而是真的通过了 verify_otp_code.php
        if (!isset($_SESSION['email_verified_status']) || $_SESSION['email_verified_status'] !== true) {
            die("Error: You must verify your new email address first.");
        }

        // 还要检查 Session 中验证的邮箱是否和现在提交的邮箱一致 (防止用户验证了邮箱A，然后偷偷改成邮箱B提交)
        if ($_SESSION['temp_email_target'] !== $new_email) {
            die("Error: The verified email does not match the submitted email.");
        }
    }

    // ... 执行数据库更新代码 ...

    // 更新完成后清除 session 标记
    unset($_SESSION['email_verified_status']);
    unset($_SESSION['temp_email_otp']);
}

include '../../layout/_head.php';
include '../../layout/_shop-header.php';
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
                <a href="../delivery/customer-delivery.php">
                    <i class="fa-solid fa-box-open"></i> View All Orders
                </a>

                <a href="#member" onclick="scrollToSection('orders')"><i class="fa-solid fa-crown"></i> Member</a>
                <a href="#" style="color:#c62828; margin-top:10px; border-top:1px solid #f0f0f0;">
                    <i class="fa-solid fa-right-from-bracket"></i> Logout
                </a>
            </nav>
        </aside>

        <main class="profile-content">

            <!-- <section id="info" class="content-section">

                <?php //if (!empty($update_msg)): 
                ?>
                    <div class="alert-success">
                        <i class="fa-solid fa-check-circle"></i> <?php echo $update_msg; ?>
                    </div>
                <?php //endif; 
                ?>

                <div id="headerActions" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
                    <h2 class="section-title" style="margin-bottom: 0; border:none;">Personal Information</h2>

                    <button type="button" class="btn-edit-profile" onclick="toggleEdit(true)">
                        <i class="fa-solid fa-pen"></i> Edit Profile
                    </button>

                    <div class="action-buttons">
                        <button type="button" class="btn-cancel-edit" onclick="toggleEdit(false)">Cancel</button>
                        <button type="submit" form="profileForm" class="btn-save">Save</button>
                    </div>
                </div>

                <form id="profileForm" method="POST" action="#info">
                    <input type="hidden" name="update_profile" value="1">

                    <div id="personalInfoGrid" class="info-grid">

                        <div class="info-box">
                            <label>First Name</label>
                            <div class="field-container">
                                <span class="view-text"><?php //echo htmlspecialchars($user->first_name); 
                                                        ?></span>
                                <input type="hidden" name="first_name" class="edit-input"
                                    value="<?php //echo htmlspecialchars($user->first_name); 
                                            ?>" required>
                            </div>
                        </div>

                        <div class="info-box">
                            <label>Last Name</label>
                            <div class="field-container">
                                <span class="view-text"><?php //echo htmlspecialchars($user->last_name); 
                                                        ?></span>
                                <input type="text" name="last_name" class="edit-input"
                                    value="<?php //echo htmlspecialchars($user->last_name); 
                                            ?>" required>
                            </div>
                        </div>

                        <div class="info-box">
                            <label>Email Address</label>
                            <div class="field-container">
                                <span class="view-text"><?php //echo htmlspecialchars($user->email); 
                                                        ?></span>
                                <input type="email" name="email" class="edit-input"
                                    value="<?php //echo htmlspecialchars($user->email); 
                                            ?>" required>
                            </div>
                        </div>

                        <div class="info-box">
                            <label>Phone Number</label>
                            <div class="field-container">
                                <span class="view-text"><?php //echo htmlspecialchars($user->contact_no); 
                                                        ?></span>
                                <input type="text" name="contact_no" class="edit-input"
                                    value="<?php //echo htmlspecialchars($user->contact_no); 
                                            ?>" required>
                            </div>
                        </div>

                        <div class="info-box">
                            <label>Gender</label>
                            <div style="font-weight:500; padding:5px 0; color:#777;">
                                <?php //echo ($user->gender == 'M') ? 'Male' : 'Female'; 
                                ?>
                            </div>
                        </div>

                        <div class="info-box">
                            <label>Date of Birth</label>
                            <div style="font-weight:500; padding:5px 0; color:#777;">
                                <?php //echo $user->dob; 
                                ?>
                            </div>
                        </div>

                    </div>
                </form>
            </section> -->


            <section id="info" class="content-section">
                <?php if (!empty($update_msg)): ?>
                    <div id="statusAlert" class="alert-box success">
                        <i class="fa-solid fa-check-circle"></i> <?php echo $update_msg; ?>
                    </div>
                <?php endif; ?>

                <div class="profile-card">

                    <div class="card-header">
                        <h2 class="section-title">Personal Information</h2>

                        <button type="button" id="editBtn" class="btn btn-primary btn-sm" onclick="toggleEdit(true)">
                            <i class="fa-solid fa-pen"></i> Edit Profile
                        </button>

                        <div id="editActions" class="action-buttons" style="display: none;">
                            <button type="button" class="btn btn-secondary" onclick="toggleEdit(false)">Cancel</button>
                            <button type="submit" form="profileForm" class="btn btn-success">Save Changes</button>
                        </div>
                    </div>

                    <form id="profileForm" method="POST" action="#info">
                        <input type="hidden" name="update_profile" value="1">

                        <div class="profile-grid">

                            <div class="form-group">
                                <label>First Name</label>
                                <div class="input-wrapper">
                                    <span class="view-text"><?php echo htmlspecialchars($user->first_name); ?></span>
                                    <input type="text" name="first_name" class="form-input"
                                        value="<?php echo htmlspecialchars($user->first_name); ?>" required>
                                </div>
                            </div>

                            <div class="form-group">
                                <label>Last Name</label>
                                <div class="input-wrapper">
                                    <span class="view-text"><?php echo htmlspecialchars($user->last_name); ?></span>
                                    <input type="text" name="last_name" class="form-input"
                                        value="<?php echo htmlspecialchars($user->last_name); ?>" required>
                                </div>
                            </div>

                            <!-- <div class="form-group">
                                <label>Email Address</label>
                                <div class="input-wrapper">
                                    <span class="view-text"><?php echo htmlspecialchars($user->email); ?></span>
                                    <input type="email" name="email" class="form-input"
                                        value="<?php echo htmlspecialchars($user->email); ?>" required>
                                </div>
                            </div> -->

                            <div class="form-group">
                                <label>Email Address</label>
                                <div id="emailViewMode" class="input-wrapper">
                                    <span class="view-text"><?php echo htmlspecialchars($user->email); ?></span>
                                </div>

                                <div id="emailEditMode" class="input-wrapper" style="display: none; gap: 10px;">
                                    <input type="email" id="emailInput" name="email" class="form-input"
                                        value="<?php echo htmlspecialchars($user->email); ?>"
                                        data-original="<?php echo htmlspecialchars($user->email); ?>"
                                        required>
                                    <button type="button" id="sendOtpBtn" class="btn-verify" style="display: none;">Verify</button>
                                </div>

                                <div id="otpContainer" style="display: none; margin-top: 10px;">
                                    <label style="font-size: 0.9em; color: #666;">Enter 6-digit code:</label>
                                    <div style="display: flex; gap: 10px;">
                                        <input type="text" id="otpInput" class="form-input" placeholder="123456" maxlength="6" style="width: 120px;">
                                        <button type="button" id="verifyOtpBtn" class="btn-confirm">Confirm</button>
                                    </div>
                                    <span id="otpMessage" style="font-size: 0.9em;"></span>
                                </div>

                                <input type="hidden" id="isEmailVerified" name="isEmailVerified" value="false">
                            </div>

                            <!-- <div class="form-group">
                                <label>Phone Number</label>
                                <div id="phoneViewMode" class="input-wrapper">
                                    <span class="view-text"><?php echo htmlspecialchars($user->contact_no); ?></span>
                                    <input type="text" name="contact_no" class="form-input"
                                        value="<?php echo htmlspecialchars($user->contact_no); ?>" required>
                                </div>
                            </div> -->

                            <div class="form-group">
                                <label>Phone Number</label>

                                <div id="phoneViewMode" class="input-wrapper">
                                    <span class="view-text"><?php echo htmlspecialchars($user->contact_no); ?></span>
                                </div>

                                <div id="phoneEditMode" class="input-wrapper" style="display: none; gap: 10px; align-items: center;">

                                    <input type="text" id="phoneInput" name="contact_no" class="form-input"
                                        value="<?php echo htmlspecialchars($user->contact_no); ?>"
                                        data-original="<?php echo htmlspecialchars($user->contact_no); ?>"
                                        required>

                                    <button type="button" id="sendPhoneOtpBtn" class="btn-verify" style="display: none;">
                                        Verify
                                    </button>
                                </div>

                                <div id="phoneOtpContainer" style="display: none; margin-top: 10px; padding: 10px; background: #f8f9fa; border: 1px solid #ddd;">
                                    <label style="font-size: 0.9em; color: #666;">Enter SMS Code (Check otp_log.txt):</label>
                                    <div style="display: flex; gap: 10px;">
                                        <input type="text" id="phoneOtpInput" class="form-input" placeholder="654321" maxlength="6" style="width: 120px;">
                                        <button type="button" id="verifyPhoneOtpBtn" class="btn-confirm">Confirm</button>
                                    </div>
                                    <span id="phoneOtpMessage" style="font-size: 0.9em; display:block; margin-top:5px;"></span>
                                </div>

                                <input type="hidden" id="isPhoneVerified" name="isPhoneVerified" value="false">
                            </div>

                            <div class="form-group">
                                <label>Gender</label>
                                <div class="input-wrapper">
                                    <span class="static-text">
                                        <?php echo ($user->gender == 'M') ? 'Male' : 'Female'; ?>
                                    </span>
                                </div>
                            </div>

                            <div class="form-group">
                                <label>Date of Birth</label>
                                <div class="input-wrapper">
                                    <span class="static-text">
                                        <?php echo $user->dob; ?>
                                    </span>
                                </div>
                            </div>

                        </div>
                    </form>
                </div>
            </section>

            <section id="address" class="content-section">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                    <h2 class="section-title" style="margin: 0;">Address Book</h2>
                    <button type="button" class="btn btn-primary btn-sm" onclick="openAddressModal()">
                        <i class="fa fa-plus"></i> Add New
                    </button>
                </div>

                <div class="address-grid" id="addressContainer">
                    <?php if (!empty($addresses)): ?>
                        <?php foreach ($addresses as $addr): ?>

                            <div class="address-card" style="position: relative; padding-bottom: 40px;">
                                <div class="addr-header">
                                    <strong style="color:#5e3f44;"><?php echo htmlspecialchars($addr->address_type); ?></strong>
                                    <i class="fa-solid fa-map-pin" style="color:#ccc;"></i>
                                </div>

                                <p style="margin: 0; color: #555; font-size: 14px; line-height: 1.6;">
                                    <?php echo htmlspecialchars($addr->house_no . ', ' . $addr->street_line); ?><br>
                                    <?php echo htmlspecialchars($addr->postal_code . ' ' . $addr->city); ?><br>
                                    <?php echo htmlspecialchars($addr->state); ?>
                                </p>

                                <div class="card-actions" style="position: absolute; bottom: 10px; right: 10px; display: flex; gap: 5px;">
                                    <button type="button" class="btn-icon"
                                        onclick="openAddressModal({
                                id: '<?php echo $addr->id; ?>',
                                type: '<?php echo $addr->address_type; ?>',
                                house: '<?php echo $addr->house_no; ?>',
                                street: '<?php echo $addr->street_line; ?>',
                                city: '<?php echo $addr->city; ?>',
                                zip: '<?php echo $addr->postal_code; ?>',
                                state: '<?php echo $addr->state; ?>'
                            })">
                                        <i class="fa fa-pencil" style="color: #666;"></i>
                                    </button>

                                    <form method="POST" onsubmit="return confirm('Delete this address?');" style="display:inline;">
                                        <input type="hidden" name="delete_address_id" value="<?php echo $addr->id; ?>">
                                        <button type="submit" name="delete_address" class="btn-icon">
                                            <i class="fa fa-trash" style="color: #d9534f;"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <?php if (empty($addresses)): ?>
                    <p id="noAddressMsg" style="color:#999;">No addresses saved.</p>
                <?php endif; ?>

            </section>

            <div id="addressModal" class="modal-overlay" style="display: none;">
                <div class="modal-content">
                    <div class="modal-header">
                        <h3 id="modalTitle">Add New Address</h3>
                        <span class="close-btn" onclick="closeAddressModal()">&times;</span>
                    </div>

                    <form method="POST" action="">
                        <input type="hidden" id="addr_id" name="address_id" value="">

                        <div class="form-group">
                            <label>Address Type (e.g. Home, Work)</label>
                            <input type="text" id="addr_type" name="address_type" class="address-input" required>
                        </div>

                        <div class="form-row" style="display: flex; gap: 10px;">
                            <div class="form-group" style="flex: 1;">
                                <label>House No.</label>
                                <input type="text" id="addr_house" name="house_no" class="address-input" required>
                            </div>
                            <div class="form-group" style="flex: 2;">
                                <label>Postal Code</label>
                                <input type="text" id="addr_zip" name="postal_code" class="address-input" required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Street Line</label>
                            <input type="text" id="addr_street" name="street_line" class="address-input" required>
                        </div>

                        <div class="form-row" style="display: flex; gap: 10px;">
                            <div class="form-group" style="flex: 1;">
                                <label>City</label>
                                <input type="text" id="addr_city" name="city" class="address-input" required>
                            </div>
                            <div class="form-group" style="flex: 1;">
                                <label>State</label>
                                <input type="text" id="addr_state" name="state" class="address-input" required>
                            </div>
                        </div>

                        <div class="modal-footer" style="margin-top: 20px; text-align: right;">
                            <button type="button" class="btn btn-secondary" onclick="closeAddressModal()">Cancel</button>
                            <button type="submit" name="save_address" class="btn btn-primary">Save Address</button>
                        </div>
                    </form>
                </div>
            </div>

            <section id="wishlist" class="content-section">
                <h2 class="section-title">My Wishlist</h2>

                <?php if (!empty($wishlist_items)): ?>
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

                <?php if (!empty($cancel_msg)): ?>
                    <div class="alert-success">
                        <i class="fa-solid fa-circle-info"></i> <?php echo $cancel_msg; ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($orders)): ?>
                    <?php foreach ($orders as $o): ?>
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
                                    <?php foreach ($items as $i): ?>
                                        <li>
                                            <span><?php echo $i->name; ?></span>
                                            <span style="color:#888;">x<?php echo $i->order_qty; ?></span>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>

                                <div class="order-footer">
                                    <div class="total-price">Total: RM <?php echo number_format($o->total_amount, 2); ?></div>

                                    <?php if ($o->delivery_status === 'Preparing'): ?>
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

            <section id="delivery" class="content-section">
                <h2 class="section-title">Order Delivery</h2>

                <div style="background:#f9f9f9; border:1px dashed #ddd; padding:30px; text-align:center; border-radius:8px">
                    <i class="fa-solid fa-box-open" style="font-size:40px; color:#ccc; margin-bottom:15px;"></i>

                    <p style="color:#777; margin-bottom:20px;">
                        View and manage all your orders and delivery status in one place.
                    </p>

                    <a href="../delivery/customer-delivery.php" class="btn btn-primary">
                        View All Orders
                    </a>
                </div>
            </section>

            <section id="member" class="content-section">
                <h2 class="section-title">Membership</h2>

                <?php
                /* ================= MEMBERSHIP CONFIG ================= */
                $memberLevels = ['Bronze', 'Silver', 'Gold', 'Diamond'];

                $memberPrices = [
                    'Bronze'  => 0,
                    'Silver'  => 80,
                    'Gold'    => 150,
                    'Diamond' => 200
                ];

                $memberBenefits = [
                    'Bronze'  => 'RM5 OFF Voucher',
                    'Silver'  => 'RM10 OFF + 5% Discount',
                    'Gold'    => 'RM15 OFF + 10% Discount',
                    'Diamond' => 'RM20 OFF + 15% Discount'
                ];

                /* ================= GET CURRENT LEVEL FROM DB ================= */
                $stmt = $_db->prepare("SELECT membership_lvl FROM customer WHERE customer_id = ?");
                $stmt->execute([$current_user_id]);
                $currentLevel = $stmt->fetchColumn();

                /* ================= UPGRADE COST FUNCTION ================= */
                function upgradeCost($from, $to, $levels, $prices)
                {
                    $cost = 0;
                    $fromIndex = array_search($from, $levels);
                    $toIndex   = array_search($to, $levels);

                    for ($i = $fromIndex + 1; $i <= $toIndex; $i++) {
                        $cost += $prices[$levels[$i]];
                    }
                    return $cost;
                }

                /* ================= HANDLE UPGRADE ================= */
                if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upgrade_level'])) {

                    $targetLevel = $_POST['upgrade_level'];

                    $currentIndex = array_search($currentLevel, $memberLevels);
                    $targetIndex  = array_search($targetLevel, $memberLevels);

                    // Safety check: only allow upgrade
                    if ($targetIndex > $currentIndex) {

                        $stmt = $_db->prepare("
                UPDATE customer 
                SET membership_lvl = ?
                WHERE customer_id = ?
            ");
                        $stmt->execute([$targetLevel, $current_user_id]);

                        // Refresh value after update
                        $currentLevel = $targetLevel;
                    }
                }
                ?>

                <div class="profile-card">

                    <div style="margin-bottom:20px;">
                        <strong>Current Level:</strong>
                        <span class="status-badge status-<?php echo strtolower($currentLevel); ?>">
                            <?php echo $currentLevel; ?>
                        </span>
                    </div>

                    <div class="member-grid">

                        <?php foreach ($memberLevels as $level): ?>

                            <?php
                            $currentIndex = array_search($currentLevel, $memberLevels);
                            $levelIndex   = array_search($level, $memberLevels);

                            $isCurrent  = ($level === $currentLevel);
                            $canUpgrade = ($levelIndex > $currentIndex);
                            $price      = upgradeCost($currentLevel, $level, $memberLevels, $memberPrices);
                            ?>

                            <div class="member-card <?php echo $isCurrent ? 'active' : ''; ?>">
                                <h3><?php echo $level; ?></h3>

                                <p class="member-benefit">
                                    <?php echo $memberBenefits[$level]; ?>
                                </p>

                                <?php if ($isCurrent): ?>

                                    <span class="current-label">Current</span>

                                <?php elseif ($canUpgrade): ?>

                                    <p class="upgrade-price">
                                        Upgrade Cost: <strong>RM <?php echo $price; ?></strong>
                                    </p>

                                    <form method="POST"
                                        onsubmit="return confirm('Upgrade to <?php echo $level; ?> for RM <?php echo $price; ?>?');">
                                        <input type="hidden" name="upgrade_level" value="<?php echo $level; ?>">
                                        <button class="btn btn-primary btn-sm">Upgrade</button>
                                    </form>

                                <?php else: ?>

                                    <p class="upgrade-price">Not Available</p>
                                    <button class="btn btn-secondary btn-sm" disabled
                                        style="opacity:0.6; cursor:not-allowed;">
                                        Upgrade
                                    </button>

                                <?php endif; ?>

                            </div>

                        <?php endforeach; ?>

                    </div>

                    <p style="margin-top:20px; font-size:13px; color:#777;">
                        • Membership upgrade is permanent<br>
                        • Downgrade is not allowed<br>
                        • Vouchers are issued monthly<br>
                        • Benefits apply immediately after upgrade
                    </p>

                </div>
            </section>

        </main>
    </div>
</div>

<script src="/Apparel4U/js/member.js"></script>

<?php include '../../layout/_foot.php'; ?>