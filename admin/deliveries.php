<?php
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';
verifyAdmin();

// Get filters
$statusFilter = $_GET['status'] ?? '';
$dateFrom = $_GET['date_from'] ?? '';
$dateTo = $_GET['date_to'] ?? '';

// Build query with filters
$sql = "SELECT d.*, o.total_amount, o.delivery_address, v.store_name as vendor_name,
        u.name as partner_name, u.phone as partner_phone, u2.name as customer_name
        FROM deliveries d 
        JOIN orders o ON d.order_id = o.id 
        JOIN users u ON d.delivery_partner_id = u.id
        JOIN users u2 ON o.user_id = u2.id
        JOIN vendors v ON o.vendor_id = v.id
        WHERE 1=1";
$params = [];

if ($statusFilter) {
    $sql .= " AND d.status = :status";
    $params[':status'] = $statusFilter;
}

if ($dateFrom) {
    $sql .= " AND DATE(d.created_at) >= :date_from";
    $params[':date_from'] = $dateFrom;
}

if ($dateTo) {
    $sql .= " AND DATE(d.created_at) <= :date_to";
    $params[':date_to'] = $dateTo;
}

$sql .= " ORDER BY d.created_at DESC LIMIT 200";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $deliveries = $stmt->fetchAll();
} catch (PDOException $e) {
    $deliveries = [];
}

// Get statistics
try {
    $stats = [
        'total' => $pdo->query("SELECT COUNT(*) FROM deliveries")->fetchColumn(),
        'assigned' => $pdo->query("SELECT COUNT(*) FROM deliveries WHERE status = 'assigned'")->fetchColumn(),
        'picked_up' => $pdo->query("SELECT COUNT(*) FROM deliveries WHERE status = 'picked_up'")->fetchColumn(),
        'delivered' => $pdo->query("SELECT COUNT(*) FROM deliveries WHERE status = 'delivered'")->fetchColumn()
    ];
} catch (PDOException $e) {
    $stats = ['total' => 0, 'assigned' => 0, 'picked_up' => 0, 'delivered' => 0];
}

include 'includes/header.php';
?>

