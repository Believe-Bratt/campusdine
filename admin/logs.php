<?php
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';
verifyAdmin();

// Get filters
$search = $_GET['search'] ?? '';
$actionFilter = $_GET['action_filter'] ?? '';
$dateFrom = $_GET['date_from'] ?? '';
$dateTo = $_GET['date_to'] ?? '';

// Build query
$sql = "SELECT al.*, u.name as admin_name FROM activity_logs al 
        LEFT JOIN users u ON al.user_id = u.id WHERE 1=1";
$params = [];

if ($search) {
    $sql .= " AND (al.action LIKE :search OR al.details LIKE :search OR u.name LIKE :search)";
    $params[':search'] = "%$search%";
}

if ($actionFilter) {
    $sql .= " AND al.action LIKE :action";
    $params[':action'] = "%$actionFilter%";
}

if ($dateFrom) {
    $sql .= " AND DATE(al.created_at) >= :date_from";
    $params[':date_from'] = $dateFrom;
}

if ($dateTo) {
    $sql .= " AND DATE(al.created_at) <= :date_to";
    $params[':date_to'] = $dateTo;
}

$sql .= " ORDER BY al.created_at DESC LIMIT 500";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $logs = $stmt->fetchAll();
} catch (PDOException $e) {
    $logs = [];
}

// Get unique actions for filter
try {
    $actions = $pdo->query("SELECT DISTINCT action FROM activity_logs ORDER BY action")->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    $actions = [];
}

include 'includes/header.php';
?>

