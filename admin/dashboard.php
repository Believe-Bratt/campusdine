<?php
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';
verifyAdmin();

$admin_name = $_SESSION['admin_name'] ?? 'Admin';

try {
    $stmt = $pdo->query("SELECT role, COUNT(*) as count FROM users GROUP BY role");
    $usersByRole = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

    $totalStudents = $usersByRole['student'] ?? 0;
    $totalVendors = $usersByRole['vendor'] ?? 0;
    $totalDelivery = $usersByRole['delivery'] ?? 0;
    $totalUsers = $totalStudents + $totalVendors + $totalDelivery;

    $stmt = $pdo->query("SELECT status, COUNT(*) as count FROM vendors GROUP BY status");
    $vendorsByStatus = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

    $activeVendors = $vendorsByStatus['approved'] ?? 0;
    $pendingVendors = $vendorsByStatus['pending'] ?? 0;

    $stmt = $pdo->query("SELECT status, COUNT(*) as count FROM orders GROUP BY status");
    $ordersByStatus = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

    $pendingOrders = $ordersByStatus['pending'] ?? 0;
    $completedOrders = $ordersByStatus['delivered'] ?? 0;

    $stmt = $pdo->query("SELECT COALESCE(SUM(total_amount), 0) as total_rev, COALESCE(SUM(commission_amount), 0) as total_comm FROM orders WHERE status = 'delivered'");
    $finances = $stmt->fetch(PDO::FETCH_ASSOC);
    $totalRevenue = $finances['total_rev'] ?? 0;
    $totalCommission = $finances['total_comm'] ?? 0;

    $todayOrders = $pdo->query("SELECT COUNT(*) FROM orders WHERE DATE(created_at) = CURDATE()")->fetchColumn();
    $yesterdayOrders = $pdo->query("SELECT COUNT(*) FROM orders WHERE DATE(created_at) = DATE_SUB(CURDATE(), INTERVAL 1 DAY)")->fetchColumn();
    $orderDiff = $todayOrders - $yesterdayOrders;

    // Fetch Top Vendors
    $stmt = $pdo->query("SELECT v.store_name, SUM(o.total_amount) as revenue, COUNT(o.id) as order_count 
                         FROM vendors v 
                         JOIN orders o ON v.id = o.vendor_id 
                         WHERE o.status = 'delivered' 
                         GROUP BY v.id 
                         ORDER BY revenue DESC 
                         LIMIT 4");
    $topVendors = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $totalUsers = $totalStudents = $totalVendors = $totalDelivery = 0;
    $activeVendors = $pendingVendors = 0;
    $pendingOrders = $completedOrders = 0;
    $totalRevenue = $totalCommission = 0;
    $todayOrders = $yesterdayOrders = $orderDiff = 0;
    $topVendors = [];
}

include 'includes/header.php';
?>

<style>
    .stat-card {
        background: white;
        border-radius: 16px;
        padding: 24px;
        position: relative;
        overflow: hidden;
        transition: transform 0.2s;
    }

    .stat-card:hover {
        transform: translateY(-4px);
    }

    .stat-card::after {
        content: '';
        position: absolute;
        top: 0;
        right: 0;
        width: 100px;
        height: 100px;
        background: currentColor;
        opacity: 0.03;
        border-radius: 50%;
        transform: translate(30%, -30%);
    }

    .stat-icon {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 12px;
    }

    .stat-value {
        font-size: 28px;
        font-weight: 800;
        color: #1f2937;
        line-height: 1;
    }

    .stat-label {
        font-size: 13px;
        font-weight: 600;
        color: #6b7280;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-top: 8px;
    }

    .stat-sub {
        font-size: 11px;
        margin-top: 6px;
        font-weight: 600;
    }

    .section-card {
        background: white;
        border-radius: 16px;
        padding: 24px;
        border: 1px solid #f1f5f9;
    }

    .section-title {
        font-size: 16px;
        font-weight: 800;
        color: #1f2937;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .order-item,
    .vendor-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 12px;
        border-radius: 12px;
        transition: background 0.2s;
    }

    .order-item:hover,
    .vendor-item:hover {
        background: #f8fafc;
    }

    .log-item {
        display: flex;
        gap: 12px;
        padding: 12px 0;
        border-bottom: 1px solid #f1f5f9;
    }

    .log-item:last-child {
        border-bottom: none;
    }

    .log-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: #f97316;
        margin-top: 6px;
        flex-shrink: 0;
    }

    .view-all {
        font-size: 12px;
        font-weight: 700;
        color: #f97316;
        text-transform: uppercase;
    }

    .quick-stats {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 20px;
        margin-bottom: 32px;
    }

    .action-btn {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 12px;
        border-radius: 12px;
        background: #f8fafc;
        font-weight: 600;
        color: #475569;
        transition: all 0.2s;
        border: 1px solid transparent;
    }

    .action-btn:hover {
        background: white;
        border-color: #f97316;
        color: #f97316;
        transform: translateX(4px);
    }

    @media (max-width: 1024px) {
        .quick-stats {
            grid-template-columns: repeat(2, 1fr);
        }
    }