<style>
    .stats-card {
        background: white;
        border-radius: 16px;
        padding: 16px;
        text-align: left;
        border: 1px solid #f1f5f9;
    }

    .stats-value {
        font-size: 24px;
        font-weight: 800;
        color: #1f2937;
        line-height: 1;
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
    }

    .btn-secondary {
        background: #6b7280;
        color: white;
        padding: 10px 20px;
        border-radius: 8px;
        font-weight: 600;
        border: none;
    }

    .deliveries-card {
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

    .status-assigned {
        background: #dbeafe;
        color: #1e40af;
    }

    .status-picked_up {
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
</style>

<?php include 'includes/sidebar.php'; ?>

<div class="flex-1 flex flex-col overflow-hidden">
    <header class="flex justify-between items-center py-4 px-6 bg-white border-b border-gray-200">
        <div class="flex items-center gap-3">
            <div class="p-2 bg-brand-orange bg-opacity-10 rounded-lg">
                <svg class="w-6 h-6 text-brand-orange" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                </svg>
            </div>
            <h2 class="text-2xl font-bold text-gray-800">Delivery Management</h2>
        </div>
        <div class="text-sm text-gray-500">
            <?= count($deliveries) ?> deliveries
        </div>
    </header>

    <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-8">

        <!-- Statistics -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-6 mb-8">
            <div class="stats-card" style="border-left: 4px solid #64748b;">
                <div class="stats-value"><?= number_format($stats['total']) ?></div>
                <div class="stats-label">Total Jobs</div>
            </div>
            <div class="stats-card" style="border-left: 4px solid #3b82f6;">
                <div class="stats-value text-blue-600"><?= number_format($stats['assigned']) ?></div>
                <div class="stats-label">Waiting Pickup</div>
            </div>
            <div class="stats-card" style="border-left: 4px solid #f59e0b;">
                <div class="stats-value text-amber-600"><?= number_format($stats['picked_up']) ?></div>
                <div class="stats-label">On The Road</div>
            </div>
            <div class="stats-card" style="border-left: 4px solid #10b981;">
                <div class="stats-value text-emerald-600"><?= number_format($stats['delivered']) ?></div>
                <div class="stats-label">Completed</div>
            </div>
        </div>

        <!-- Filters -->
        <div class="filter-bar">
            <form method="GET" class="flex flex-wrap items-end gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                    <select name="status" class="form-select">
                        <option value="">All Statuses</option>
                        <option value="assigned" <?= $statusFilter == 'assigned' ? 'selected' : '' ?>>Assigned</option>
                        <option value="picked_up" <?= $statusFilter == 'picked_up' ? 'selected' : '' ?>>Picked Up</option>
                        <option value="delivered" <?= $statusFilter == 'delivered' ? 'selected' : '' ?>>Delivered</option>
                    </select>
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
                <a href="deliveries.php" class="btn-secondary">Reset</a>
            </form>
        </div>

        <!-- Deliveries Table -->
        <div class="deliveries-card">
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Order</th>
                            <th>Customer</th>
                            <th>Vendor</th>
                            <th>Delivery Partner</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Timeline</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($deliveries)): ?>
                            <tr>
                                <td colspan="7">
                                    <div class="empty-state">
                                        <svg class="w-12 h-12 text-gray-300 mx-auto mb-3" fill="none" stroke="currentColor"
                                            viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                                        </svg>
                                        <p class="text-lg font-medium">No deliveries found</p>
                                        <p class="text-sm">Try adjusting your filters</p>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($deliveries as $delivery): ?>
                                <?php
                                $statusClass = 'status-' . $delivery['status'];
                                ?>
                                <tr>
                                    <td>
                                        <div class="flex flex-col">
                                            <a href="order_details.php?id=<?= $delivery['order_id'] ?>"
                                                class="font-black text-indigo-600 hover:text-indigo-900 transition mb-1">
                                                #<?= $delivery['order_id'] ?>
                                            </a>
                                            <div class="text-[10px] text-gray-500 font-bold max-w-[180px] leading-tight">
                                                <?= htmlspecialchars($delivery['delivery_address'] ?? 'No address') ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="font-black text-gray-900 leading-tight">
                                            <?= htmlspecialchars($delivery['customer_name'] ?? 'Unknown') ?>
                                        </div>
                                        <div class="text-[10px] text-gray-400 font-bold uppercase">Customer</div>
                                    </td>
                                    <td>
                                        <div class="font-bold text-gray-700">
                                            <?= htmlspecialchars($delivery['vendor_name'] ?? 'Unknown Vendor') ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="flex items-center gap-2">
                                            <div
                                                class="w-8 h-8 rounded-full bg-indigo-50 flex items-center justify-center text-indigo-600 text-xs font-black">
                                                <?= strtoupper(substr($delivery['partner_name'] ?? 'U', 0, 1)) ?>
                                            </div>
                                            <div>
                                                <div class="font-black text-gray-900 text-xs">
                                                    <?= htmlspecialchars($delivery['partner_name'] ?? 'Unassigned') ?>
                                                </div>
                                                <div class="text-[10px] text-gray-400 font-bold">
                                                    <?= htmlspecialchars($delivery['partner_phone'] ?? '') ?>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="font-black text-gray-900">
                                            ₵<?= number_format($delivery['total_amount'], 2) ?></div>
                                    </td>
                                    <td>
                                        <span
                                            class="status-badge px-3 py-1 font-black uppercase tracking-tighter <?= $statusClass ?>">
                                            <?= str_replace('_', ' ', $delivery['status']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="flex flex-col gap-1">
                                            <div class="flex items-center gap-2 text-[10px] font-bold">
                                                <span class="w-1.5 h-1.5 rounded-full bg-blue-400"></span>
                                                <span class="text-gray-400 uppercase">Start:</span>
                                                <span
                                                    class="text-gray-900"><?= date('H:i', strtotime($delivery['created_at'])) ?></span>
                                            </div>
                                            <?php if ($delivery['pickup_time']): ?>
                                                <div class="flex items-center gap-2 text-[10px] font-bold">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-400"></span>
                                                    <span class="text-gray-400 uppercase">Picked:</span>
                                                    <span
                                                        class="text-gray-900"><?= date('H:i', strtotime($delivery['pickup_time'])) ?></span>
                                                </div>
                                            <?php endif; ?>
                                            <?php if ($delivery['delivery_time']): ?>
                                                <div class="flex items-center gap-2 text-[10px] font-bold">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                                                    <span class="text-gray-400 uppercase">End:</span>
                                                    <span
                                                        class="text-gray-900"><?= date('H:i', strtotime($delivery['delivery_time'])) ?></span>
                                                </div>
                                            <?php endif; ?>
                                        </div>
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