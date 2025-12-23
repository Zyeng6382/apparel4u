<?php
require '../../_base.php';

auth('Admin');

$_title = 'Dashboard';
include '../../layout/_head.php';

// --- 1. FETCH SUMMARY NUMBERS ---
$today = date('Y-m-d');

// Basic Counters
$summary = [
    'sales'            => $_db->query("SELECT SUM(total_amount) FROM `order`")->fetchColumn() ?: 0,
    'orders'           => $_db->query("SELECT COUNT(*) FROM `order`")->fetchColumn() ?: 0,
    'products'         => $_db->query("SELECT COUNT(*) FROM product_variant WHERE product_status = 'Active'")->fetchColumn() ?: 0,
    'today_sales'      => $_db->query("SELECT SUM(total_amount) FROM `order` WHERE DATE(date_time) = '$today'")->fetchColumn() ?: 0,
    'total_members'    => $_db->query("SELECT COUNT(*) FROM customer WHERE status = 'Active'")->fetchColumn() ?: 0,
    'total_deliveries' => $_db->query("SELECT COUNT(*) FROM delivery")->fetchColumn() ?: 0,
    'pending_delivery' => $_db->query("SELECT COUNT(*) FROM delivery WHERE status IN ('Preparing', 'Shipping')")->fetchColumn() ?: 0
];

// Membership Breakdown (Get count for each level: Bronze, Silver, etc.)
$stmtMember = $_db->query("SELECT membership_lvl, COUNT(*) FROM customer WHERE status = 'Active' GROUP BY membership_lvl");
$memberLevels = $stmtMember->fetchAll(PDO::FETCH_KEY_PAIR); // Returns array like ['Bronze'=>10, 'Gold'=>2]