<style>
    .search-box {
        background: white;
        border-radius: 20px;
        padding: 24px;
        margin-bottom: 24px;
        border: 1px solid #f1f5f9;
    }

    .stat-chip {
        padding: 6px 16px;
        border-radius: 12px;
        font-size: 11px;
        font-weight: 800;
        background: #f8fafc;
        color: #64748b;
        cursor: pointer;
        transition: all 0.2s;
        border: 1px solid #f1f5f9;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .stat-chip:hover,
    .stat-chip.active {
        background: #4f46e5;
        color: white;
        border-color: #4f46e5;
        shadow: 0 4px 6px -1px rgba(79, 70, 229, 0.2);
    }

    .action-badge {
        display: inline-flex;
        align-items: center;
        padding: 2px 10px;
        border-radius: 6px;
        font-size: 10px;
        font-weight: 900;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .action-login {
        background: #ecfdf5;
        color: #059669;
    }

    .action-logout {
        background: #f8fafc;
        color: #64748b;
    }

    .action-create {
        background: #eef2ff;
        color: #4f46e5;
    }

    .action-update {
        background: #fffbeb;
        color: #d97706;
    }

    .action-delete {
        background: #fef2f2;
        color: #dc2626;
    }

    .action-default {
        background: #f0f9ff;
        color: #0284c7;
    }

    .logs-card {
        background: white;
        border-radius: 16px;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
        overflow: hidden;
    }

    .table-container {
        overflow-x: auto;
    }

    .logs-table {
        width: 100%;
        border-collapse: collapse;
    }

    .logs-table th {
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

    .logs-table td {
        padding: 16px;
        border-bottom: 1px solid #f3f4f6;
    }

    .logs-table tr:hover td {
        background: #f9fafb;
    }

    .action-badge {
        display: inline-flex;
        align-items: center;
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
    }

    .action-login {
        background: #dcfce7;
        color: #166534;
    }

    .action-logout {
        background: #f3f4f6;
        color: #4b5563;
    }

    .action-create {
        background: #dbeafe;
        color: #1e40af;
    }

    .action-update {
        background: #fef3c7;
        color: #92400e;
    }

    .action-delete {
        background: #fee2e2;
        color: #991b1b;
    }

    .action-default {
        background: #e0e7ff;
        color: #4338ca;
    }

    .log-details {
        max-width: 300px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .log-details:hover {
        white-space: normal;
    }

    .empty-state {
        text-align: center;
        padding: 60px 20px;
        color: #6b7280;
    }

    .empty-state svg {
        width: 64px;
        height: 64px;
        margin-bottom: 16px;
        color: #d1d5db;
    }

    .stats-row {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
    }

    .stat-chip {
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 500;
        background: #f3f4f6;
        color: #6b7280;
        cursor: pointer;
        transition: all 0.2s;
    }

    .stat-chip:hover,
    .stat-chip.active {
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
                        d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01">
                    </path>
                </svg>
            </div>
            <h2 class="text-2xl font-bold text-gray-800">Activity Logs</h2>
        </div>
        <div class="text-sm text-gray-500">
            <?= count($logs) ?> entries
        </div>
    </header>

    <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-8">

        <!-- Search & Filters -->
        <div class="search-box">
            <form method="GET" class="space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Search</label>
                        <input type="text" name="search" value="<?= htmlspecialchars($search) ?>"
                            placeholder="Search action, details..." class="form-input w-full">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Action Type</label>
                        <select name="action_filter" class="form-input w-full">
                            <option value="">All Actions</option>
                            <?php foreach ($actions as $action): ?>
                                <option value="<?= htmlspecialchars($action) ?>" <?= $actionFilter == $action ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($action) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">From Date</label>
                        <input type="date" name="date_from" value="<?= $dateFrom ?>" class="form-input w-full">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">To Date</label>
                        <input type="date" name="date_to" value="<?= $dateTo ?>" class="form-input w-full">
                    </div>
                </div>
                <div class="flex gap-4">
                    <button type="submit" class="btn-primary">
                        <svg class="w-4 h-4 inline-block mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                        </svg>
                        Search
                    </button>
                    <a href="logs.php" class="btn-secondary">
                        <svg class="w-4 h-4 inline-block mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15">
                            </path>
                        </svg>
                        Reset
                    </a>
                </div>
            </form>
        </div>

        <!-- Quick Filters -->
        <?php if (!empty($actions)): ?>
            <div class="mb-4">
                <span class="text-sm font-medium text-gray-700 mr-3">Quick Filter:</span>
                <div class="stats-row inline-flex">
                    <a href="logs.php" class="stat-chip <?= !$actionFilter ? 'active' : '' ?>">All</a>
                    <?php foreach (array_slice($actions, 0, 8) as $action): ?>
                        <a href="logs.php?action_filter=<?= urlencode($action) ?>"
                            class="stat-chip <?= $actionFilter == $action ? 'active' : '' ?>">
                            <?= htmlspecialchars($action) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Logs Table -->
        <div class="logs-card">
            <div class="table-container">
                <table class="logs-table">
                    <thead>
                        <tr>
                            <th>Timestamp</th>
                            <th>User</th>
                            <th>Action</th>
                            <th>Details</th>
                            <th>IP Address</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($logs)): ?>
                            <tr>
                                <td colspan="5">
                                    <div class="empty-state">
                                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2">
                                            </path>
                                        </svg>
                                        <p class="text-lg font-medium">No logs found</p>
                                        <p class="text-sm">Try adjusting your search filters</p>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($logs as $log): ?>
                                <?php
                                $actionLower = strtolower($log['action']);
                                if (strpos($actionLower, 'login') !== false)
                                    $actionClass = 'action-login';
                                elseif (strpos($actionLower, 'logout') !== false)
                                    $actionClass = 'action-logout';
                                elseif (strpos($actionLower, 'create') !== false || strpos($actionLower, 'add') !== false)
                                    $actionClass = 'action-create';
                                elseif (strpos($actionLower, 'update') !== false || strpos($actionLower, 'edit') !== false)
                                    $actionClass = 'action-update';
                                elseif (strpos($actionLower, 'delete') !== false || strpos($actionLower, 'cancel') !== false || strpos($actionLower, 'suspend') !== false)
                                    $actionClass = 'action-delete';
                                else
                                    $actionClass = 'action-default';
                                ?>
                                <tr class="hover:bg-gray-50/50 transition">
                                    <td class="py-4">
                                        <div class="flex flex-col">
                                            <span
                                                class="font-black text-gray-900 text-sm"><?= date('M d', strtotime($log['created_at'])) ?></span>
                                            <span
                                                class="text-[10px] text-gray-400 font-black uppercase tracking-widest mt-0.5"><?= date('H:i:s', strtotime($log['created_at'])) ?></span>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="flex items-center gap-2">
                                            <div
                                                class="w-7 h-7 rounded-lg bg-slate-100 flex items-center justify-center text-[10px] font-black text-slate-500">
                                                <?= strtoupper(substr($log['admin_name'] ?? 'S', 0, 1)) ?>
                                            </div>
                                            <span
                                                class="font-bold text-gray-700 text-sm"><?= htmlspecialchars($log['admin_name'] ?? 'System') ?></span>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="action-badge <?= $actionClass ?>">
                                            <?= htmlspecialchars($log['action']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="text-xs text-gray-500 font-medium max-w-[400px] truncate"
                                            title="<?= htmlspecialchars($log['details'] ?? '') ?>">
                                            <?= htmlspecialchars($log['details'] ?? '-') ?>
                                        </div>
                                    </td>
                                    <td>
                                        <code
                                            class="text-[10px] font-black text-indigo-400 bg-indigo-50 px-2 py-1 rounded"><?= htmlspecialchars($log['ip_address'] ?? '0.0.0.0') ?></code>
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