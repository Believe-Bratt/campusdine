<?php
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';
verifyAdmin();

if (!isset($_GET['id'])) {
    header("Location: orders.php");
    exit;
}

$order_id = intval($_GET['id']);

try {
    // Fetch Order Info
    $stmt = $pdo->prepare("SELECT o.*, u.name as customer_name, u.email as customer_email, u.phone as customer_phone, v.store_name, v.address as vendor_address 
                           FROM orders o 
                           JOIN users u ON o.user_id = u.id 
                           JOIN vendors v ON o.vendor_id = v.id 
                           WHERE o.id = :id");
    $stmt->execute([':id' => $order_id]);
    $order = $stmt->fetch();

    if (!$order) {
        die("Order not found.");
    }

    // Fetch Order Items
    $stmt = $pdo->prepare("SELECT oi.*, p.name as product_name, p.image 
                           FROM order_items oi 
                           JOIN products p ON oi.product_id = p.id 
                           WHERE oi.order_id = :id");
    $stmt->execute([':id' => $order_id]);
    $items = $stmt->fetchAll();

} catch (PDOException $e) {
    die("Error fetching order details: " . $e->getMessage());
}

include 'includes/header.php';
?>

<?php include 'includes/sidebar.php'; ?>

<div class="flex-1 flex flex-col overflow-hidden">
    <header class="flex justify-between items-center py-4 px-6 bg-white border-b-4 border-brand-orange">
        <h2 class="text-2xl font-semibold text-gray-800">Order #
            <?= $order['id'] ?> Details
        </h2>
        <a href="orders.php" class="text-blue-500 hover:underline">Back to Orders</a>
    </header>

    <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-200">
        <div class="container mx-auto px-6 py-8">

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Order Info -->
                <div class="bg-white shadow-md rounded-lg p-6">
                    <h3 class="text-lg font-semibold mb-4 border-b pb-2">Order Information</h3>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <p class="text-gray-600 text-sm">Status</p>
                            <p class="font-medium text-lg uppercase text-brand-orange">
                                <?= str_replace('_', ' ', $order['status']) ?>
                            </p>
                        </div>
                        <div>
                            <p class="text-gray-600 text-sm">Date</p>
                            <p class="font-medium">
                                <?= date('M d, Y H:i', strtotime($order['created_at'])) ?>
                            </p>
                        </div>
                        <div>
                            <p class="text-gray-600 text-sm">Total Amount</p>
                            <p class="font-medium text-lg">GH₵
                                <?= number_format($order['total_amount'], 2) ?>
                            </p>
                        </div>
                        <div>
                            <p class="text-gray-600 text-sm">Payment Method</p>
                            <p class="font-medium uppercase">
                                <?= $order['payment_method'] ?>
                            </p>
                        </div>
                    </div>

                    <?php if ($order['status'] !== 'cancelled' && $order['status'] !== 'delivered'): ?>
                        <div class="mt-6 border-t pt-4">
                            <h4 class="text-md font-semibold mb-2">Actions</h4>
                            <form action="order_actions.php" method="POST"
                                onsubmit="return confirm('Are you sure you want to cancel this order?');">
                                <input type="hidden" name="action" value="cancel">
                                <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                                <button
                                    class="bg-red-500 text-white px-4 py-2 rounded hover:bg-red-600 w-full md:w-auto">Force
                                    Cancel Order</button>
                            </form>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Customer & Vendor Info -->
                <div class="bg-white shadow-md rounded-lg p-6">
                    <h3 class="text-lg font-semibold mb-4 border-b pb-2">Parties Involved</h3>
                    <div class="mb-4">
                        <p class="text-gray-600 text-sm">Customer</p>
                        <p class="font-medium">
                            <?= htmlspecialchars($order['customer_name']) ?>
                        </p>
                        <p class="text-sm text-gray-500">
                            <?= htmlspecialchars($order['customer_email']) ?> |
                            <?= htmlspecialchars($order['customer_phone']) ?>
                        </p>
                        <p class="text-sm text-gray-500 mt-1">Address:
                            <?= htmlspecialchars($order['delivery_address']) ?>
                        </p>
                    </div>
                    <div>
                        <p class="text-gray-600 text-sm">Vendor</p>
                        <p class="font-medium">
                            <?= htmlspecialchars($order['store_name']) ?>
                        </p>
                        <p class="text-sm text-gray-500">
                            <?= htmlspecialchars($order['vendor_address']) ?>
                        </p>
                    </div>
                </div>
            </div>

            <!-- Order Items -->
            <div class="bg-white shadow-md rounded-lg p-6 mt-6">
                <h3 class="text-lg font-semibold mb-4 border-b pb-2">Order Items</h3>
                <div class="overflow-x-auto">
                    <table class="min-w-full w-full table-auto">
                        <thead>
                            <tr class="bg-gray-100 text-gray-600 text-sm leading-normal">
                                <th class="py-2 px-4 text-left">Product</th>
                                <th class="py-2 px-4 text-center">Quantity</th>
                                <th class="py-2 px-4 text-right">Price</th>
                                <th class="py-2 px-4 text-right">Total</th>
                            </tr>
                        </thead>
                        <tbody class="text-gray-600 text-sm">
                            <?php foreach ($items as $item): ?>
                                <tr class="border-b border-gray-100">
                                    <td class="py-2 px-4 text-left font-medium">
                                        <?= htmlspecialchars($item['product_name']) ?>
                                    </td>
                                    <td class="py-2 px-4 text-center">
                                        <?= $item['quantity'] ?>
                                    </td>
                                    <td class="py-2 px-4 text-right">GH₵
                                        <?= number_format($item['price'], 2) ?>
                                    </td>
                                    <td class="py-2 px-4 text-right">GH₵
                                        <?= number_format($item['total'], 2) ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <tr class="bg-gray-50 font-bold">
                                <td colspan="3" class="py-2 px-4 text-right">Subtotal</td>
                                <td class="py-2 px-4 text-right">GH₵
                                    <?= number_format($order['total_amount'] - $order['delivery_fee'], 2) ?>
                                </td>
                            </tr>
                            <tr class="bg-gray-50 font-bold">
                                <td colspan="3" class="py-2 px-4 text-right">Delivery Fee</td>
                                <td class="py-2 px-4 text-right">GH₵
                                    <?= number_format($order['delivery_fee'], 2) ?>
                                </td>
                            </tr>
                            <tr class="bg-gray-100 font-bold text-lg">
                                <td colspan="3" class="py-2 px-4 text-right">Total</td>
                                <td class="py-2 px-4 text-right text-brand-orange">GH₵
                                    <?= number_format($order['total_amount'], 2) ?>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </main>
</div>

<?php include 'includes/footer.php'; ?>