// --- 2. FETCH CHART DATA (Weekly & Monthly) ---
// Weekly
$stmtWeek = $_db->query("
    SELECT DATE_FORMAT(date_time, 'Week %u') as label, SUM(total_amount) as total 
    FROM `order` 
    WHERE date_time >= DATE_SUB(NOW(), INTERVAL 3 MONTH) 
    GROUP BY YEARWEEK(date_time) 
    ORDER BY date_time ASC
");
$weekDataRaw = $stmtWeek->fetchAll(PDO::FETCH_ASSOC);

// Monthly
$stmtMonth = $_db->query("
    SELECT DATE_FORMAT(date_time, '%M %Y') as label, SUM(total_amount) as total 
    FROM `order` 
    WHERE date_time >= DATE_SUB(NOW(), INTERVAL 12 MONTH) 
    GROUP BY DATE_FORMAT(date_time, '%Y-%m') 
    ORDER BY date_time ASC
");
$monthDataRaw = $stmtMonth->fetchAll(PDO::FETCH_ASSOC);

// --- 3. FETCH TOP 5 PRODUCTS (With Image Table) ---
$stmtTop = $_db->query("
    SELECT 
        p.name as product_name,
        (SELECT image_url FROM image WHERE product_id = p.product_id LIMIT 1) as product_image,
        SUM(oi.order_qty) as total_sold
    FROM order_item oi
    JOIN product p ON oi.product_id = p.product_id
    GROUP BY p.product_id
    ORDER BY total_sold DESC
    LIMIT 5
");
$topProducts = $stmtTop->fetchAll(PDO::FETCH_ASSOC);

// --- 4. FETCH TOP 5 WISHLIST ITEMS ---
$stmtWish = $_db->query("
    SELECT 
        p.name as product_name,
        (SELECT image_url FROM image WHERE product_id = p.product_id LIMIT 1) as product_image,
        COUNT(w.wishlist_id) as total_wishes
    FROM wishlist w
    JOIN product p ON w.product_id = p.product_id
    GROUP BY p.product_id
    ORDER BY total_wishes DESC
    LIMIT 5
");
$topWishlist = $stmtWish->fetchAll(PDO::FETCH_ASSOC);

// Helper
function get_col($arr, $key)
{
    return array_column($arr, $key);
}
?>

<div class="main">
    <?php include '../../layout/_admin-header.php'; ?>

    <div class="summary-cards">

        <div class="card-metric">
            <div class="metric-title">Total Revenue</div>
            <div class="metric-value">RM <?php echo number_format($summary['sales'], 2); ?></div>
            <div class="metric-sub">Today: RM <?php echo number_format($summary['today_sales'], 2); ?></div>
        </div>

        <div class="card-metric">
            <div class="metric-title">Total Orders</div>
            <div class="metric-value"><?php echo number_format($summary['orders']); ?></div>
        </div>

        <div class="card-metric">
            <div class="metric-title">Active Products</div>
            <div class="metric-value"><?php echo number_format($summary['products']); ?></div>
        </div>

        <div class="card-metric">
            <div class="metric-title">Members</div>
            <div class="metric-value"><?php echo number_format($summary['total_members']); ?></div>
            <div class="metric-sub" style="font-size: 11px; line-height: 1.4;">
                <?php
                $parts = [];
                foreach ($memberLevels as $lvl => $count) {
                    // Take first letter of Level (Gold -> G)
                    $parts[] = $lvl[0] . ": " . $count;
                }
                echo implode(' | ', $parts);
                ?>
            </div>
        </div>

        <div class="card-metric">
            <div class="metric-title">Deliveries</div>
            <div class="metric-value"><?php echo number_format($summary['total_deliveries']); ?></div>
            <div class="metric-sub" style="color: #fa8c16;">
                <?php echo $summary['pending_delivery']; ?> On-going
            </div>
        </div>

    </div>

    <div class="dashboard-grid">

        <div class="card-section chart-container">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px;">
                <h3 style="margin:0;">Sales Overview</h3>
                <div class="chart-toggles">
                    <button onclick="updateChart('week')" class="btn-toggle active" id="btnWeek">Weekly</button>
                    <button onclick="updateChart('month')" class="btn-toggle" id="btnMonth">Monthly</button>
                </div>
            </div>
            <div style="height: 350px;">
                <canvas id="salesChart"></canvas>
            </div>
        </div>

        <div class="card-section top-products-container">
            <h3 style="margin:0 0 20px 0; border-bottom:1px solid #eee; padding-bottom:10px;">Top Selling</h3>

            <div class="top-list">
                <?php foreach ($topProducts as $index => $item): ?>
                    <div class="top-item">
                        <div class="rank-badge"><?= $index + 1 ?></div>
                        <div class="top-item-image-container">
                            <?php if (!empty($item['product_image'])): ?>
                                <img src="<?= $item['product_image'] ?>" class="top-img"
                                    onerror="this.onerror=null; this.src='../../image/product/placeholder.png'; this.style.background='#eee';">
                            <?php else: ?>
                                <div class="top-img-placeholder"></div>
                            <?php endif; ?>
                        </div>
                        <div class="top-info">
                            <div class="top-name"><?= htmlspecialchars($item['product_name']) ?></div>
                            <div class="top-sales"><?= $item['total_sold'] ?> sold</div>
                        </div>
                    </div>
                <?php endforeach; ?>
                <?php if (empty($topProducts)): ?><div class="empty-msg" style="text-align:center; color:#999; padding:20px;">No sales yet.</div><?php endif; ?>
            </div>
        </div>

        <div class="card-section top-products-container">
            <h3 style="margin:0 0 20px 0; border-bottom:1px solid #eee; padding-bottom:10px;">Most Wishlisted</h3>

            <div class="top-list">
                <?php foreach ($topWishlist as $index => $item): ?>
                    <div class="top-item">
                        <div class="rank-badge"><?= $index + 1 ?></div>
                        <div class="top-item-image-container">
                            <?php if (!empty($item['product_image'])): ?>
                                <img src="<?= $item['product_image'] ?>" class="top-img"
                                    onerror="this.onerror=null; this.src='../../image/product/placeholder.png'; this.style.background='#eee';">
                            <?php else: ?>
                                <div class="top-img-placeholder"></div>
                            <?php endif; ?>
                        </div>
                        <div class="top-info">
                            <div class="top-name"><?= htmlspecialchars($item['product_name']) ?></div>
                            <div class="top-sales" style="color:#722ed1;"><?= $item['total_wishes'] ?> likes</div>
                        </div>
                    </div>
                <?php endforeach; ?>
                <?php if (empty($topWishlist)): ?><div class="empty-msg" style="text-align:center; color:#999; padding:20px;">No likes yet.</div><?php endif; ?>
            </div>
        </div>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
    // 1. Prepare Data
    const weekLabels = <?php echo json_encode(get_col($weekDataRaw, 'label')); ?>;
    const weekData = <?php echo json_encode(get_col($weekDataRaw, 'total')); ?>;
    const monthLabels = <?php echo json_encode(get_col($monthDataRaw, 'label')); ?>;
    const monthData = <?php echo json_encode(get_col($monthDataRaw, 'total')); ?>;

    // 2. Initialize Chart
    const ctx = document.getElementById('salesChart').getContext('2d');
    let myChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: weekLabels,
            datasets: [{
                label: 'Revenue (RM)',
                data: weekData,
                borderColor: '#1890ff',
                backgroundColor: 'rgba(24, 144, 255, 0.1)',
                borderWidth: 2,
                tension: 0.3,
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });

    // 3. Toggle Function
    function updateChart(period) {
        document.querySelectorAll('.btn-toggle').forEach(btn => btn.classList.remove('active'));
        if (period === 'week') {
            document.getElementById('btnWeek').classList.add('active');
            myChart.data.labels = weekLabels;
            myChart.data.datasets[0].data = weekData;
        } else {
            document.getElementById('btnMonth').classList.add('active');
            myChart.data.labels = monthLabels;
            myChart.data.datasets[0].data = monthData;
        }
        myChart.update();
    }
</script>

<?php include '../../layout/_foot.php'; ?>