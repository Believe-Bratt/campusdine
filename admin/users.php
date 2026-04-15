<?php
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';
verifyAdmin();

$roleFilter = $_GET['role'] ?? '';
$search = $_GET['search'] ?? '';

$sql = "SELECT * FROM users WHERE 1=1";
$params = [];

if ($roleFilter) {
    $sql .= " AND role = :role";
    $params[':role'] = $roleFilter;
}

if ($search) {
    $sql .= " AND (name LIKE :search OR email LIKE :search OR phone LIKE :search)";
    $params[':search'] = "%$search%";
}

$sql .= " ORDER BY created_at DESC LIMIT 100";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $users = $stmt->fetchAll();

    $stats = [
        'total' => $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn(),
        'students' => $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'student'")->fetchColumn(),
        'vendors' => $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'vendor'")->fetchColumn(),
        'delivery' => $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'delivery'")->fetchColumn(),
        'pending' => $pdo->query("SELECT COUNT(*) FROM users WHERE status = 'pending' AND role IN ('vendor','delivery')")->fetchColumn(),
    ];

    // Fetch pending approvals separately for the approval panel
    $pendingStmt = $pdo->query(
        "SELECT u.id, u.name, u.email, u.phone, u.role, u.created_at,
                v.id as vendor_id, v.store_name, v.address as store_address
         FROM users u
         LEFT JOIN vendors v ON v.user_id = u.id
         WHERE u.status = 'pending' AND u.role IN ('vendor','delivery')
         ORDER BY u.created_at ASC"
    );
    $pendingUsers = $pendingStmt->fetchAll();
} catch (PDOException $e) {
    $users = [];
    $pendingUsers = [];
    $stats = ['total' => 0, 'students' => 0, 'vendors' => 0, 'delivery' => 0, 'pending' => 0];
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
        padding: 6px 10px;
        border-radius: 6px;
        font-size: 12px;
        border: none;
        cursor: pointer;
    }

    .users-card {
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

    .role-badge {
        display: inline-flex;
        align-items: center;
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
    }

    .role-student {
        background: #dbeafe;
        color: #1e40af;
    }

    .role-vendor {
        background: #dcfce7;
        color: #166534;
    }

    .role-delivery {
        background: #fef3c7;
        color: #92400e;
    }

    .role-admin {
        background: #e0e7ff;
        color: #4338ca;
    }

    .status-active {
        background: #dcfce7;
        color: #166534;
    }

    .status-inactive {
        background: #fee2e2;
        color: #991b1b;
    }

    .status-pending {
        background: #fef9c3;
        color: #854d0e;
    }

    .status-rejected {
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

    .btn-approve {
        background: #10b981;
        color: white;
        padding: 7px 14px;
        border-radius: 8px;
        font-size: 12px;
        font-weight: 700;
        border: none;
        cursor: pointer;
        transition: background 0.2s;
    }

    .btn-approve:hover {
        background: #059669;
    }

    .btn-reject {
        background: #ef4444;
        color: white;
        padding: 7px 14px;
        border-radius: 8px;
        font-size: 12px;
        font-weight: 700;
        border: none;
        cursor: pointer;
        transition: background 0.2s;
    }

    .btn-reject:hover {
        background: #dc2626;
    }

    .pending-card {
        background: white;
        border-radius: 16px;
        border: 2px solid #fbbf24;
        box-shadow: 0 4px 24px rgba(251, 191, 36, 0.12);
        overflow: hidden;
        margin-bottom: 24px;
    }

    .pending-header {
        background: linear-gradient(135deg, #fbbf24, #f59e0b);
        color: white;
        padding: 16px 24px;
        display: flex;
        align-items: center;
        gap: 12px;
    }
</style>

<?php include 'includes/sidebar.php'; ?>

<div class="flex-1 flex flex-col overflow-hidden">
    <header class="flex justify-between items-center py-4 px-6 bg-white border-b border-gray-200">
        <div class="flex items-center gap-3">
            <div class="p-2 bg-brand-orange bg-opacity-10 rounded-lg">
                <svg class="w-6 h-6 text-brand-orange" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z">
                    </path>
                </svg>
            </div>
            <h2 class="text-2xl font-bold text-gray-800">User Management</h2>
        </div>
        <div class="text-sm text-gray-500"><?= count($users) ?> users</div>
    </header>

    <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-8">
        <div class="grid grid-cols-4 gap-4 mb-8">
            <div class="stats-card">
                <div class="stats-value"><?= number_format($stats['total']) ?></div>
                <div class="stats-label">Total Users</div>
            </div>
            <div class="stats-card">
                <div class="stats-value"><?= number_format($stats['students']) ?></div>
                <div class="stats-label">Students</div>
            </div>
            <div class="stats-card">
                <div class="stats-value"><?= number_format($stats['vendors']) ?></div>
                <div class="stats-label">Vendors</div>
            </div>
            <div class="stats-card">
                <div class="stats-value"><?= number_format($stats['delivery']) ?></div>
                <div class="stats-label">Delivery</div>
            </div>
        </div>
        <?php if (isset($_SESSION['success'])): ?>
            <div class="mb-6 flex items-center p-4 bg-emerald-50 border-l-4 border-emerald-500 rounded-r-lg">
                <svg class="w-5 h-5 text-emerald-500 mr-3" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd"
                        d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                        clip-rule="evenodd"></path>
                </svg>
                <span class="text-emerald-700 font-medium"><?= htmlspecialchars($_SESSION['success']) ?></span>
            </div>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>

        <?php if (!empty($pendingUsers)): ?>
            <!-- Pending Approvals Panel -->
            <div class="pending-card">
                <div class="pending-header">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    <div>
                        <h3 class="font-black text-lg">Pending Approvals <span
                                class="bg-white bg-opacity-30 px-3 py-0.5 rounded-full text-sm ml-2"><?= count($pendingUsers) ?></span>
                        </h3>
                        <p class="text-yellow-100 text-sm">These vendor and delivery accounts are waiting for your review
                        </p>
                    </div>
                </div>
                <div class="table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Applicant</th>
                                <th>Role</th>
                                <th>Business / Details</th>
                                <th>Applied</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pendingUsers as $pu): ?>
                                <tr>
                                    <td>
                                        <div class="font-bold text-gray-900"><?= htmlspecialchars($pu['name']) ?></div>
                                        <div class="text-sm text-gray-500"><?= htmlspecialchars($pu['email']) ?></div>
                                        <?php if ($pu['phone']): ?>
                                            <div class="text-xs text-gray-400"><?= htmlspecialchars($pu['phone']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="role-badge role-<?= $pu['role'] ?>"><?= ucfirst($pu['role']) ?></span>
                                    </td>
                                    <td>
                                        <?php if ($pu['role'] === 'vendor' && $pu['store_name']): ?>
                                            <div class="font-semibold text-gray-800"><?= htmlspecialchars($pu['store_name']) ?>
                                            </div>
                                            <div class="text-xs text-gray-400"><?= htmlspecialchars($pu['store_address'] ?? '') ?>
                                            </div>
                                        <?php elseif ($pu['role'] === 'delivery'): ?>
                                            <span class="text-gray-400 text-sm italic">Delivery Partner Applicant</span>
                                        <?php else: ?>
                                            <span class="text-gray-400 text-sm">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-sm text-gray-500"><?= date('M j, Y', strtotime($pu['created_at'])) ?></td>
                                    <td>
                                        <div class="flex gap-2">
                                            <form method="POST" action="user_actions.php" style="display:inline">
                                                <input type="hidden" name="action" value="approve">
                                                <input type="hidden" name="user_id" value="<?= $pu['id'] ?>">
                                                <?php if ($pu['vendor_id']): ?>
                                                    <input type="hidden" name="vendor_id" value="<?= $pu['vendor_id'] ?>">
                                                <?php endif; ?>
                                                <button type="submit" class="btn-approve"
                                                    onclick="return confirm('Approve this application and grant login access?')">✓
                                                    Approve</button>
                                            </form>
                                            <form method="POST" action="user_actions.php" style="display:inline">
                                                <input type="hidden" name="action" value="reject">
                                                <input type="hidden" name="user_id" value="<?= $pu['id'] ?>">
                                                <?php if ($pu['vendor_id']): ?>
                                                    <input type="hidden" name="vendor_id" value="<?= $pu['vendor_id'] ?>">
                                                <?php endif; ?>
                                                <button type="submit" class="btn-reject"
                                                    onclick="return confirm('Reject this application? The user will not be able to log in.')">✕
                                                    Reject</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>

        <a href="users.php" class="filter-chip <?= !$roleFilter ? 'active' : '' ?>">All</a>
        <a href="?role=student" class="filter-chip <?= $roleFilter == 'student' ? 'active' : '' ?>">Students</a>
        <a href="?role=vendor" class="filter-chip <?= $roleFilter == 'vendor' ? 'active' : '' ?>">Vendors</a>
        <a href="?role=delivery" class="filter-chip <?= $roleFilter == 'delivery' ? 'active' : '' ?>">Delivery</a>
</div>

<div class="filter-bar">
    <form method="GET" class="flex flex-wrap items-end gap-4">
        <div class="flex-1 min-w-[200px]">
            <label class="block text-sm font-medium text-gray-700 mb-1">Search</label>
            <input type="text" name="search" value="<?= htmlspecialchars($search) ?>"
                placeholder="Name, email, phone..." class="form-input w-full">
        </div>
        <?php if ($roleFilter): ?><input type="hidden" name="role" value="<?= $roleFilter ?>"><?php endif; ?>
        <button type="submit" class="btn-primary">Filter</button>
        <a href="users.php" class="btn-secondary">Reset</a>
    </form>
</div>

<div class="users-card">
    <div class="table-container">
        <table class="data-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>User</th>
                    <th>Contact</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($users)): ?>
                    <tr>
                        <td colspan="6" class="text-center py-8 text-gray-500">No users found</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td class="font-medium"><?= $user['id'] ?></td>
                            <td class="font-medium text-gray-900"><?= htmlspecialchars($user['name']) ?></td>
                            <td>
                                <div class="text-gray-600"><?= htmlspecialchars($user['email']) ?></div>
                                <div class="text-xs text-gray-500"><?= htmlspecialchars($user['phone'] ?? '') ?></div>
                            </td>
                            <td><span class="role-badge role-<?= $user['role'] ?>"><?= ucfirst($user['role']) ?></span></td>
                            <td><span
                                    class="status-badge <?= $user['status'] == 'active' ? 'status-active' : 'status-inactive' ?>"><?= ucfirst($user['status']) ?></span>
                            </td>
                            <td>
                                <?php if ($user['role'] !== 'admin'): ?>
                                    <div class="flex gap-2">
                                        <?php if ($user['status'] == 'active'): ?>
                                            <form action="user_actions.php" method="POST" onsubmit="return confirm('Suspend user?');">
                                                <input type="hidden" name="action" value="suspend"><input type="hidden" name="user_id"
                                                    value="<?= $user['id'] ?>"><button class="btn-action"
                                                    style="background:#fee2e2;color:#991b1b;">Suspend</button></form>
                                        <?php else: ?>
                                            <form action="user_actions.php" method="POST" onsubmit="return confirm('Activate user?');">
                                                <input type="hidden" name="action" value="activate"><input type="hidden" name="user_id"
                                                    value="<?= $user['id'] ?>"><button class="btn-action"
                                                    style="background:#dcfce7;color:#166534;">Activate</button></form>
                                        <?php endif; ?>
                                        <form action="user_actions.php" method="POST" onsubmit="return confirm('Reset password?');">
                                            <input type="hidden" name="action" value="reset_password"><input type="hidden"
                                                name="user_id" value="<?= $user['id'] ?>"><button class="btn-action"
                                                style="background:#dbeafe;color:#1e40af;">Reset</button></form>
                                    </div>
                                <?php endif; ?>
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