<?php
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';

// Check if vendor is logged in
if (!isset($_SESSION['vendor_logged_in']) || $_SESSION['vendor_logged_in'] !== true) {
    header("Location: ../login.php");
    exit;
}

if (!isset($_GET['id'])) {
    header("Location: orders.php");
    exit;
}

$order_id = intval($_GET['id']);
$vendor_id = $_SESSION['vendor_id'];
$error = $_GET['error'] ?? null;
$success = $_GET['success'] ?? null;

if ($success === 'partner_assigned') {
    $success = "Delivery partner assigned successfully!";
}

try {
    // Fetch Order Info with Vendor Check
    $stmt = $pdo->prepare("SELECT o.*, u.name as customer_name, u.email as customer_email, u.phone as customer_phone, 
                           dp.name as partner_name, dp.phone as partner_phone
                           FROM orders o 
                           JOIN users u ON o.user_id = u.id 
                           LEFT JOIN users dp ON o.delivery_partner_id = dp.id
                           WHERE o.id = :id AND o.vendor_id = :vendor_id");
    $stmt->execute([':id' => $order_id, ':vendor_id' => $vendor_id]);
    $order = $stmt->fetch();

    if (!$order) {
        die("Order not found or access denied.");
    }

    // Fetch Order Items
    $stmt = $pdo->prepare("SELECT oi.*, p.name as product_name, p.image 
                           FROM order_items oi 
                           JOIN products p ON oi.product_id = p.id 
                           WHERE oi.order_id = :id");
    $stmt->execute([':id' => $order_id]);
    $items = $stmt->fetchAll();

    // Get active delivery partners (for the assignment dropdown if needed)
    $stmt = $pdo->query("SELECT id, name FROM users WHERE role = 'delivery' AND status = 'active' ORDER BY name ASC");
    $delivery_partners = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Error fetching order details: " . $e->getMessage());
}

include 'includes/header.php';
include 'includes/sidebar.php';
?>

<div class="container mx-auto px-6 py-8">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-8">
        <div>
            <h1 class="text-3xl font-bold text-gray-900 tracking-tight">Order #<?= $order['id'] ?> Details</h1>
            <p class="text-gray-600 mt-1">Detailed overview of the customer's request and fulfillment status.</p>
        </div>
        <a href="orders.php" class="inline-flex items-center text-sm font-medium text-gray-500 hover:text-gray-700 transition">
            <svg class="w-5 h-5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            Back to All Orders
        </a>
    </div>

    <?php if ($error): ?>
        <div class="mb-6 p-4 bg-rose-50 text-rose-700 text-sm rounded-xl border border-rose-100 flex items-center gap-2">
            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"></path></svg>
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="mb-6 p-4 bg-green-50 text-green-700 text-sm rounded-xl border border-green-100 flex items-center gap-2">
            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>
            <?= htmlspecialchars($success) ?>
        </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- Main Content -->
        <div class="lg:col-span-2 space-y-8">
            <!-- Order Items -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="p-6 border-b border-gray-100 flex items-center justify-between">
                    <h3 class="text-lg font-bold text-gray-900">Ordered Items</h3>
                    <span class="px-3 py-1 bg-gray-100 text-gray-700 text-xs font-bold rounded-full uppercase tracking-wider">
                        <?= count($items) ?> Items
                    </span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50 uppercase text-xs font-semibold text-gray-500">
                            <tr>
                                <th class="px-6 py-4 text-left">Product</th>
                                <th class="px-6 py-4 text-center">Price</th>
                                <th class="px-6 py-4 text-center">Qty</th>
                                <th class="px-6 py-4 text-right">Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <?php foreach ($items as $item): ?>
                                <tr>
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-3">
                                            <div class="w-12 h-12 rounded-lg bg-gray-100 flex-shrink-0 overflow-hidden">
                                                <?php if ($item['image']): ?>
                                                    <img src="<?= htmlspecialchars(getImageUrl($item['image'])) ?>" class="w-full h-full object-cover">
                                                <?php else: ?>
                                                    <div class="w-full h-full flex items-center justify-center">
                                                        <i class="fas fa-utensils text-gray-300"></i>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                            <div>
                                                <div class="font-bold text-gray-900"><?= htmlspecialchars($item['product_name']) ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-center text-gray-600 font-medium">₵<?= number_format($item['price'], 2) ?></td>
                                    <td class="px-6 py-4 text-center font-bold text-gray-900">x<?= $item['quantity'] ?></td>
                                    <td class="px-6 py-4 text-right font-bold text-gray-900">₵<?= number_format($item['total'], 2) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot class="bg-gray-50">
                            <tr>
                                <td colspan="3" class="px-6 py-3 text-right text-gray-500 font-semibold">Subtotal</td>
                                <td class="px-6 py-3 text-right font-bold text-gray-900">₵<?= number_format($order['total_amount'] - $order['delivery_fee'], 2) ?></td>
                            </tr>
                            <tr>
                                <td colspan="3" class="px-6 py-3 text-right text-gray-500 font-semibold">Delivery Fee</td>
                                <td class="px-6 py-3 text-right font-bold text-gray-900">₵<?= number_format($order['delivery_fee'], 2) ?></td>
                            </tr>
                            <tr class="text-lg">
                                <td colspan="3" class="px-6 py-4 text-right text-gray-900 font-bold">Total Amount</td>
                                <td class="px-6 py-4 text-right font-black text-indigo-600 font-mono">₵<?= number_format($order['total_amount'], 2) ?></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <!-- Status & Delivery Actions -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 space-y-6">
                <h3 class="text-lg font-bold text-gray-900 border-b border-gray-100 pb-4">Actions & Assignment</h3>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                    <!-- Status Update -->
                    <div class="space-y-4">
                        <label class="block text-sm font-bold text-gray-700 uppercase tracking-wider">Current Status</label>
                        <div class="flex items-center gap-4">
                            <span class="px-4 py-2 rounded-xl text-sm font-bold uppercase tracking-wide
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
                                <?= str_replace('_', ' ', $order['status']) ?>
                            </span>
                        </div>
                        
                        <form method="POST" action="orders.php" class="flex flex-col gap-2 pt-2">
                            <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                            <label class="text-xs text-gray-500 font-medium ml-1">Update to:</label>
                            <div class="flex flex-wrap gap-2">
                                <?php if ($order['status'] === 'pending'): ?>
                                    <button type="submit" name="status" value="preparing" class="px-4 py-2 rounded-xl bg-blue-600 text-white font-bold text-sm shadow-sm hover:shadow-md transition">Start Preparing</button>
                                <?php elseif ($order['status'] === 'preparing'): ?>
                                    <button type="submit" name="status" value="ready" class="px-4 py-2 rounded-xl bg-purple-600 text-white font-bold text-sm shadow-sm hover:shadow-md transition">Mark as Ready</button>
                                <?php elseif ($order['status'] === 'ready'): ?>
                                    <button type="submit" name="status" value="out_for_delivery" class="px-4 py-2 rounded-xl bg-indigo-600 text-white font-bold text-sm shadow-sm hover:shadow-md transition">Out for Delivery</button>
                                <?php elseif ($order['status'] === 'out_for_delivery'): ?>
                                    <button type="submit" name="status" value="delivered" class="px-4 py-2 rounded-xl bg-green-600 text-white font-bold text-sm shadow-sm hover:shadow-md transition">Mark Delivered</button>
                                <?php endif; ?>
                                
                                <?php if (!in_array($order['status'], ['delivered', 'cancelled'])): ?>
                                    <button type="submit" name="status" value="cancelled" onclick="return confirm('Truly cancel this order?')" class="px-4 py-2 rounded-xl bg-gray-100 text-gray-600 font-bold text-sm hover:bg-red-50 hover:text-red-700 transition">Cancel Order</button>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>

                    <!-- Rider Assignment -->
                    <div class="space-y-4">
                        <label class="block text-sm font-bold text-gray-700 uppercase tracking-wider">Delivery Personal</label>
                        <?php if (in_array($order['status'], ['preparing', 'ready', 'pending', 'out_for_delivery'])): ?>
                            <form method="POST" action="order_actions.php?action=assign_delivery_partner" class="space-y-3">
                                <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                                <select name="delivery_partner_id" class="w-full bg-gray-50 border border-gray-200 rounded-xl p-3 text-sm focus:ring-2 focus:ring-indigo-500 outline-none transition" required>
                                    <option value="">Select a Rider...</option>
                                    <?php foreach ($delivery_partners as $partner): ?>
                                        <option value="<?= $partner['id'] ?>" <?= ($order['delivery_partner_id'] == $partner['id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($partner['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="w-full py-3 bg-white border-2 border-indigo-600 text-indigo-600 font-bold rounded-xl hover:bg-indigo-600 hover:text-white transition">
                                    <?= $order['delivery_partner_id'] ? 'Reassign Rider' : 'Assign Rider' ?>
                                </button>
                            </form>
                        <?php elseif ($order['partner_name']): ?>
                            <div class="bg-indigo-50 border border-indigo-100 rounded-xl p-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-full bg-indigo-200 flex items-center justify-center text-indigo-700">
                                        <i class="fas fa-motorcycle"></i>
                                    </div>
                                    <div>
                                        <div class="font-bold text-indigo-900"><?= htmlspecialchars($order['partner_name']) ?></div>
                                        <div class="text-xs text-indigo-700"><?= htmlspecialchars($order['partner_phone']) ?></div>
                                    </div>
                                </div>
                            </div>
                        <?php else: ?>
                            <p class="text-gray-400 italic text-sm">No rider assigned for this completed order.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sidebar Info -->
        <div class="space-y-8 text-sm">
            <!-- Customer Info -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 space-y-4">
                <h4 class="font-bold text-gray-900 uppercase tracking-widest text-xs border-b border-gray-100 pb-3">Customer Info</h4>
                <div class="space-y-3">
                    <div class="flex items-start gap-3">
                        <div class="w-8 h-8 rounded-full bg-green-100 flex items-center justify-center text-green-700 flex-shrink-0">
                            <i class="fas fa-user"></i>
                        </div>
                        <div>
                            <div class="font-bold text-gray-900"><?= htmlspecialchars($order['customer_name']) ?></div>
                            <div class="text-gray-500 text-xs"><?= htmlspecialchars($order['customer_email']) ?></div>
                        </div>
                    </div>
                    <div class="flex items-start gap-3">
                        <div class="w-8 h-8 rounded-full bg-blue-100 flex items-center justify-center text-blue-700 flex-shrink-0">
                            <i class="fas fa-phone"></i>
                        </div>
                        <div class="font-bold text-gray-900 leading-8"><?= htmlspecialchars($order['customer_phone']) ?></div>
                    </div>
                </div>
            </div>

            <!-- Delivery Address -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 space-y-4">
                <h4 class="font-bold text-gray-900 uppercase tracking-widest text-xs border-b border-gray-100 pb-3">Delivery Destination</h4>
                <div class="flex items-start gap-3">
                    <div class="w-8 h-8 rounded-full bg-indigo-100 flex items-center justify-center text-indigo-700 flex-shrink-0">
                        <i class="fas fa-map-marker-alt"></i>
                    </div>
                    <div class="text-gray-900 font-medium leading-relaxed">
                        <?= nl2br(htmlspecialchars($order['delivery_address'])) ?>
                    </div>
                </div>
                <?php if ($order['notes']): ?>
                    <div class="mt-4 pt-4 border-t border-gray-50">
                        <div class="text-[10px] font-black text-gray-400 uppercase mb-1">Customer Notes</div>
                        <p class="text-gray-600 italic">"<?= htmlspecialchars($order['notes']) ?>"</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Order Timeline -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 space-y-4">
                <h4 class="font-bold text-gray-900 uppercase tracking-widest text-xs border-b border-gray-100 pb-3">Timing</h4>
                <div class="space-y-4">
                    <div class="flex justify-between items-center text-xs">
                        <span class="text-gray-500 font-medium uppercase">Placed at</span>
                        <span class="font-bold text-gray-900"><?= date('M j, Y - g:i A', strtotime($order['created_at'])) ?></span>
                    </div>
                    <div class="flex justify-between items-center text-xs">
                        <span class="text-gray-500 font-medium uppercase">Last Updated</span>
                        <span class="font-bold text-gray-900"><?= date('M j, Y - g:i A', strtotime($order['updated_at'])) ?></span>
                    </div>
                </div>
            </div>
            
            <!-- Payment Info -->
            <div class="bg-indigo-600 rounded-2xl shadow-md p-6 text-white space-y-4">
                <h4 class="font-bold uppercase tracking-widest text-xs border-b border-indigo-500 pb-3 opacity-90">Payment Details</h4>
                <div class="flex justify-between items-end">
                    <div>
                        <div class="text-[10px] font-bold opacity-80 uppercase">Method</div>
                        <div class="text-lg font-black uppercase tracking-wider"><?= $order['payment_method'] ?></div>
                    </div>
                    <div class="text-right">
                        <div class="text-[10px] font-bold opacity-80 uppercase">Status</div>
                        <div class="px-2 py-0.5 rounded-lg bg-white/20 text-xs font-black uppercase"><?= $order['payment_status'] ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
