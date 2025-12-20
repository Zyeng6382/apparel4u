<?php
$currentPage = 'members';
$_title = 'Member Detail';
require '../../_base.php';
include '../../layout/_head.php';

session_start();

/* =========================
   CSRF TOKEN
   ========================= */
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

/* =========================
   AJAX STATUS UPDATE HANDLER
   ========================= */
if (isset($_POST['ajax']) && $_POST['ajax'] === 'statusUpdate') {
    // ensure nothing else is output
    ob_clean();
    header('Content-Type: application/json');

    $customer_id = $_POST['customer_id'] ?? '';
    $action = $_POST['action'] ?? '';
    $token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
        exit;
    }

    if (!$customer_id || !$action) {
        echo json_encode(['success' => false, 'message' => 'Invalid request']);
        exit;
    }

    $newStatus = ($action === 'Block') ? 'Inactive' : 'Active';

    $stmt = $_db->prepare("UPDATE customer SET status = ? WHERE customer_id = ?");
    $stmt->execute([$newStatus, $customer_id]);

    echo json_encode([
        'success' => true,
        'status' => $newStatus
    ]);
    exit;
}


/* =========================
   FETCH MEMBER DETAIL
   ========================= */
$id = $_GET['id'] ?? '';
if (!$id) {
    die('Member ID missing');
}

$stmt = $_db->prepare("SELECT * FROM customer WHERE customer_id = ?");
$stmt->execute([$id]);
$member = $stmt->fetch();

if (!$member) {
    die('Member not found');
}
?>

<!-- Font Awesome -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>
    .detail-card {
        background: white;
        padding: 25px;
        border-radius: 12px;
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.08);
        max-width: 720px;
        margin-top: 20px;
    }

    .profile-section {
        text-align: center;
    }

    .profile-section img {
        width: 140px;
        height: 140px;
        border-radius: 50%;
        object-fit: cover;
        border: 3px solid #eee;
        margin-bottom: 12px;
    }

    .badge {
        display: inline-block;
        padding: 6px 14px;
        border-radius: 20px;
        font-size: 0.85rem;
        font-weight: 600;
    }

    .badge-active {
        background: #d4edda;
        color: #155724;
    }

    .badge-inactive {
        background: #f8d7da;
        color: #721c24;
    }

    .info-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 12px;
        margin-top: 20px;
    }

    .info-item {
        background: #f9f9f9;
        padding: 10px 14px;
        border-radius: 8px;
        font-size: 0.95rem;
    }

    .action-area {
        margin-top: 25px;
        text-align: center;
    }

    .action-btn {
        padding: 10px 22px;
        border: none;
        border-radius: 8px;
        font-weight: 600;
        cursor: pointer;
        color: white;
        font-size: 0.95rem;
    }

    .btn-block {
        background: #dc3545;
    }

    .btn-unblock {
        background: #28a745;
    }

    .btn-block:hover {
        background: #c82333;
    }

    .btn-unblock:hover {
        background: #218838;
    }

    .action-btn:disabled {
        opacity: 0.7;
        cursor: not-allowed;
    }
</style>

<div class="main">
    <?php include '../../layout/_admin-header.php'; ?>

    <div id="contentArea">
        <h2>Member Detail</h2>

        <div class="detail-card">

            <!-- Hidden values for AJAX -->
            <input type="hidden" id="customerId" value="<?= $member->customer_id ?>">
            <input type="hidden" id="csrfToken" value="<?= $_SESSION['csrf_token'] ?>">

            <div class="profile-section">
                <img src="<?= htmlspecialchars($member->profile_pic) ?>" alt="Profile Picture">

                <h3>
                    <i class="fa-solid fa-user"></i>
                    <?= htmlspecialchars($member->first_name . ' ' . $member->last_name) ?>
                </h3>

                <span id="statusBadge"
                    class="badge <?= $member->status === 'Active' ? 'badge-active' : 'badge-inactive' ?>">
                    <?= $member->status === 'Active'
                        ? '<i class="fa-solid fa-circle-check"></i> Active'
                        : '<i class="fa-solid fa-circle-xmark"></i> Inactive' ?>
                </span>
            </div>

            <div class="info-grid">
                <div class="info-item">
                    <i class="fa-solid fa-envelope"></i>
                    <strong>Email:</strong> <?= htmlspecialchars($member->email) ?>
                </div>

                <div class="info-item">
                    <i class="fa-solid fa-phone"></i>
                    <strong>Contact:</strong> <?= htmlspecialchars($member->contact_no) ?>
                </div>

                <div class="info-item">
                    <i class="fa-solid fa-cake-candles"></i>
                    <strong>DOB:</strong> <?= htmlspecialchars($member->dob) ?>
                </div>

                <div class="info-item">
                    <i class="fa-solid fa-venus-mars"></i>
                    <strong>Gender:</strong> <?= htmlspecialchars($member->gender) ?>
                </div>

                <div class="info-item">
                    <i class="fa-solid fa-crown"></i>
                    <strong>Membership:</strong> <?= htmlspecialchars($member->membership_lvl) ?>
                </div>
            </div>

            <div class="action-area">
                <button
                    id="statusBtn"
                    class="action-btn <?= $member->status === 'Active' ? 'btn-block' : 'btn-unblock' ?>"
                    onclick="updateStatus()">

                    <?= $member->status === 'Active'
                        ? '<i class="fa-solid fa-ban"></i> Block Member'
                        : '<i class="fa-solid fa-unlock"></i> Unblock Member' ?>
                </button>
            </div>

        </div>
    </div>
</div>

<script>
    function updateStatus() {
        const btn = document.getElementById('statusBtn');
        const badge = document.getElementById('statusBadge');

        const customerId = document.getElementById('customerId').value;
        const csrfToken = document.getElementById('csrfToken').value;

        const isActive = badge.classList.contains('badge-active');
        const action = isActive ? 'Block' : 'Unblock';

        if (!confirm(`Are you sure you want to ${action.toUpperCase()} this member?`)) {
            return;
        }

        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Processing...';

        fetch('', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: new URLSearchParams({
                    ajax: 'statusUpdate',
                    customer_id: customerId,
                    action: action,
                    csrf_token: csrfToken
                })
            })
            .then(res => res.json())
            .then(data => {
                if (!data.success) {
                    alert(data.message);
                    return;
                }

                if (data.status === 'Active') {
                    badge.className = 'badge badge-active';
                    badge.innerHTML = '<i class="fa-solid fa-circle-check"></i> Active';
                    btn.className = 'action-btn btn-block';
                    btn.innerHTML = '<i class="fa-solid fa-ban"></i> Block Member';
                } else {
                    badge.className = 'badge badge-inactive';
                    badge.innerHTML = '<i class="fa-solid fa-circle-xmark"></i> Inactive';
                    btn.className = 'action-btn btn-unblock';
                    btn.innerHTML = '<i class="fa-solid fa-unlock"></i> Unblock Member';
                }
            })
            .catch(() => alert('Network error'))
            .finally(() => btn.disabled = false);
    }
</script>

<?php include '../../layout/_foot.php'; ?>