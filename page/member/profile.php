<?php
require '../../_base.php';

auth('Customer');

try {
    $stmt = $_db->prepare("SELECT * FROM customer WHERE customer_id = ?");
    $stmt->execute([$_user['id']]);
    $user_data = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user_data) {
        $currentLevel = trim($user_data['membership_lvl']);
    } else {
        // echo "<div style='background:#f8d7da;color:#721c24;padding:15px;border:1px solid #f5c6cb;margin-bottom:20px;'>";
        // echo "<strong>Error:</strong> Could not find user <code>[$current_user_id]</code> in database.<br>";
        // echo "<hr><strong>Debugging: Here are the IDs actually in your database:</strong><br>";
        $all_users = $_db->query("SELECT customer_id FROM customer LIMIT 5")->fetchAll();

        foreach ($all_users as $u) {
            echo "• [" . $u['customer_id'] . "]<br>";
        }

        echo "</div>";
    }
} catch (Exception $e) {
    echo "SQL Error: " . $e->getMessage();
}

$memberLevels = ['Bronze', 'Silver', 'Gold', 'Diamond'];

$memberPrices = [
    'Bronze' => 0,
    'Silver' => 80,
    'Gold' => 150,
    'Diamond' => 200
];

$memberBenefits = [
    'Bronze' => 'RM5 OFF Voucher',
    'Silver' => 'RM10 OFF + 5% Discount',
    'Gold' => 'RM15 OFF + 10% Discount',
    'Diamond' => 'RM20 OFF + 15% Discount'
];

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

    $stmt->execute([$oid_to_cancel, $_user['id']]);

    if ($stmt->rowCount() > 0) {
        $cancel_msg = "Order #$oid_to_cancel has been successfully cancelled.";
    } else {
        $cancel_msg = "Unable to cancel order. It may have already been shipped.";
    }
}

// --- 3. FETCH USER DATA ---
$stmt = $_db->prepare("SELECT * FROM customer WHERE customer_id = ?");
$stmt->execute([$_user['id']]);
$user = $stmt->fetch();

// --- 4. FETCH ADDRESSES ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_address'])) {
    $del_addr_id = $_POST['delete_address_id'];

    try {
        $_db->beginTransaction();

        $stmt1 = $_db->prepare("DELETE FROM customer_address WHERE address_id = ?");
        $stmt1->execute([$del_addr_id]);

        $stmt2 = $_db->prepare("DELETE FROM address WHERE address_id = ?");
        $stmt2->execute([$del_addr_id]);

        $_db->commit();

        redirect("profile.php#address");
        exit();
    } catch (Exception $e) {
        $_db->rollBack();
        echo "<script>alert('Delete failed: " . $e->getMessage() . "');</script>";
    }
}

