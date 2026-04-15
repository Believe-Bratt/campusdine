<?php
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';
verifyAdmin();

// Get filters
$statusFilter = $_GET['status'] ?? '';
$search = $_GET['search'] ?? '';
$dateFrom = $_GET['date_from'] ?? '';
$dateTo = $_GET['date_to'] ?? '';

// Build query
$sql = "SELECT o.*, u.name as customer_name, u.phone as customer_phone, v.store_name 
        FROM orders o 
        JOIN users u ON o.user_id = u.id 
        JOIN vendors v ON o.vendor_id = v.id 
        WHERE 1=1";
$params = [];

if ($statusFilter) {
    $sql .= " AND o.status = :status";
    $params[':status'] = $statusFilter;
}

if ($search) {
    $sql .= " AND (u.name LIKE :search OR v.store_name LIKE :search OR o.id LIKE :search)";
    $params[':search'] = "%$search%";
}

if ($dateFrom) {
    $sql .= " AND DATE(o.created_at) >= :date_from";
    $params[':date_from'] = $dateFrom;
}

if ($dateTo) {
    $sql .= " AND DATE(o.created_at) <= :date_to";
    $params[':date_to'] = $dateTo;
}

$sql .= " ORDER BY o.created_at DESC LIMIT 200";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $orders = $stmt->fetchAll();
} catch (PDOException $e) {
    $orders = [];
}

// Get statistics
try {
    $stats = [
        'total' => $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn(),
        'pending' => $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'")->fetchColumn(),
        'preparing' => $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'preparing'")->fetchColumn(),
        'ready' => $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'ready'")->fetchColumn(),
        'delivered' => $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'delivered'")->fetchColumn(),
        'cancelled' => $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'cancelled'")->fetchColumn(),
        'revenue' => $pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE status = 'delivered'")->fetchColumn()
    ];
} catch (PDOException $e) {
    $stats = ['total' => 0, 'pending' => 0, 'preparing' => 0, 'ready' => 0, 'delivered' => 0, 'cancelled' => 0, 'revenue' => 0];
}

include 'includes/header.php';
?>