</style>
</style>

<?php include 'includes/sidebar.php'; ?>

<div class="flex-1 flex flex-col overflow-hidden">
    <header class="flex justify-between items-center py-4 px-6 bg-white border-b border-gray-200">
        <div class="flex items-center gap-3">
            <div class="p-2 bg-brand-orange bg-opacity-10 rounded-lg">
                <svg class="w-6 h-6 text-brand-orange" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z">
                    </path>
                </svg>
            </div>
            <h2 class="text-2xl font-bold text-gray-800">Admin Dashboard</h2>
        </div>
        <div class="flex items-center gap-3">
            <div class="text-right hidden sm:block">
                <p class="text-sm font-bold text-gray-800"><?= htmlspecialchars($admin_name) ?></p>
                <p class="text-xs text-gray-500">System Administrator</p>
            </div>
            <div class="w-10 h-10 rounded-full bg-brand-orange flex items-center justify-center text-white font-bold">A
            </div>
        </div>
    </header>

    <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-8">
        <div class="quick-stats">
            <div class="stat-card" style="color: #3b82f6;">
                <div class="stat-icon" style="background: #eff6ff;">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z">
                        </path>
                    </svg>
                </div>
                <div class="stat-value"><?= number_format($totalUsers) ?></div>
                <div class="stat-label">Total Users</div>
                <div class="stat-sub"><?= number_format($totalStudents) ?> Students registered</div>
            </div>
            <div class="stat-card" style="color: #10b981;">
                <div class="stat-icon" style="background: #ecfdf5;">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4">
                        </path>
                    </svg>
                </div>
                <div class="stat-value"><?= number_format($activeVendors) ?></div>
                <div class="stat-label">Active Vendors</div>
                <div class="stat-sub text-amber-600"><?= number_format($pendingVendors) ?> Pending approval</div>
            </div>
            <div class="stat-card" style="color: #8b5cf6;">
                <div class="stat-icon" style="background: #f5f3ff;">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z">
                        </path>
                    </svg>
                </div>
                <div class="stat-value">₵<?= number_format($totalRevenue, 0) ?></div>
                <div class="stat-label">Gross Revenue</div>
                <div class="stat-sub">From <?= number_format($completedOrders) ?> orders</div>
            </div>
            <div class="stat-card" style="color: #f97316;">
                <div class="stat-icon" style="background: #fff7ed;">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z">
                        </path>
                    </svg>
                </div>
                <div class="stat-value">₵<?= number_format($totalCommission, 0) ?></div>
                <div class="stat-label">Net Commission</div>
                <div class="stat-sub">Platform earnings</div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <div class="lg:col-span-2 space-y-8">
                <!-- Top Vendors -->
                <div class="section-card">
                    <div class="flex justify-between items-center mb-6">
                        <h4 class="section-title">Top Performing Vendors</h4>
                        <a href="vendors.php" class="view-all">View All</a>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <?php foreach (($topVendors ?? []) as $v): ?>
                            <div class="vendor-item bg-gray-50 border border-gray-100">
                                <div>
                                    <p class="font-bold text-gray-900"><?= htmlspecialchars($v['store_name']) ?></p>
                                    <p class="text-xs text-gray-500 uppercase font-semibold"><?= $v['order_count'] ?> Orders
                                        completed</p>
                                </div>
                                <div class="text-right">
                                    <p class="font-black text-brand-orange">₵<?= number_format($v['revenue'], 2) ?></p>
                                    <p class="text-[10px] text-gray-400 uppercase font-black">Gross Revenue</p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        <?php if (empty($topVendors)): ?>
                            <div class="col-span-2 text-center py-8 text-gray-400 font-medium">No sales data recorded yet
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Recent Orders -->
                <div class="section-card">
                    <div class="flex justify-between items-center mb-6">
                        <h4 class="section-title">Recent Orders</h4>
                        <a href="orders.php" class="view-all">View All</a>
                    </div>
                    <div class="space-y-3">
                        <?php
                        try {
                            $stmt = $pdo->query("SELECT o.*, u.name as customer_name FROM orders o JOIN users u ON o.user_id = u.id ORDER BY o.created_at DESC LIMIT 5");
                            while ($order = $stmt->fetch(PDO::FETCH_ASSOC)):
                                ?>
                                <div class="order-item border border-gray-100">
                                    <div class="flex items-center gap-4">
                                        <div
                                            class="w-10 h-10 rounded-xl bg-orange-100 flex items-center justify-center text-xs font-black text-orange-600 shadow-inner">
                                            #<?= $order['id'] ?></div>
                                        <div>
                                            <p class="text-sm font-black text-gray-900">
                                                <?= htmlspecialchars($order['customer_name']) ?></p>
                                            <p class="text-xs text-gray-500 font-medium">
                                                <?= date('h:i A', strtotime($order['created_at'])) ?> • <span
                                                    class="uppercase text-orange-500 font-bold"><?= $order['status'] ?></span>
                                            </p>
                                        </div>
                                    </div>
                                    <span
                                        class="font-black text-gray-900">₵<?= number_format($order['total_amount'], 2) ?></span>
                                </div>
                            <?php endwhile;
                        } catch (PDOException $e) { ?>
                            <p class="text-gray-500 text-center py-4">No orders yet</p>
                        <?php } ?>
                    </div>
                </div>
            </div>

            <div class="space-y-8">
                <!-- Quick Actions -->
                <div class="section-card bg-indigo-900 text-white">
                    <h4 class="section-title text-white border-b border-indigo-800 pb-4 mb-4">Quick Actions</h4>
                    <div class="space-y-3">
                        <a href="vendors.php?status=pending"
                            class="action-btn bg-indigo-800/50 text-indigo-100 hover:bg-white hover:text-indigo-900">
                            <i class="fas fa-store-alt"></i> Pending Approvals
                        </a>
                        <a href="users.php?role=delivery"
                            class="action-btn bg-indigo-800/50 text-indigo-100 hover:bg-white hover:text-indigo-900">
                            <i class="fas fa-motorcycle"></i> Manage Riders
                        </a>
                        <a href="reports.php"
                            class="action-btn bg-indigo-800/50 text-indigo-100 hover:bg-white hover:text-indigo-900">
                            <i class="fas fa-chart-line"></i> Financial Reports
                        </a>
                        <a href="notifications.php"
                            class="action-btn bg-indigo-800/50 text-indigo-100 hover:bg-white hover:text-indigo-900">
                            <i class="fas fa-bullhorn"></i> Broadcast Alert
                        </a>
                    </div>
                </div>

                <!-- Platform Activity -->
                <div class="section-card">
                    <div class="flex justify-between items-center mb-6">
                        <h4 class="section-title">System Activity</h4>
                        <a href="logs.php" class="view-all">View All</a>
                    </div>
                    <div class="space-y-4">
                        <?php
                        try {
                            $stmt = $pdo->query("SELECT l.*, u.name as user_name FROM activity_logs l LEFT JOIN users u ON l.user_id = u.id ORDER BY l.created_at DESC LIMIT 6");
                            while ($log = $stmt->fetch(PDO::FETCH_ASSOC)):
                                ?>
                                <div class="log-item">
                                    <div class="log-dot mt-1.5"></div>
                                    <div>
                                        <p class="text-[13px] leading-snug text-gray-800">
                                            <span
                                                class="font-black text-gray-900"><?= htmlspecialchars($log['user_name'] ?? 'System') ?></span>
                                            <span class="text-gray-600"><?= htmlspecialchars($log['action']) ?></span>
                                        </p>
                                        <p class="text-[10px] font-black text-gray-400 mt-0.5 uppercase tracking-tighter">
                                            <?= date('M d • h:i A', strtotime($log['created_at'])) ?></p>
                                    </div>
                                </div>
                            <?php endwhile;
                        } catch (PDOException $e) { ?>
                            <p class="text-gray-500 text-center py-4">No logs yet</p>
                        <?php } ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-3 gap-6 mt-8">
            <div class="stat-card border-b-4 border-blue-500">
                <div class="stat-value"><?= number_format($todayOrders) ?></div>
                <div class="stat-label">Today's Orders</div>
                <div class="stat-sub <?= $orderDiff >= 0 ? 'text-green-600' : 'text-red-600' ?>">
                    <?= $orderDiff >= 0 ? '+' : '' ?><?= $orderDiff ?> from yesterday
                </div>
            </div>
            <div class="stat-card border-b-4 border-amber-500">
                <div class="stat-value"><?= number_format($pendingOrders) ?></div>
                <div class="stat-label">Pending Orders</div>
                <div class="stat-sub text-amber-600">Requires vendor attention</div>
            </div>
            <div class="stat-card border-b-4 border-emerald-500">
                <div class="stat-value"><?= number_format($completedOrders) ?></div>
                <div class="stat-label">Successful Deliveries</div>
                <div class="stat-sub text-emerald-600">Total platform success</div>
            </div>
        </div>
    </main>
</div>

<?php include 'includes/footer.php'; ?>