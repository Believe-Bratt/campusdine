<?php
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';
verifyAdmin();

$statusFilter = $_GET['status'] ?? '';
$search = $_GET['search'] ?? '';

$sql = "SELECT v.*, u.name as owner_name, u.email as owner_email FROM vendors v JOIN users u ON v.user_id = u.id WHERE 1=1";
$params = [];

if ($statusFilter) {
    $sql .= " AND v.status = :status";
    $params[':status'] = $statusFilter;
}

if ($search) {
    $sql .= " AND (v.store_name LIKE :search OR u.name LIKE :search)";
    $params[':search'] = "%$search%";
}

$sql .= " ORDER BY v.created_at DESC LIMIT 100";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $vendors = $stmt->fetchAll();

    $stats = [
        'total' => $pdo->query("SELECT COUNT(*) FROM vendors")->fetchColumn(),
        'pending' => $pdo->query("SELECT COUNT(*) FROM vendors WHERE status = 'pending'")->fetchColumn(),
        'approved' => $pdo->query("SELECT COUNT(*) FROM vendors WHERE status = 'approved'")->fetchColumn(),
        'suspended' => $pdo->query("SELECT COUNT(*) FROM vendors WHERE status = 'suspended'")->fetchColumn()
    ];
} catch (PDOException $e) {
    $vendors = [];
    $stats = ['total' => 0, 'pending' => 0, 'approved' => 0, 'suspended' => 0];
}

include 'includes/header.php';
?>