<style>
    .stats-card {
        background: white;
        border-radius: 16px;
        padding: 16px;
        text-align: left;
        position: relative;
        overflow: hidden;
        border: 1px solid #f1f5f9;
    }

    .stats-value {
        font-size: 24px;
        font-weight: 800;
        color: #1f2937;
        line-height: 1;
    }

    .stats-value-lg {
        font-size: 28px;
        font-weight: 800;
        color: #f97316;
    }

    .stats-label {
        font-size: 11px;
        font-weight: 700;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-top: 8px;
    }

    .filter-bar {
        background: white;
        border-radius: 12px;
        padding: 20px;
        margin-bottom: 24px;
    }

    .form-input,
    .form-select {
        padding: 10px 14px;
        border: 2px solid #e5e7eb;
        border-radius: 8px;
        font-size: 14px;
        transition: border-color 0.2s;
    }

    .form-input:focus,
    .form-select:focus {
        outline: none;
        border-color: #f97316;
    }

    .btn-primary {
        background: linear-gradient(135deg, #f97316 0%, #ea580c 100%);
        color: white;
        padding: 10px 20px;
        border-radius: 8px;
        font-weight: 600;
        border: none;
        cursor: pointer;
        transition: transform 0.2s;
    }

    .btn-primary:hover {
        transform: translateY(-2px);
    }

    .btn-secondary {
        background: #6b7280;
        color: white;
        padding: 10px 20px;
        border-radius: 8px;
        font-weight: 600;
        border: none;
    }

    .orders-card {
        background: white;
        border-radius: 16px;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
        overflow: hidden;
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
        background: #f9fafb;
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

    .status-out_for_delivery {
        background: #fef3c7;
        color: #92400e;
    }

    .status-delivered {
        background: #dcfce7;
        color: #166534;
    }

    .status-cancelled {
        background: #fee2e2;
        color: #991b1b;
    }

    .empty-state {
        text-align: center;
        padding: 60px 20px;
        color: #6b7280;
    }

    .order-link {
        color: #f97316;
        font-weight: 600;
    }

    .order-link:hover {
        text-decoration: underline;
    }

    .action-btn {
        padding: 8px;
        border-radius: 8px;
        color: #6b7280;
        transition: all 0.2s;
    }

    .action-btn:hover {
        background: #f3f4f6;
        color: #f97316;
    }

    .quick-filter {
        display: inline-flex;
        gap: 8px;
        margin-bottom: 16px;
    }

    .filter-chip {
        padding: 6px 14px;
        border-radius: 20px;
        font-size: 13px;
        font-weight: 500;
        background: #f3f4f6;
        color: #6b7280;
        text-decoration: none;
        transition: all 0.2s;
    }

    .filter-chip:hover,
    .filter-chip.active {
        background: #f97316;
        color: white;
    }
</style>

<?php include 'includes/sidebar.php'; ?>

<div class="flex-1 flex flex-col overflow-hidden">
    <header class="flex justify-between items-center py-4 px-6 bg-white border-b border-gray-200">
        <div class="flex items-center gap-3">
            <div class="p-2 bg-brand-orange bg-opacity-10 rounded-lg">
                <svg class="w-6 h-6 text-brand-orange" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path>
                </svg>
            </div>
            <h2 class="text-2xl font-bold text-gray-800">Order Monitoring</h2>
        </div>
        <div class="text-sm text-gray-500">
            <?= count($orders) ?> orders
        </div>
    </header>

    <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-8">

        <!-- Statistics -->
        <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-7 gap-4 mb-8">
            <div class="stats-card" style="border-left: 4px solid #64748b;">
                <div class="stats-value"><?= number_format($stats['total']) ?></div>
                <div class="stats-label">Total</div>
            </div>
            <div class="stats-card" style="border-left: 4px solid #f97316;">
                <div class="stats-value-lg">₵<?= number_format($stats['revenue'], 0) ?></div>
                <div class="stats-label">Net Sales</div>
            </div>
            <div class="stats-card" style="border-left: 4px solid #f59e0b;">
                <div class="stats-value text-amber-600"><?= number_format($stats['pending']) ?></div>
                <div class="stats-label">Pending</div>
            </div>
            <div class="stats-card" style="border-left: 4px solid #3b82f6;">
                <div class="stats-value text-blue-600"><?= number_format($stats['preparing']) ?></div>
                <div class="stats-label">Kitchen</div>
            </div>
            <div class="stats-card" style="border-left: 4px solid #8b5cf6;">
                <div class="stats-value text-indigo-600"><?= number_format($stats['ready']) ?></div>
                <div class="stats-label">Ready</div>
            </div>
            <div class="stats-card" style="border-left: 4px solid #10b981;">
                <div class="stats-value text-emerald-600"><?= number_format($stats['delivered']) ?></div>
                <div class="stats-label">Success</div>
            </div>
            <div class="stats-card" style="border-left: 4px solid #ef4444;">
                <div class="stats-value text-rose-600"><?= number_format($stats['cancelled']) ?></div>
                <div class="stats-label">Failed</div>
            </div>
        </div>

        <!-- Quick Filters -->
        <div class="quick-filter">
            <a href="orders.php" class="filter-chip <?= !$statusFilter ? 'active' : '' ?>">All</a>
            <a href="?status=pending" class="filter-chip <?= $statusFilter == 'pending' ? 'active' : '' ?>">Pending</a>
            <a href="?status=preparing"
                class="filter-chip <?= $statusFilter == 'preparing' ? 'active' : '' ?>">Preparing</a>
            <a href="?status=ready" class="filter-chip <?= $statusFilter == 'ready' ? 'active' : '' ?>">Ready</a>
            <a href="?status=delivered"
                class="filter-chip <?= $statusFilter == 'delivered' ? 'active' : '' ?>">Delivered</a>
            <a href="?status=cancelled"
                class="filter-chip <?= $statusFilter == 'cancelled' ? 'active' : '' ?>">Cancelled</a>
        </div>

        <!-- Filters -->
        <div class="filter-bar">
            <form method="GET" class="flex flex-wrap items-end gap-4">
                <?php if ($statusFilter): ?>
                    <input type="hidden" name="status" value="<?= $statusFilter ?>">
                <?php endif; ?>
                <div class="flex-1 min-w-[200px]">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Search</label>
                    <input type="text" name="search" value="<?= htmlspecialchars($search) ?>"
                        placeholder="Order ID, Customer, Vendor..." class="form-input w-full">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">From Date</label>
                    <input type="date" name="date_from" value="<?= $dateFrom ?>" class="form-input">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">To Date</label>
                    <input type="date" name="date_to" value="<?= $dateTo ?>" class="form-input">
                </div>
                <button type="submit" class="btn-primary">Filter</button>
                <a href="orders.php" class="btn-secondary">Reset</a>
            </form>
        </div>

        <!-- Orders Table -->
        <div class="orders-card">
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Customer</th>
                            <th>Vendor</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($orders)): ?>
                            <tr>
                                <td colspan="7">
                                    <div class="empty-state">
                                        <svg class="w-12 h-12 text-gray-300 mx-auto mb-3" fill="none" stroke="currentColor"
                                            viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path>
                                        </svg>
                                        <p class="text-lg font-medium">No orders found</p>
                                        <p class="text-sm">Try adjusting your filters</p>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($orders as $order): ?>
                                <?php
                                $statusClass = 'status-' . $order['status'];
                                ?>
                                <tr>
                                    <td>
                                        <div class="flex flex-col">
                                            <a href="order_details.php?id=<?= $order['id'] ?>"
                                                class="font-black text-indigo-600 hover:text-indigo-900 transition">
                                                #<?= $order['id'] ?>
                                            </a>
                                            <span
                                                class="text-[10px] font-bold text-gray-400 uppercase tracking-widest"><?= htmlspecialchars($order['payment_method']) ?></span>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="font-black text-gray-900 leading-tight">
                                            <?= htmlspecialchars($order['customer_name']) ?>
                                        </div>
                                        <div class="text-[11px] text-gray-500 font-medium">
                                            <?= htmlspecialchars($order['customer_phone'] ?? '') ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="font-bold text-gray-700">
                                            <?= htmlspecialchars($order['store_name']) ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="font-black text-gray-900">₵<?= number_format($order['total_amount'], 2) ?>
                                        </div>
                                        <div class="text-[10px] text-gray-400 font-bold uppercase">
                                            <?= $order['payment_status'] ?></div>
                                    </td>
                                    <td>
                                        <span
                                            class="status-badge px-3 py-1 font-black uppercase tracking-tighter <?= $statusClass ?>">
                                            <?= str_replace('_', ' ', $order['status']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="text-[11px] font-bold text-gray-900">
                                            <?= date('M d, Y', strtotime($order['created_at'])) ?>
                                        </div>
                                        <div class="text-[10px] text-gray-400 font-black uppercase">
                                            <?= date('H:i A', strtotime($order['created_at'])) ?>
                                        </div>
                                    </td>
                                    <td class="text-right">
                                        <a href="order_details.php?id=<?= $order['id'] ?>"
                                            class="inline-flex items-center gap-2 bg-indigo-50 text-indigo-600 px-3 py-1.5 rounded-lg text-xs font-black uppercase hover:bg-indigo-600 hover:text-white transition group">
                                            View Details
                                            <svg class="w-3 h-3 transition-transform group-hover:translate-x-0.5" fill="none"
                                                stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3"
                                                    d="M9 5l7 7-7 7"></path>
                                            </svg>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </main>
</div>

<?php include 'includes/footer.php'; ?>