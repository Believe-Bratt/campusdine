<?php
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';
verifyAdmin();

$vendorFilter = $_GET['vendor_id'] ?? '';
$search = $_GET['search'] ?? '';
$statusFilter = $_GET['status'] ?? '';

$sql = "SELECT p.*, v.store_name, c.name as category_name 
        FROM products p 
        JOIN vendors v ON p.vendor_id = v.id 
        LEFT JOIN categories c ON p.category_id = c.id 
        WHERE 1=1";
$params = [];

if ($vendorFilter) {
    $sql .= " AND p.vendor_id = :vendor_id";
    $params[':vendor_id'] = $vendorFilter;
}

if ($statusFilter !== '') {
    $sql .= " AND p.is_available = :status";
    $params[':status'] = $statusFilter == '1' ? 1 : 0;
}

if ($search) {
    $sql .= " AND (p.name LIKE :search OR v.store_name LIKE :search)";
    $params[':search'] = "%$search%";
}

$sql .= " ORDER BY p.id DESC LIMIT 100";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $products = $stmt->fetchAll();

    $stmtV = $pdo->query("SELECT id, store_name FROM vendors ORDER BY store_name");
    $vendors = $stmtV->fetchAll();

    $stats = [
        'total' => $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn(),
        'available' => $pdo->query("SELECT COUNT(*) FROM products WHERE is_available = 1")->fetchColumn(),
        'unavailable' => $pdo->query("SELECT COUNT(*) FROM products WHERE is_available = 0")->fetchColumn()
    ];
} catch (PDOException $e) {
    $products = [];
    $vendors = [];
    $stats = ['total' => 0, 'available' => 0, 'unavailable' => 0];
}

include 'includes/header.php';
?>