$stmt = $_db->prepare("
    SELECT a.* FROM customer_address ca
    JOIN address a ON ca.address_id = a.address_id
    WHERE ca.customer_id = ?
");
$stmt->execute([$_user['id']]);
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
$stmt->execute([$_user['id']]);
$orders = $stmt->fetchAll();

// --- 6. FETCH WISHLIST PRODUCTS ---
$stmt = $_db->prepare("
    SELECT p.product_id, p.name, p.price,
    (SELECT image_url FROM image WHERE product_id = p.product_id LIMIT 1) as image
    FROM wishlist w
    JOIN product p ON w.product_id = p.product_id
    WHERE w.customer_id = ?
");
$stmt->execute([$_user['id']]);
$wishlist_items = $stmt->fetchAll();

$update_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {

    $u_fname = trim($_POST['first_name'] ?? '');
    $u_lname = trim($_POST['last_name'] ?? '');
    $u_email = trim($_POST['email'] ?? '');
    $u_phone = trim($_POST['contact_no'] ?? '');

    if (
        $u_fname == $user->first_name &&
        $u_lname == $user->last_name &&
        $u_email == $user->email &&
        $u_phone == $user->contact_no
    ) {
        $update_msg = '';
    } else {

        if (!$u_fname || !$u_lname || !$u_email || !$u_phone) {
            $update_msg = "Please fill in all required fields.";
        } else {
            try {
                $stmt = $_db->prepare("
                    UPDATE customer SET
                        first_name = ?,
                        last_name  = ?,
                        email      = ?,
                        contact_no = ?
                    WHERE customer_id = ?
                ");

                $stmt->execute([
                    $u_fname,
                    $u_lname,
                    $u_email,
                    $u_phone,
                    $_user['id']   // ✅ FIXED
                ]);

                $user->first_name = $u_fname;
                $user->last_name  = $u_lname;
                $user->email      = $u_email;
                $user->contact_no = $u_phone;

                $update_msg = "Profile updated successfully!";
            } catch (Exception $e) {
                $update_msg = "Error updating profile: " . $e->getMessage();
            }
        }
    }
}

// Update Profile
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $new_email = $_POST['email'];

    if ($new_email != $user->email) {
        if (!isset($_SESSION['email_verified_status']) || $_SESSION['email_verified_status'] !== true) {
            die("Error: You must verify your new email address first.");
        }

        if ($_SESSION['temp_email_target'] !== $new_email) {
            die("Error: The verified email does not match the submitted email.");
        }
    }
}

// update password
$pw_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_password'])) {
    $current = $_POST['current_password'];
    $new     = $_POST['new_password'];
    $confirm = $_POST['confirm_password'];

    if (!password_verify($current, $user->password)) {
        $pw_msg = 'Current password is incorrect.';
    } elseif ($new !== $confirm) {
        $pw_msg = 'New passwords do not match.';
    } elseif (strlen($new) < 8) {
        $pw_msg = 'Password must be at least 8 characters.';
    } else {
        $hash = password_hash($new, PASSWORD_DEFAULT);

        $stmt = $_db->prepare("
            UPDATE customer SET password = ? WHERE customer_id = ?
        ");
        $stmt->execute([$hash, $_user['id']]);

        $pw_msg = 'Password updated successfully.';
    }
}

$_title = 'My Profile';
include '../../layout/_head.php';
include '../../layout/_shop-header.php';
?>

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

    .user-avatar:hover .photo-preview {
        opacity: 0.8;
        /* subtle hover feedback */
        transition: 0.3s;
    }

    .btn-change-photo {
        display: flex;
        justify-content: center;
        align-items: center;
        cursor: pointer;
    }
</style>

<div class="shop-wrapper" style="background-color: #fafafa;">
    <div class="profile-layout">
        <aside class="profile-sidebar">
            <div class="user-badge">
                <div class="user-avatar photo-uploader"
                    data-upload-url="/Apparel4U/page/reusable/update-photo.php"
                    data-id="<?= $_user['id'] ?>"
                    data-table="customer"
                    data-id-column="customer_id"
                    data-column="profile_pic"
                    data-folder="/Apparel4U/image/user"
                    style="position: relative; width:120px; height:120px; border-radius:50%; overflow:hidden; cursor:pointer;">

                    <img class="photo-preview"
                        src="<?= $user_data['profile_pic'] ?? '/Apparel4U/image/user/noprofilepic.jpg'; ?>"
                        alt="User Avatar"
                        style="width:100%; height:100%; object-fit:cover;">
                    <button type="button" class="btn-change-photo"
                        style="position:absolute; bottom:0; right:0; background:#000000aa; color:#fff; border:none; border-radius:50%; width:30px; height:30px;">
                        <i class="fa-solid fa-camera"></i>
                    </button>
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
                <a href="#password" onclick="scrollToSection('password')"><i class="fa-solid fa-key"></i> Update Password</a>
                <a href="../security/logout.php"
                    onclick="return confirm('Are you sure you want to logout?');"
                    style="color:#c62828; margin-top:10px; border-top:1px solid #f0f0f0;">
                    <i class="fa-solid fa-right-from-bracket"></i> Logout
                </a>
            </nav>
        </aside>

        <main class="profile-content">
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
                                </div>

                                <div id="otpContainer" style="display: none; margin-top: 10px; padding: 10px; background: #f8f9fa; border: 1px solid #ddd;">
                                    <label style="font-size: 0.9em; color: #666;">Enter 6-digit code:</label>
                                    <div style="display: flex; gap: 10px;">
                                        <input type="text" id="otpInput" class="form-input" placeholder="123456" maxlength="6" style="width: 120px;">
                                        <button type="button" id="verifyOtpBtn" class="btn-confirm">Confirm</button>
                                    </div>
                                    <span id="otpMessage" style="font-size: 0.9em;"></span>
                                </div>
                            </div>

                            <!-- PHONE NUMBER -->
                            <div class="form-group">
                                <label>Phone Number</label>

                                <div id="phoneViewMode" class="input-wrapper">
                                    <span class="view-text"><?php echo htmlspecialchars($user->contact_no); ?></span>
                                </div>

                                <div id="phoneEditMode" class="input-wrapper" style="display: none; gap: 10px;">
                                    <input type="text" id="phoneInput" name="contact_no" class="form-input"
                                        value="<?php echo htmlspecialchars($user->contact_no); ?>"
                                        data-original="<?php echo htmlspecialchars($user->contact_no); ?>"
                                        required>
                                </div>

                                <div id="phoneOtpContainer"
                                    style="display:none; margin-top:10px; padding:10px; background: #f8f9fa; border:1px solid #ddd;">
                                    <label style="font-size:0.9em; color:#666;">
                                        Enter SMS Code (Check otp-log.txt):
                                    </label>
                                    <div style="display:flex; gap:10px;">
                                        <input type="text"
                                            id="phoneOtpInput"
                                            class="form-input"
                                            placeholder="654321"
                                            maxlength="6"
                                            style="width:120px;">
                                        <button type="button"
                                            id="verifyPhoneOtpBtn"
                                            class="btn-confirm">
                                            Confirm
                                        </button>
                                    </div>
                                </div>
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
                                            id:'<?= $addr->address_id ?>',
                                            type:'<?= $addr->address_type ?>',
                                            house:'<?= $addr->house_no ?>',
                                            street:'<?= $addr->street_line ?>',
                                            city:'<?= $addr->city ?>',
                                            state:'<?= $addr->state ?>',
                                            zip:'<?= $addr->postal_code ?>'
                                            })">
                                        <i class="fa fa-pencil"></i>
                                    </button>

                                    <form method="POST" onsubmit="return confirm('Delete this address?');" style="display:inline;">
                                        <input type="hidden" name="delete_address_id" value="<?php echo $addr->address_id; ?>">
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

                    <form id="addressForm" onsubmit="handleAddressSubmit(event)">
                        <input type="hidden" id="addr_id" name="address_id">

                        <div class="form-group">
                            <label>Address Type</label>
                            <select id="addr_type" name="address_type" class="address-input" required>
                                <option value="">-- Select --</option>
                                <option value="Home">Home</option>
                                <option value="Office">Office</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label>House No.</label>
                            <input type="text" id="addr_house" name="house_no" maxlength="10" required>
                        </div>

                        <div class="form-group">
                            <label>Street Line</label>
                            <input type="text" id="addr_street" name="street_line" maxlength="50" required>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label>City</label>
                                <input type="text" id="addr_city" name="city" maxlength="15" required>
                            </div>

                            <div class="form-group">
                                <label>State</label>
                                <input type="text" id="addr_state" name="state" maxlength="15" required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Postal Code</label>
                            <input type="text" id="addr_zip" name="postal_code" pattern="\d{5}" required>
                        </div>

                        <div class="modal-footer">
                            <button type="submit">Save</button>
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
                            $img = $p->image ? $p->image : '';

                            // Hide items > 3 by default
                            $display_style = ($i > 3) ? 'display: none;' : '';
                            $extra_class   = ($i > 3) ? 'extra-wishlist-item' : '';
                        ?>
                            <a href="../products/product-detail.php?id=<?php echo $p->product_id; ?>"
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
                        <a href="/Apparel4U/index.php" style="color:#5e3f44; font-weight:bold; font-size:13px;">Explore Products</a>
                    </div>
                <?php endif; ?>
            </section>

            <section id="delivery" class="content-section">
                <h2 class="section-title">Order Delivery</h2>

                <div style="background:#f9f9f9;border:1px dashed #ddd;padding:30px;text-align:center;border-radius:8px;">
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

                <div class="profile-card">
                    <div style="margin-bottom: 20px;">
                        <strong>Current Level:</strong>
                        <span class="status-badge status-<?php echo strtolower($currentLevel); ?>">
                            <?php echo $currentLevel; ?>
                        </span>
                    </div>

                    <div class="member-grid">
                        <?php foreach ($memberLevels as $level):
                            $isCurrent   = ($level === $currentLevel);
                            $currentIndex = array_search($currentLevel, $memberLevels);
                            $targetIndex  = array_search($level, $memberLevels);
                            $canUpgrade  = $targetIndex > $currentIndex;
                            $price = calculateUpgradeCost($currentLevel, $level, $memberLevels, $memberPrices);
                        ?>
                            <div class="member-card <?php echo $isCurrent ? 'active' : ''; ?>">
                                <h3><?php echo $level; ?></h3>

                                <p class="member-benefit"><?php echo $memberBenefits[$level]; ?></p>

                                <?php if ($isCurrent): ?>
                                    <span class="current-label">Current Plan</span>
                                <?php elseif ($canUpgrade): ?>
                                    <div class="upgrade-action">
                                        <p class="upgrade-price">Upgrade Cost: <strong>RM <?php echo number_format($price, 2); ?></strong></p>

                                        <a href="../payment/process-upgrade.php?level=<?php echo urlencode($level); ?>&price=<?php echo $price; ?>"
                                            class="btn btn-primary"
                                            style="display:inline-block; text-align:center; text-decoration:none; line-height:20px;"
                                            onclick="return confirm('Upgrade to <?php echo $level; ?> for RM <?php echo $price; ?>?');">
                                            Upgrade
                                        </a>
                                    </div>
                                <?php else: ?>
                                    <span class="disabled-label">Unavailable</span>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <p style="margin-top:20px; font-size:13px; color:#777;">
                        • Monthly vouchers are issued automatically.<br>
                        • Each voucher can be used once only.<br>
                        • Membership downgrade is not allowed.<br>
                        • Once upgraded, Forever member.
                    </p>
                </div>
            </section>

            <!-- UPDATE PASSWORD -->
            <section id="password" class="content-section">
                <?php if (!empty($pw_msg)): ?>
                    <div id="statusAlert" class="alert-box <?= str_contains($pw_msg, 'successfully') ? 'success' : 'error' ?>">
                        <i class="fa-solid <?= str_contains($pw_msg, 'successfully')
                                                ? 'fa-check-circle'
                                                : 'fa-circle-exclamation'
                                            ?>"></i>
                        <?php echo htmlspecialchars($pw_msg); ?>
                    </div>
                <?php endif; ?>

                <div class="profile-card">
                    <div class="card-header">
                        <h2 class="section-title">Update Password</h2>

                        <button type="button"
                            id="pwEditBtn"
                            class="btn btn-primary btn-sm"
                            onclick="togglePasswordEdit(true)">
                            <i class="fa-solid fa-pen"></i> Update Password
                        </button>

                        <div id="pwEditActions" class="action-buttons" style="display:none;">
                            <button type="button"
                                class="btn btn-secondary"
                                onclick="togglePasswordEdit(false)">
                                Cancel
                            </button>

                            <button type="submit"
                                form="passwordForm"
                                class="btn btn-success">
                                Save Changes
                            </button>
                        </div>
                    </div>

                    <form method="POST" id="passwordForm">
                        <input type="hidden" name="update_password" value="1">
                        <input type="hidden" id="pwHasError"
                            value="<?= !empty($pw_msg) && !str_contains($pw_msg, 'successfully') ? '1' : '0' ?>">

                        <div class="profile-grid" style="grid-template-columns:1fr;max-width:400px;">
                            <div class="form-group">
                                <label for="current-password">Current Password</label>

                                <div class="password-input">
                                    <input type="password" id="current-password" name="current-password" class="form-input pw-input" placeholder="********" disabled required>
                                    <span class="toggle-password disabled" onclick="togglePassword(this)">👁</span>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="new-password">New Password</label>

                                <div class="password-input">
                                    <input type="password" id="new-password" name="new-password" class="form-input pw-input" placeholder="********" disabled required>
                                    <span class="toggle-password disabled" onclick="togglePassword(this)">👁</span>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="confirm-password">Confirm New Password</label>

                                <div class="password-input">
                                    <input type="password" id="confirm-password" name="confirm-password" class="form-input pw-input" placeholder="********" disabled required>
                                    <span class="toggle-password disabled" onclick="togglePassword(this)">👁</span>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </section>
        </main>
    </div>
</div>

<script src="/Apparel4U/js/member.js"></script>
<script src="/Apparel4U/js/photo-uploader.js"></script>
<script src="/Apparel4U/js/password.js"></script>

<?php include '../../layout/_foot.php'; ?>