<style>
    .stats-card {
        background: white;
        border-radius: 12px;
        padding: 16px;
        text-align: center;
    }

    .stats-value {
        font-size: 24px;
        font-weight: 700;
        color: #1f2937;
    }

    .stats-label {
        font-size: 12px;
        color: #6b7280;
        margin-top: 4px;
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

    .btn-action {
        padding: 8px 14px;
        border-radius: 6px;
        font-size: 12px;
        font-weight: 600;
        border: none;
        cursor: pointer;
    }

    .vendors-card {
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

    .status-approved {
        background: #dcfce7;
        color: #166534;
    }

    .status-suspended {
        background: #fee2e2;
        color: #991b1b;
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

    .open-badge {
        background: #dcfce7;
        color: #166534;
    }

    .closed-badge {
        background: #fee2e2;
        color: #991b1b;
    }
</style>

<?php include 'includes/sidebar.php'; ?>

<div class="flex-1 flex flex-col overflow-hidden">
    <header class="flex justify-between items-center py-4 px-6 bg-white border-b border-gray-200">
        <div class="flex items-center gap-3">
            <div class="p-2 bg-brand-orange bg-opacity-10 rounded-lg">
                <svg class="w-6 h-6 text-brand-orange" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4">
                    </path>
                </svg>
            </div>
            <h2 class="text-2xl font-bold text-gray-800">Vendor Management</h2>
        </div>
        <div class="text-sm text-gray-500"><?= count($vendors) ?> vendors</div>
    </header>

    <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-8">
        <div class="grid grid-cols-4 gap-4 mb-8">
            <div class="stats-card">
                <div class="stats-value"><?= number_format($stats['total']) ?></div>
                <div class="stats-label">Total</div>
            </div>
            <div class="stats-card">
                <div class="stats-value"><?= number_format($stats['pending']) ?></div>
                <div class="stats-label">Pending</div>
            </div>
            <div class="stats-card">
                <div class="stats-value"><?= number_format($stats['approved']) ?></div>
                <div class="stats-label">Approved</div>
            </div>
            <div class="stats-card">
                <div class="stats-value"><?= number_format($stats['suspended']) ?></div>
                <div class="stats-label">Suspended</div>
            </div>
        </div>

        <div class="quick-filter">
            <a href="vendors.php" class="filter-chip <?= !$statusFilter ? 'active' : '' ?>">All</a>
            <a href="?status=pending" class="filter-chip <?= $statusFilter == 'pending' ? 'active' : '' ?>">Pending</a>
            <a href="?status=approved"
                class="filter-chip <?= $statusFilter == 'approved' ? 'active' : '' ?>">Approved</a>
            <a href="?status=suspended"
                class="filter-chip <?= $statusFilter == 'suspended' ? 'active' : '' ?>">Suspended</a>
        </div>

        <div class="filter-bar">
            <form method="GET" class="flex flex-wrap items-end gap-4">
                <div class="flex-1 min-w-[200px]">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Search</label>
                    <input type="text" name="search" value="<?= htmlspecialchars($search) ?>"
                        placeholder="Store or Owner..." class="form-input w-full">
                </div>
                <?php if ($statusFilter): ?><input type="hidden" name="status"
                        value="<?= $statusFilter ?>"><?php endif; ?>
                <button type="submit" class="btn-primary">Filter</button>
                <a href="vendors.php" class="btn-secondary">Reset</a>
            </form>
        </div>

        <div class="vendors-card">
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Store Information</th>
                            <th>Owner Details</th>
                            <th>Status</th>
                            <th>Operational</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($vendors)): ?>
                            <tr>
                                <td colspan="5" class="text-center py-12 text-gray-400 font-medium">No vendors found
                                    matching your criteria</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($vendors as $vendor): ?>
                                <tr>
                                    <td>
                                        <div class="flex items-center gap-3">
                                            <div
                                                class="w-12 h-12 rounded-xl bg-gray-100 flex items-center justify-center text-gray-400 overflow-hidden">
                                                <?php if (!empty($vendor['logo'])): ?>
                                                    <img src="<?= htmlspecialchars(getImageUrl($vendor['logo'])) ?>"
                                                        class="w-full h-full object-cover">
                                                <?php else: ?>
                                                    <i class="fas fa-store text-lg"></i>
                                                <?php endif; ?>
                                            </div>
                                            <div>
                                                <div class="font-bold text-gray-900">
                                                    <?= htmlspecialchars($vendor['store_name']) ?></div>
                                                <div class="text-[11px] text-gray-500 font-medium max-w-[200px] truncate">
                                                    <?= htmlspecialchars($vendor['address'] ?? 'No address set') ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="font-semibold text-gray-900"><?= htmlspecialchars($vendor['owner_name']) ?>
                                        </div>
                                        <div class="text-xs text-indigo-600 font-medium">
                                            <?= htmlspecialchars($vendor['owner_email']) ?></div>
                                    </td>
                                    <td>
                                        <span class="status-badge px-3 py-1 font-black uppercase tracking-tighter
                                                            <?php
                                                            switch ($vendor['status']) {
                                                                case 'pending':
                                                                    echo 'bg-amber-100 text-amber-700';
                                                                    break;
                                                                case 'approved':
                                                                    echo 'bg-green-100 text-green-700';
                                                                    break;
                                                                case 'suspended':
                                                                    echo 'bg-rose-100 text-rose-700';
                                                                    break;
                                                                case 'rejected':
                                                                    echo 'bg-gray-100 text-gray-700';
                                                                    break;
                                                            }
                                                            ?>">
                                            <?= $vendor['status'] ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="flex items-center gap-2">
                                            <div
                                                class="w-2 h-2 rounded-full <?= $vendor['is_open'] ? 'bg-green-500 shadow-[0_0_8px_rgba(34,197,94,0.5)]' : 'bg-gray-300' ?>">
                                            </div>
                                            <span
                                                class="text-xs font-bold <?= $vendor['is_open'] ? 'text-green-700' : 'text-gray-500' ?>"><?= $vendor['is_open'] ? 'OPEN' : 'CLOSED' ?></span>
                                        </div>
                                    </td>
                                    <td class="text-right">
                                        <div class="flex justify-end gap-2">
                                            <?php if ($vendor['status'] == 'pending'): ?>
                                                <form action="vendor_actions.php" method="POST"
                                                    onsubmit="return confirm('Approve this vendor?');">
                                                    <input type="hidden" name="action" value="approve">
                                                    <input type="hidden" name="vendor_id" value="<?= $vendor['id'] ?>">
                                                    <button
                                                        class="bg-green-600 text-white px-3 py-1.5 rounded-lg text-xs font-bold hover:bg-green-700 transition shadow-sm">Approve</button>
                                                </form>
                                                <form action="vendor_actions.php" method="POST"
                                                    onsubmit="return confirm('Reject this vendor?');">
                                                    <input type="hidden" name="action" value="reject">
                                                    <input type="hidden" name="vendor_id" value="<?= $vendor['id'] ?>">
                                                    <button
                                                        class="bg-white border border-rose-200 text-rose-600 px-3 py-1.5 rounded-lg text-xs font-bold hover:bg-rose-50 transition">Reject</button>
                                                </form>
                                            <?php elseif ($vendor['status'] == 'approved'): ?>
                                                <form action="vendor_actions.php" method="POST"
                                                    onsubmit="return confirm('Suspend this vendor?');">
                                                    <input type="hidden" name="action" value="suspend">
                                                    <input type="hidden" name="vendor_id" value="<?= $vendor['id'] ?>">
                                                    <button
                                                        class="bg-rose-50 text-rose-600 px-3 py-1.5 rounded-lg text-xs font-bold hover:bg-rose-600 hover:text-white transition">Suspend</button>
                                                </form>
                                            <?php elseif ($vendor['status'] == 'suspended' || $vendor['status'] == 'rejected'): ?>
                                                <form action="vendor_actions.php" method="POST"
                                                    onsubmit="return confirm('Activate this vendor?');">
                                                    <input type="hidden" name="action" value="approve">
                                                    <input type="hidden" name="vendor_id" value="<?= $vendor['id'] ?>">
                                                    <button
                                                        class="bg-indigo-600 text-white px-3 py-1.5 rounded-lg text-xs font-bold hover:bg-indigo-700 transition shadow-sm">Activate</button>
                                                </form>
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