<style>
    .stats-card { background: white; border-radius: 16px; padding: 16px; text-align: left; border: 1px solid #f1f5f9; }
    .stats-value { font-size: 24px; font-weight: 800; color: #1f2937; line-height: 1; }
    .stats-label { font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: 0.5px; margin-top: 8px; }
    .filter-bar { background: white; border-radius: 12px; padding: 20px; margin-bottom: 24px; }
    .form-input, .form-select { padding: 10px 14px; border: 2px solid #e5e7eb; border-radius: 8px; font-size: 14px; transition: border-color 0.2s; }
    .form-input:focus, .form-select:focus { outline: none; border-color: #f97316; }
    .btn-primary { background: linear-gradient(135deg, #f97316 0%, #ea580c 100%); color: white; padding: 10px 20px; border-radius: 8px; font-weight: 600; border: none; cursor: pointer; }
    .btn-secondary { background: #6b7280; color: white; padding: 10px 20px; border-radius: 8px; font-weight: 600; border: none; }
    .products-card { background: white; border-radius: 16px; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05); overflow: hidden; }
    .table-container { overflow-x: auto; }
    .data-table { width: 100%; border-collapse: collapse; }
    .data-table th { text-align: left; padding: 16px; font-size: 12px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; color: #6b7280; border-bottom: 2px solid #f3f4f6; background: #f9fafb; }
    .data-table td { padding: 16px; border-bottom: 1px solid #f3f4f6; }
    .data-table tr:hover td { background: #f9fafb; }
    .status-badge { display: inline-flex; align-items: center; padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; }
    .status-available { background: #dcfce7; color: #166534; }
    .status-unavailable { background: #fee2e2; color: #991b1b; }
    .action-btn { padding: 8px; border-radius: 8px; color: #6b7280; transition: all 0.2s; }
    .action-btn:hover { background: #f3f4f6; color: #f97316; }
    .empty-state { text-align: center; padding: 40px 20px; }
    .quick-filter { display: inline-flex; gap: 8px; margin-bottom: 16px; }
    .filter-chip { padding: 6px 14px; border-radius: 20px; font-size: 13px; font-weight: 500; background: #f3f4f6; color: #6b7280; text-decoration: none; transition: all 0.2s; }
    .filter-chip:hover, .filter-chip.active { background: #f97316; color: white; }
</style>

<?php include 'includes/sidebar.php'; ?>

<div class="flex-1 flex flex-col overflow-hidden">
    <header class="flex justify-between items-center py-4 px-6 bg-white border-b border-gray-200">
        <div class="flex items-center gap-3">
            <div class="p-2 bg-brand-orange bg-opacity-10 rounded-lg">
                <svg class="w-6 h-6 text-brand-orange" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"></path>
                </svg>
            </div>
            <h2 class="text-2xl font-bold text-gray-800">Product Oversight</h2>
        </div>
        <div class="text-sm text-gray-500"><?= count($products) ?> products</div>
    </header>

    <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-8">

        <div class="grid grid-cols-3 gap-6 mb-8">
            <div class="stats-card" style="border-left: 4px solid #64748b;">
                <div class="stats-value"><?= number_format($stats['total']) ?></div>
                <div class="stats-label">Total Catalog</div>
            </div>
            <div class="stats-card" style="border-left: 4px solid #10b981;">
                <div class="stats-value text-emerald-600"><?= number_format($stats['available']) ?></div>
                <div class="stats-label">Active Items</div>
            </div>
            <div class="stats-card" style="border-left: 4px solid #ef4444;">
                <div class="stats-value text-rose-600"><?= number_format($stats['unavailable']) ?></div>
                <div class="stats-label">Hidden/Disabled</div>
            </div>
        </div>

        <div class="quick-filter">
            <a href="products.php" class="filter-chip <?= $statusFilter === '' ? 'active' : '' ?>">All</a>
            <a href="?status=1" class="filter-chip <?= $statusFilter === '1' ? 'active' : '' ?>">Available</a>
            <a href="?status=0" class="filter-chip <?= $statusFilter === '0' ? 'active' : '' ?>">Unavailable</a>
        </div>

        <div class="filter-bar">
            <form method="GET" class="flex flex-wrap items-end gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Vendor</label>
                    <select name="vendor_id" class="form-select">
                        <option value="">All Vendors</option>
                        <?php foreach ($vendors as $v): ?>
                            <option value="<?= $v['id'] ?>" <?= $vendorFilter == $v['id'] ? 'selected' : '' ?>><?= htmlspecialchars($v['store_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="flex-1 min-w-[200px]">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Search</label>
                    <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Product or Vendor..." class="form-input w-full">
                </div>
                <button type="submit" class="btn-primary">Filter</button>
                <a href="products.php" class="btn-secondary">Reset</a>
            </form>
        </div>

        <div class="products-card">
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Vendor</th>
                            <th>Category</th>
                            <th>Price</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($products)): ?>
                            <tr><td colspan="6"><div class="empty-state"><p class="text-gray-500">No products found</p></div></td></tr>
                        <?php else: ?>
                            <?php foreach ($products as $product): ?>
                                <tr>
                                    <td>
                                        <div class="flex items-center gap-3">
                                            <div class="w-12 h-12 rounded-xl bg-gray-100 flex items-center justify-center text-gray-400 overflow-hidden flex-shrink-0">
                                                <?php if (!empty($product['image'])): ?>
                                                    <img src="<?= htmlspecialchars(getImageUrl($product['image'])) ?>" class="w-full h-full object-cover">
                                                <?php else: ?>
                                                    <i class="fas fa-utensils text-lg"></i>
                                                <?php endif; ?>
                                            </div>
                                            <div>
                                                <div class="font-bold text-gray-900 leading-tight"><?= htmlspecialchars($product['name']) ?></div>
                                                <div class="text-[10px] text-gray-500 font-bold uppercase tracking-wider"><?= htmlspecialchars($product['category_name'] ?? 'Uncategorized') ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="font-semibold text-gray-700"><?= htmlspecialchars($product['store_name']) ?></div>
                                    </td>
                                    <td>
                                        <div class="font-black text-gray-900">₵<?= number_format($product['price'], 2) ?></div>
                                    </td>
                                    <td>
                                        <span class="status-badge px-3 py-1 font-black uppercase tracking-tighter <?= $product['is_available'] ? 'status-available' : 'status-unavailable' ?>">
                                            <?= $product['is_available'] ? 'Active' : 'Disabled' ?>
                                        </span>
                                    </td>
                                    <td class="text-right">
                                        <div class="flex justify-end gap-2">
                                            <?php if ($product['is_available']): ?>
                                                <form action="product_actions.php" method="POST" onsubmit="return confirm('Truly disable this item from the storefront?');">
                                                    <input type="hidden" name="action" value="disable">
                                                    <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                                                    <button type="submit" class="p-2 text-rose-600 hover:bg-rose-50 rounded-lg transition" title="Disable Item">
                                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"></path></svg>
                                                    </button>
                                                </form>
                                            <?php else: ?>
                                                <form action="product_actions.php" method="POST" onsubmit="return confirm('Enable this item for customers?');">
                                                    <input type="hidden" name="action" value="enable">
                                                    <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                                                    <button type="submit" class="p-2 text-green-600 hover:bg-green-50 rounded-lg transition" title="Enable Item">
                                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                                    </button>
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