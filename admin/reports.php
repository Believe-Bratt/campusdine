<?php
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';
verifyAdmin();

// Get date range from query params or default to last 30 days
$dateFrom = $_GET['date_from'] ?? date('Y-m-d', strtotime('-30 days'));
$dateTo = $_GET['date_to'] ?? date('Y-m-d');

// Summary Stats
$totalOrders = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE DATE(created_at) BETWEEN ? AND ?");
$totalOrders->execute([$dateFrom, $dateTo]);
$totalOrdersCount = $totalOrders->fetchColumn();

$totalRevenue = $pdo->prepare("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE status = 'delivered' AND DATE(created_at) BETWEEN ? AND ?");
$totalRevenue->execute([$dateFrom, $dateTo]);
$totalRevenueAmount = $totalRevenue->fetchColumn();

$totalPending = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE status = 'pending' AND DATE(created_at) BETWEEN ? AND ?");
$totalPending->execute([$dateFrom, $dateTo]);
$totalPendingCount = $totalPending->fetchColumn();

$totalDelivered = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE status = 'delivered' AND DATE(created_at) BETWEEN ? AND ?");
$totalDelivered->execute([$dateFrom, $dateTo]);
$totalDeliveredCount = $totalDelivered->fetchColumn();

// Sales by day
$salesByDay = $pdo->prepare("SELECT DATE(created_at) as date, COUNT(*) as orders, SUM(total_amount) as total FROM orders WHERE status = 'delivered' AND DATE(created_at) BETWEEN ? AND ? GROUP BY DATE(created_at) ORDER BY date DESC");
$salesByDay->execute([$dateFrom, $dateTo]);
$salesByDayData = $salesByDay->fetchAll(PDO::FETCH_ASSOC);

// Top Vendors
$topVendors = $pdo->prepare("SELECT v.id, v.store_name, COUNT(o.id) as total_orders, COALESCE(SUM(o.total_amount), 0) as total_revenue FROM vendors v LEFT JOIN orders o ON v.id = o.vendor_id AND o.status = 'delivered' AND DATE(o.created_at) BETWEEN ? AND ? GROUP BY v.id ORDER BY total_revenue DESC LIMIT 10");
$topVendors->execute([$dateFrom, $dateTo]);
$topVendorsData = $topVendors->fetchAll(PDO::FETCH_ASSOC);

// Top Delivery Partners - using users table with role 'delivery'
try {
    $topDelivery = $pdo->prepare("SELECT u.name, COUNT(d.id) as total_deliveries, COALESCE(SUM(o.delivery_fee), 0) as total_earnings FROM users u LEFT JOIN deliveries d ON u.id = d.delivery_partner_id AND d.status = 'delivered' AND DATE(d.created_at) BETWEEN ? AND ? LEFT JOIN orders o ON d.order_id = o.id WHERE u.role = 'delivery' GROUP BY u.id ORDER BY total_deliveries DESC LIMIT 10");
    $topDelivery->execute([$dateFrom, $dateTo]);
    $topDeliveryData = $topDelivery->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // If deliveries table doesn't exist, show empty
    $topDeliveryData = [];
}

// Orders by status
$ordersByStatus = $pdo->prepare("SELECT status, COUNT(*) as count FROM orders WHERE DATE(created_at) BETWEEN ? AND ? GROUP BY status");
$ordersByStatus->execute([$dateFrom, $dateTo]);
$ordersByStatusData = $ordersByStatus->fetchAll(PDO::FETCH_ASSOC);

// Category performance
$categoryPerformance = $pdo->prepare("SELECT c.name, COUNT(oi.id) as items_sold, SUM(oi.total) as revenue FROM categories c JOIN products p ON c.id = p.category_id JOIN order_items oi ON p.id = oi.product_id JOIN orders o ON oi.order_id = o.id WHERE o.status = 'delivered' AND DATE(o.created_at) BETWEEN ? AND ? GROUP BY c.id ORDER BY revenue DESC LIMIT 10");
$categoryPerformance->execute([$dateFrom, $dateTo]);
$categoryData = $categoryPerformance->fetchAll(PDO::FETCH_ASSOC);

