<?php
require '../../_base.php';

auth('Admin');

$_title = 'Dashboard';
include '../../layout/_head.php';
include '../../layout/_shop-header.php';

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

// 2. Fetch actual data from DB
$defaults = [
    'Bronze'  => 0,
    'Silver'  => 0,
    'Gold'    => 0,
    'Diamond' => 0
];

$stmtMember = $_db->query("
    SELECT membership_lvl, COUNT(*) 
    FROM customer 
    WHERE status = 'Active' 
    GROUP BY membership_lvl
");
$dbCounts = $stmtMember->fetchAll(PDO::FETCH_KEY_PAIR);
$memberLevels = array_replace($defaults, $dbCounts);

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

// --- 5. DATA: SALES BY CATEGORY ---
$stmtCat = $_db->query("
    SELECT p.category, SUM(oi.order_qty) as total_sold
    FROM order_item oi
    JOIN product p ON oi.product_id = p.product_id
    GROUP BY p.category
");
$catDataRaw = $stmtCat->fetchAll(PDO::FETCH_ASSOC);
$catLabels  = json_encode(array_column($catDataRaw, 'category'));
$catValues  = json_encode(array_column($catDataRaw, 'total_sold'));

// --- 6. DATA: VOUCHER USAGE ---
$stmtVoucher = $_db->query("
    SELECT 
        SUM(CASE WHEN is_use = 1 THEN 1 ELSE 0 END) as used,
        COUNT(*) as total
    FROM customer_voucher
");
$voucherStats = $stmtVoucher->fetch(PDO::FETCH_ASSOC);
$voucherRate  = ($voucherStats['total'] > 0) ? round(($voucherStats['used'] / $voucherStats['total']) * 100, 1) : 0;

function get_col($arr, $key)
{
    return array_column($arr, $key);
}
?>

<div class="main">
    <div id="contentArea">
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
                        $parts[] = $lvl[0] . ": " . $count;
                    }
                    echo implode(' | ', $parts);
                    ?>
                </div>
            </div>

            <div class="card-metric">
                <div class="metric-title">Deliveries</div>
                <div class="metric-value"><?php echo number_format($summary['total_deliveries']); ?></div>
                <div class="metric-sub" style="color: #ff8400ff;">
                    <?php echo $summary['pending_delivery']; ?> On-going
                </div>
            </div>

            <div class="card-metric">
                <div class="metric-title">Vouchers Redeemed</div>
                <div class="metric-value"><?php echo number_format($voucherStats['used'] ?? 0); ?></div>
                <div class="metric-sub" style="color: #722ed1;">
                    <?php echo $voucherRate; ?>% Redemption Rate
                </div>
            </div>
        </div>

        <div class="dashboard-grid">
            <div class="card-section chart-container" style="width: 1000px;" class="full-width">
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

            <div class="card-section">
                <h3 style="margin:0 0 15px 0;">Category Performance</h3>
                <div style="height: 250px; position: relative;">
                    <canvas id="categoryChart"></canvas>
                    <div id="legend-container"></div>
                </div>
            </div>
        </div>
        <div class="dashboard-grid">
            <div class="card-section top-products-container">
                <h3 style="margin:0 0 20px 0; border-bottom:1px solid #eee; padding-bottom:10px;">Top Selling</h3>
                <div class="top-list">
                    <?php foreach ($topProducts as $index => $item): ?>
                        <div class="top-item">
                            <div class="rank-badge"><?= $index + 1 ?></div>
                            <div class="top-item-image-container">
                                <?php if (!empty($item['product_image'])): ?>
                                    <img src="<?= $item['product_image'] ?>" class="top-img" onerror="this.onerror=null; this.src='../../image/product/placeholder.png'; this.style.background='#eee';">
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
                <h3 style="margin:0 0 20px 0; border-bottom:1px solid #eee; padding-bottom:10px;">Most Wishlist Added</h3>
                <div class="top-list">
                    <?php foreach ($topWishlist as $index => $item): ?>
                        <div class="top-item">
                            <div class="rank-badge"><?= $index + 1 ?></div>
                            <div class="top-item-image-container">
                                <?php if (!empty($item['product_image'])): ?>
                                    <img src="<?= $item['product_image'] ?>" class="top-img" onerror="this.onerror=null; this.src='../../image/product/placeholder.png'; this.style.background='#eee';">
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

        // --- CATEGORY CHART ---
        const chartColors = ['#ff7875', '#ffc069', '#fff566', '#95de64', '#5cdbd3'];
        const chartLabels = <?php echo $catLabels; ?>;
        const chartData = <?php echo $catValues; ?>;

        const ctxCat = document.getElementById('categoryChart').getContext('2d');

        const dChart = new Chart(ctxCat, {
            type: 'doughnut',
            data: {
                labels: chartLabels,
                datasets: [{
                    data: chartData,
                    backgroundColor: chartColors,
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                }
            }
        });

        // 3. Custom Script to generate the vertical list
        const legendContainer = document.getElementById('legend-container');

        chartLabels.forEach((label, index) => {
            const item = document.createElement('div');
            item.style.marginBottom = '8px';
            item.style.display = 'flex';
            item.style.alignItems = 'center';

            const colorBox = document.createElement('span');
            colorBox.style.display = 'inline-block';
            colorBox.style.width = '12px';
            colorBox.style.height = '12px';
            colorBox.style.backgroundColor = chartColors[index];
            colorBox.style.marginRight = '10px';

            const text = document.createElement('span');
            text.innerText = label;

            item.appendChild(colorBox);
            item.appendChild(text);
            legendContainer.appendChild(item);
        });
    </script>