<?php
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';

// Check if vendor is logged in
if (!isset($_SESSION['vendor_logged_in']) || $_SESSION['vendor_logged_in'] !== true) {
    header("Location: ../login.php");
    exit;
}

$vendor_id = $_SESSION['vendor_id'];

// Get vendor info
try {
    $stmt = $pdo->prepare("SELECT v.*, u.name as owner_name, u.email as owner_email 
                           FROM vendors v 
                           JOIN users u ON v.user_id = u.id 
                           WHERE v.id = ?");
    $stmt->execute([$vendor_id]);
    $vendor = $stmt->fetch(PDO::FETCH_ASSOC);

    // Get statistics
    $total_products = $pdo->query("SELECT COUNT(*) FROM products WHERE vendor_id = $vendor_id")->fetchColumn();
    $total_orders = $pdo->query("SELECT COUNT(*) FROM orders WHERE vendor_id = $vendor_id")->fetchColumn();
    $pending_orders = $pdo->query("SELECT COUNT(*) FROM orders WHERE vendor_id = $vendor_id AND status = 'pending'")->fetchColumn();
    $total_revenue = $pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE vendor_id = $vendor_id AND status = 'delivered'")->fetchColumn();

    // Get recent orders
    $stmt = $pdo->prepare("SELECT o.*, u.name as customer_name, u.phone as customer_phone 
                           FROM orders o 
                           JOIN users u ON o.user_id = u.id 
                           WHERE o.vendor_id = ? 
                           ORDER BY o.created_at DESC 
                           LIMIT 5");
    $stmt->execute([$vendor_id]);
    $recent_orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $error = "Error loading dashboard: " . $e->getMessage();
}

include 'includes/header.php';
include 'includes/sidebar.php';
?>

<div class="container mx-auto px-6 py-8">
    <!-- Welcome Section -->
    <div class="mb-8">
        <h1 class="text-3xl font-bold text-gray-900 tracking-tight">Welcome back,
            <?= htmlspecialchars($vendor['store_name']) ?>!
        </h1>
        <p class="text-gray-600 mt-2">Here's what's happening with your store today.</p>
    </div>

    <!-- Statistics Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">Total Products</p>
                    <p class="text-3xl font-bold text-gray-900 mt-1"><?= $total_products ?></p>
                </div>
                <div class="w-12 h-12 bg-orange-100 rounded-xl flex items-center justify-center">
                    <i class="fas fa-utensils text-orange-600 text-xl"></i>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">Total Orders</p>
                    <p class="text-3xl font-bold text-gray-900 mt-1"><?= $total_orders ?></p>
                </div>
                <div class="w-12 h-12 bg-blue-100 rounded-xl flex items-center justify-center">
                    <i class="fas fa-shopping-bag text-blue-600 text-xl"></i>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">Pending Orders</p>
                    <p class="text-3xl font-bold text-gray-900 mt-1"><?= $pending_orders ?></p>
                </div>
                <div class="w-12 h-12 bg-yellow-100 rounded-xl flex items-center justify-center">
                    <i class="fas fa-clock text-yellow-600 text-xl"></i>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-600">Total Revenue</p>
                    <p class="text-3xl font-bold text-gray-900 mt-1">₵<?= number_format($total_revenue, 2) ?></p>
                </div>
                <div class="w-12 h-12 bg-green-100 rounded-xl flex items-center justify-center">
                    <i class="fas fa-coins text-green-600 text-xl"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Store Status -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 mb-8">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-4">
                <?php if (isset($vendor['image']) && $vendor['image']): ?>
                    <img src="../<?= htmlspecialchars($vendor['image']) ?>" alt="Store Image"
                        class="w-16 h-16 object-cover rounded-xl">
                <?php else: ?>
                    <div class="w-16 h-16 bg-gray-100 rounded-xl flex items-center justify-center">
                        <i class="fas fa-store text-2xl text-gray-400"></i>
                    </div>
                <?php endif; ?>
                <div>
                    <h2 class="text-xl font-bold text-gray-900"><?= htmlspecialchars($vendor['store_name']) ?></h2>
                    <p class="text-gray-600"><?= htmlspecialchars($vendor['address'] ?? 'No address set') ?></p>
                </div>
            </div>
            <div class="flex items-center gap-3">
                <span
                    class="px-4 py-2 rounded-full text-sm font-semibold <?= $vendor['is_open'] ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' ?>">
                    <?= $vendor['is_open'] ? 'Open' : 'Closed' ?>
                </span>
                <span
                    class="px-4 py-2 rounded-full text-sm font-semibold <?= $vendor['status'] === 'approved' ? 'bg-green-100 text-green-700' : 'bg-yellow-100 text-yellow-700' ?>">
                    <?= ucfirst($vendor['status']) ?>
                </span>
            </div>
        </div>
    </div>

    <!-- Recent Orders -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="p-6 border-b border-gray-100">
            <div class="flex items-center justify-between">
                <h2 class="text-xl font-bold text-gray-900">Recent Orders</h2>
                <a href="orders.php" class="text-orange-600 hover:text-orange-700 font-semibold text-sm">
                    View All <i class="fas fa-arrow-right ml-1"></i>
                </a>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                            Order ID</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                            Customer</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                            Amount</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                            Status</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                            Date</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if (empty($recent_orders)): ?>
                        <tr>
                            <td colspan="5" class="px-6 py-8 text-center text-gray-500">No orders yet</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($recent_orders as $order): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4">
                                    <span class="font-semibold text-gray-900">#<?= $order['id'] ?></span>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="font-medium text-gray-900"><?= htmlspecialchars($order['customer_name']) ?>
                                    </div>
                                    <div class="text-sm text-gray-500"><?= htmlspecialchars($order['customer_phone']) ?></div>
                                </td>
                                <td class="px-6 py-4">
                                    <span
                                        class="font-semibold text-gray-900">₵<?= number_format($order['total_amount'], 2) ?></span>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="px-3 py-1 rounded-full text-xs font-semibold 
                                                <?php
                                                switch ($order['status']) {
                                                    case 'pending':
                                                        echo 'bg-yellow-100 text-yellow-700';
                                                        break;
                                                    case 'preparing':
                                                        echo 'bg-blue-100 text-blue-700';
                                                        break;
                                                    case 'ready':
                                                        echo 'bg-purple-100 text-purple-700';
                                                        break;
                                                    case 'out_for_delivery':
                                                        echo 'bg-indigo-100 text-indigo-700';
                                                        break;
                                                    case 'delivered':
                                                        echo 'bg-green-100 text-green-700';
                                                        break;
                                                    case 'cancelled':
                                                        echo 'bg-red-100 text-red-700';
                                                        break;
                                                    default:
                                                        echo 'bg-gray-100 text-gray-700';
                                                }
                                                ?>">
                                        <?= ucfirst(str_replace('_', ' ', $order['status'])) ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-500">
                                    <?= date('M j, g:i A', strtotime($order['created_at'])) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>


<?php include 'includes/footer.php'; ?>