include 'includes/header.php';
?>

<style>
    .stats-card {
        background: white;
        border-radius: 20px;
        padding: 24px;
        position: relative;
        overflow: hidden;
        border: 1px solid #f1f5f9;
    }

    .stats-card:before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 4px;
        height: 100%;
    }

    .card-blue:before {
        background: #3b82f6;
    }

    .card-green:before {
        background: #10b981;
    }

    .card-yellow:before {
        background: #f59e0b;
    }

    .card-orange:before {
        background: #f97316;
    }

    .stats-icon {
        width: 40px;
        height: 40px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 16px;
    }

    .stats-value {
        font-size: 28px;
        font-weight: 800;
        color: #1e293b;
        line-height: 1;
        margin-bottom: 4px;
    }

    .stats-label {
        font-size: 11px;
        font-weight: 700;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 1px;
    }

    .table-container {
        overflow-x: auto;
    }

    .data-table {
        width: 100%;
        border-collapse: collapse;
    }

    .data-table th {
        text-align: left;
        padding: 16px;
        font-size: 12px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: #6b7280;
        border-bottom: 2px solid #f3f4f6;
    }

    .data-table td {
        padding: 16px;
        border-bottom: 1px solid #f3f4f6;
    }

    .data-table tr:hover td {
        background: #f9fafb;
    }

    .status-badge {
        display: inline-flex;
        align-items: center;
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
    }

    .status-delivered {
        background: #dcfce7;
        color: #166534;
    }

    .status-pending {
        background: #fef3c7;
        color: #92400e;
    }

    .status-preparing {
        background: #dbeafe;
        color: #1e40af;
    }

    .status-ready {
        background: #e0e7ff;
        color: #4338ca;
    }

    .status-cancelled {
        background: #fee2e2;
        color: #991b1b;
    }

    .progress-bar {
        height: 8px;
        border-radius: 4px;
        background: #e5e7eb;
        overflow: hidden;
    }

    .progress-fill {
        height: 100%;
        border-radius: 4px;
        background: linear-gradient(90deg, #f97316, #ea580c);
        transition: width 0.3s ease;
    }

    .filter-form {
        background: white;
        border-radius: 12px;
        padding: 20px;
        margin-bottom: 24px;
    }

    .form-input {
        padding: 10px 14px;
        border: 2px solid #e5e7eb;
        border-radius: 8px;
        font-size: 14px;
        transition: border-color 0.2s;
    }

    .form-input:focus {
        outline: none;
        border-color: #f97316;
    }

    .btn-filter {
        background: linear-gradient(135deg, #f97316 0%, #ea580c 100%);
        color: white;
        padding: 10px 20px;
        border-radius: 8px;
        font-weight: 600;
        border: none;
        cursor: pointer;
        transition: transform 0.2s;
    }

    .btn-filter:hover {
        transform: translateY(-2px);
    }

    .rank-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 32px;
        height: 32px;
        border-radius: 50%;
        font-weight: 700;
        font-size: 14px;
    }

    .rank-1 {
        background: linear-gradient(135deg, #fbbf24, #f59e0b);
        color: white;
    }

    .rank-2 {
        background: linear-gradient(135deg, #9ca3af, #6b7280);
        color: white;
    }

    .rank-3 {
        background: linear-gradient(135deg, #d97706, #b45309);
        color: white;
    }

    .rank-other {
        background: #f3f4f6;
        color: #6b7280;
    }
</style>

<?php include 'includes/sidebar.php'; ?>

<!-- Main Content -->
<div class="flex-1 flex flex-col overflow-hidden">
    <header class="flex justify-between items-center py-4 px-6 bg-white border-b border-gray-200">
        <div class="flex items-center gap-3">
            <div class="p-2 bg-brand-orange bg-opacity-10 rounded-lg">
                <svg class="w-6 h-6 text-brand-orange" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z">
                    </path>
                </svg>
            </div>
            <h2 class="text-2xl font-bold text-gray-800">Reports & Analytics</h2>
        </div>
    </header>

    <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-8">

        <!-- Date Filter -->
        <form method="GET" class="filter-form">
            <div class="flex flex-wrap items-end gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">From Date</label>
                    <input type="date" name="date_from" value="<?= $dateFrom ?>" class="form-input">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">To Date</label>
                    <input type="date" name="date_to" value="<?= $dateTo ?>" class="form-input">
                </div>
                <button type="submit" class="btn-filter">
                    <svg class="w-4 h-4 inline-block mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                    </svg>
                    Filter
                </button>
            </div>
        </form>

        <!-- Summary Stats -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <div class="stats-card card-blue">
                <div class="stats-icon bg-blue-50">
                    <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path>
                    </svg>
                </div>
                <div class="stats-value"><?= number_format($totalOrdersCount) ?></div>
                <div class="stats-label">Volume</div>
            </div>

            <div class="stats-card card-green">
                <div class="stats-icon bg-emerald-50">
                    <svg class="w-6 h-6 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z">
                        </path>
                    </svg>
                </div>
                <div class="stats-value">₵<?= number_format($totalRevenueAmount, 0) ?></div>
                <div class="stats-label">Total Revenue</div>
            </div>

            <div class="stats-card card-yellow">
                <div class="stats-icon bg-amber-50">
                    <svg class="w-6 h-6 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </div>
                <div class="stats-value"><?= number_format($totalPendingCount) ?></div>
                <div class="stats-label">Pending Order</div>
            </div>

            <div class="stats-card card-orange">
                <div class="stats-icon bg-orange-50">
                    <svg class="w-6 h-6 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                    </svg>
                </div>
                <div class="stats-value"><?= number_format($totalDeliveredCount) ?></div>
                <div class="stats-label">Success Rate</div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
            <!-- Sales by Day -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="p-6 border-b border-gray-100 bg-gray-50/50">
                    <h4 class="text-lg font-bold text-gray-800">Daily Sales</h4>
                    <p class="text-sm text-gray-500">Revenue from delivered orders</p>
                </div>
                <div class="table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Orders</th>
                                <th>Revenue</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($salesByDayData as $sale): ?>
                                <tr>
                                    <td class="font-medium"><?= date('M d, Y', strtotime($sale['date'])) ?></td>
                                    <td><?= $sale['orders'] ?></td>
                                    <td class="font-bold text-brand-orange">₵<?= number_format($sale['total'], 2) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (empty($salesByDayData)): ?>
                                <tr>
                                    <td colspan="3" class="text-center py-8 text-gray-500">No sales data found.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Orders by Status -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="p-6 border-b border-gray-100 bg-gray-50/50">
                    <h4 class="text-lg font-bold text-gray-800">Orders by Status</h4>
                    <p class="text-sm text-gray-500">Distribution of order statuses</p>
                </div>
                <div class="p-6">
                    <?php foreach ($ordersByStatusData as $status): ?>
                        <?php
                        $percentage = $totalOrdersCount > 0 ? ($status['count'] / $totalOrdersCount) * 100 : 0;
                        $statusClass = 'status-' . $status['status'];
                        ?>
                        <div class="mb-4">
                            <div class="flex justify-between items-center mb-2">
                                <span class="status-badge <?= $statusClass ?>"><?= ucfirst($status['status']) ?></span>
                                <span class="text-sm font-medium text-gray-600"><?= $status['count'] ?> orders
                                    (<?= number_format($percentage, 1) ?>%)</span>
                            </div>
                            <div class="progress-bar">
                                <div class="progress-fill" style="width: <?= $percentage ?>%"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
            <!-- Top Vendors -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="p-6 border-b border-gray-100 bg-gray-50/50">
                    <h4 class="text-lg font-bold text-gray-800">Top Vendors</h4>
                    <p class="text-sm text-gray-500">Best performing vendors by revenue</p>
                </div>
                <div class="table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Rank</th>
                                <th>Vendor</th>
                                <th>Orders</th>
                                <th>Revenue</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $rank = 1;
                            foreach ($topVendorsData as $vendor):
                                $rankClass = $rank <= 3 ? 'rank-' . $rank : 'rank-other';
                                ?>
                                <tr>
                                    <td><span class="rank-badge <?= $rankClass ?>"><?= $rank ?></span></td>
                                    <td class="font-medium"><?= htmlspecialchars($vendor['store_name']) ?></td>
                                    <td><?= $vendor['total_orders'] ?></td>
                                    <td class="font-bold text-green-600">₵<?= number_format($vendor['total_revenue'], 2) ?>
                                    </td>
                                </tr>
                                <?php
                                $rank++;
                            endforeach;
                            ?>
                            <?php if (empty($topVendorsData)): ?>
                                <tr>
                                    <td colspan="4" class="text-center py-8 text-gray-500">No vendor data found.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Top Delivery Partners -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="p-6 border-b border-gray-100 bg-gray-50/50">
                    <h4 class="text-lg font-bold text-gray-800">Top Delivery Partners</h4>
                    <p class="text-sm text-gray-500">Most active delivery partners</p>
                </div>
                <div class="table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Rank</th>
                                <th>Partner</th>
                                <th>Deliveries</th>
                                <th>Earnings</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $rank = 1;
                            foreach ($topDeliveryData as $partner):
                                $rankClass = $rank <= 3 ? 'rank-' . $rank : 'rank-other';
                                ?>
                                <tr>
                                    <td><span class="rank-badge <?= $rankClass ?>"><?= $rank ?></span></td>
                                    <td class="font-medium"><?= htmlspecialchars($partner['name'] ?? 'Unknown') ?></td>
                                    <td><?= $partner['total_deliveries'] ?></td>
                                    <td class="font-bold text-emerald-600">
                                        ₵<?= number_format($partner['total_earnings'], 2) ?></td>
                                </tr>
                                <?php
                                $rank++;
                            endforeach;
                            ?>
                            <?php if (empty($topDeliveryData)): ?>
                                <tr>
                                    <td colspan="4" class="text-center py-8 text-gray-500">No delivery data found.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Category Performance -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="p-6 border-b border-gray-100 bg-gray-50/50">
                <h4 class="text-lg font-bold text-gray-800">Category Performance</h4>
                <p class="text-sm text-gray-500">Best selling categories by revenue</p>
            </div>
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Category</th>
                            <th>Items Sold</th>
                            <th>Revenue</th>
                            <th>Share</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $totalCategoryRevenue = array_sum(array_column($categoryData, 'revenue'));
                        foreach ($categoryData as $cat):
                            $share = $totalCategoryRevenue > 0 ? ($cat['revenue'] / $totalCategoryRevenue) * 100 : 0;
                            ?>
                            <tr>
                                <td class="font-medium"><?= htmlspecialchars($cat['name']) ?></td>
                                <td><?= $cat['items_sold'] ?></td>
                                <td class="font-bold text-brand-orange">₵<?= number_format($cat['revenue'], 2) ?></td>
                                <td>
                                    <div class="flex items-center gap-2">
                                        <div class="progress-bar" style="width: 80px;">
                                            <div class="progress-fill" style="width: <?= $share ?>%"></div>
                                        </div>
                                        <span class="text-sm text-gray-500"><?= number_format($share, 1) ?>%</span>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($categoryData)): ?>
                            <tr>
                                <td colspan="4" class="text-center py-8 text-gray-500">No category data found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </main>
</div>

<?php include 'includes/footer.php'; ?>