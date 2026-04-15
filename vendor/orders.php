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
$error = $_GET['error'] ?? null;
$success = $_GET['success'] ?? null;

if ($success === 'partner_assigned') {
    $success = "Delivery partner assigned successfully!";
} elseif ($success === 'updated') {
    $success = "Order status updated successfully!";
}

// Handle order status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_id']) && isset($_POST['status'])) {
    $order_id = intval($_POST['order_id']);
    $status = $_POST['status'];
    
    $allowed_statuses = ['preparing', 'ready', 'out_for_delivery', 'delivered', 'cancelled'];
    if (in_array($status, $allowed_statuses)) {
        try {
            $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ? AND vendor_id = ?");
            $stmt->execute([$status, $order_id, $vendor_id]);
            $success = "Order status updated to " . ucfirst(str_replace('_', ' ', $status)) . "!";
        } catch (PDOException $e) {
            $error = "Error updating order: " . $e->getMessage();
        }
    }
}

// Get orders
try {
    $stmt = $pdo->prepare("SELECT o.*, u.name as customer_name, u.phone as customer_phone, u.email as customer_email
                           FROM orders o 
                           JOIN users u ON o.user_id = u.id 
                           WHERE o.vendor_id = ? 
                           ORDER BY o.created_at DESC");
    $stmt->execute([$vendor_id]);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    $error = "Error loading orders: " . $e->getMessage();
    $orders = [];
}

// Get active delivery partners
try {
    $stmt = $pdo->query("SELECT id, name FROM users WHERE role = 'delivery' AND status = 'active' ORDER BY name ASC");
    $delivery_partners = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $delivery_partners = [];
}

include 'includes/header.php';
include 'includes/sidebar.php';
?>

<div class="container mx-auto px-6 py-8">
    <div class="mb-8">
        <h1 class="text-3xl font-bold text-gray-900 tracking-tight">Order Management</h1>
        <p class="text-gray-600 mt-1">Track and process your customer orders in real-time.</p>
    </div>
            <?php if ($error): ?>
                <div class="mb-6 p-4 bg-rose-50 text-rose-700 text-sm rounded-xl border border-rose-100 flex items-center gap-2">
                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd"
                            d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z"
                            clip-rule="evenodd"></path>
                    </svg>
                    <?= $error ?>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="mb-6 p-4 bg-green-50 text-green-700 text-sm rounded-xl border border-green-100 flex items-center gap-2">
                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd"
                            d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                            clip-rule="evenodd"></path>
                    </svg>
                    <?= $success ?>
                </div>
            <?php endif; ?>

            <!-- Orders Table -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Order</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Customer</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Amount</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Status</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Date</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <?php if (empty($orders)): ?>
                                <tr>
                                    <td colspan="6" class="px-6 py-12 text-center">
                                        <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                                            <i class="fas fa-shopping-bag text-2xl text-gray-400"></i>
                                        </div>
                                        <h3 class="text-lg font-semibold text-gray-900 mb-2">No orders yet</h3>
                                        <p class="text-gray-600">Orders will appear here when customers place them.</p>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($orders as $order): ?>
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-6 py-4">
                                            <div class="flex flex-col">
                                                <a href="order_details.php?id=<?= $order['id'] ?>" class="font-semibold text-indigo-600 hover:text-indigo-900 transition flex items-center gap-1">
                                                    #<?= $order['id'] ?>
                                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                                </a>
                                                <div class="text-sm text-gray-500 uppercase"><?= htmlspecialchars($order['payment_method']) ?></div>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4">
                                            <div class="font-medium text-gray-900"><?= htmlspecialchars($order['customer_name']) ?></div>
                                            <div class="text-sm text-gray-500"><?= htmlspecialchars($order['customer_phone']) ?></div>
                                            <div class="text-sm text-gray-500"><?= htmlspecialchars($order['customer_email']) ?></div>
                                        </td>
                                        <td class="px-6 py-4">
                                            <div class="font-semibold text-gray-900">₵<?= number_format($order['total_amount'], 2) ?></div>
                                            <?php if ($order['delivery_fee'] > 0): ?>
                                                <div class="text-xs text-gray-500">+₵<?= number_format($order['delivery_fee'], 2) ?> delivery</div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-6 py-4">
                                            <span class="px-3 py-1 rounded-full text-xs font-semibold 
                                                <?php
                                                switch($order['status']) {
                                                    case 'pending': echo 'bg-yellow-100 text-yellow-700'; break;
                                                    case 'preparing': echo 'bg-blue-100 text-blue-700'; break;
                                                    case 'ready': echo 'bg-purple-100 text-purple-700'; break;
                                                    case 'out_for_delivery': echo 'bg-indigo-100 text-indigo-700'; break;
                                                    case 'delivered': echo 'bg-green-100 text-green-700'; break;
                                                    case 'cancelled': echo 'bg-red-100 text-red-700'; break;
                                                    default: echo 'bg-gray-100 text-gray-700';
                                                }
                                                ?>">
                                                <?= ucfirst(str_replace('_', ' ', $order['status'])) ?>
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-500">
                                            <?= date('M j, g:i A', strtotime($order['created_at'])) ?>
                                        </td>
                                        <td class="px-6 py-4">
                                            <div class="flex items-center gap-2">
                                                <?php if ($order['status'] === 'pending'): ?>
                                                    <form method="POST" class="inline">
                                                        <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                                                        <input type="hidden" name="status" value="preparing">
                                                        <button type="submit" class="px-3 py-1 rounded-lg text-xs font-semibold bg-blue-100 text-blue-700 hover:bg-blue-200 transition">
                                                            Accept
                                                        </button>
                                                    </form>
                                                    <form method="POST" class="inline" onsubmit="return confirm('Cancel this order?');">
                                                        <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                                                        <input type="hidden" name="status" value="cancelled">
                                                        <button type="submit" class="px-3 py-1 rounded-lg text-xs font-semibold bg-red-100 text-red-700 hover:bg-red-200 transition">
                                                            Cancel
                                                        </button>
                                                    </form>
                                                <?php elseif ($order['status'] === 'preparing'): ?>
                                                    <div class="flex flex-col gap-2">
                                                        <form method="POST" action="order_actions.php?action=assign_delivery_partner" class="flex items-center gap-2">
                                                            <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                                                            <select name="delivery_partner_id" class="text-xs border border-gray-200 rounded-lg p-1 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none transition" required>
                                                                <option value="">Select Rider</option>
                                                                <?php foreach ($delivery_partners as $partner): ?>
                                                                    <option value="<?= $partner['id'] ?>" <?= ($order['delivery_partner_id'] == $partner['id']) ? 'selected' : '' ?>>
                                                                        <?= htmlspecialchars($partner['name']) ?>
                                                                    </option>
                                                                <?php endforeach; ?>
                                                            </select>
                                                            <button type="submit" class="px-2 py-1 rounded-lg text-xs font-semibold bg-indigo-100 text-indigo-700 hover:bg-indigo-200 transition">
                                                                Assign
                                                            </button>
                                                        </form>
                                                        <form method="POST" class="inline">
                                                            <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                                                            <input type="hidden" name="status" value="ready">
                                                            <button type="submit" class="w-full px-3 py-1 rounded-lg text-xs font-semibold bg-purple-100 text-purple-700 hover:bg-purple-200 transition">
                                                                Mark Ready
                                                            </button>
                                                        </form>
                                                    </div>
                                                <?php elseif ($order['status'] === 'ready'): ?>
                                                    <div class="flex flex-col gap-2">
                                                        <form method="POST" action="order_actions.php?action=assign_delivery_partner" class="flex items-center gap-2">
                                                            <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                                                            <select name="delivery_partner_id" class="text-xs border border-gray-200 rounded-lg p-1 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none transition" required>
                                                                <option value="">Select Rider</option>
                                                                <?php foreach ($delivery_partners as $partner): ?>
                                                                    <option value="<?= $partner['id'] ?>" <?= ($order['delivery_partner_id'] == $partner['id']) ? 'selected' : '' ?>>
                                                                        <?= htmlspecialchars($partner['name']) ?>
                                                                    </option>
                                                                <?php endforeach; ?>
                                                            </select>
                                                            <button type="submit" class="px-2 py-1 rounded-lg text-xs font-semibold bg-indigo-100 text-indigo-700 hover:bg-indigo-200 transition">
                                                                Assign
                                                            </button>
                                                        </form>
                                                        <form method="POST" class="inline">
                                                            <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                                                            <input type="hidden" name="status" value="out_for_delivery">
                                                            <button type="submit" class="w-full px-3 py-1 rounded-lg text-xs font-semibold bg-purple-100 text-purple-700 hover:bg-purple-200 transition">
                                                                Out for Delivery
                                                            </button>
                                                        </form>
                                                    </div>
                                                <?php elseif ($order['status'] === 'out_for_delivery'): ?>
                                                    <form method="POST" class="inline">
                                                        <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                                                        <input type="hidden" name="status" value="delivered">
                                                        <button type="submit" class="px-3 py-1 rounded-lg text-xs font-semibold bg-green-100 text-green-700 hover:bg-green-200 transition">
                                                            Mark Delivered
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
        </div>
</div>

<?php include 'includes/footer.php'; ?>
