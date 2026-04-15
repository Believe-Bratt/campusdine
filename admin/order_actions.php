<?php
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';
require_once '../includes/phpmailer.php';
verifyAdmin();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $action = $_POST['action'];
    $order_id = intval($_POST['order_id']);

    if ($action == 'cancel') {
        $stmt = $pdo->prepare("UPDATE orders SET status = 'cancelled' WHERE id = :id AND status != 'delivered'");
        $stmt->execute([':id' => $order_id]);

        // Get order details for notification
        $stmtOrder = $pdo->prepare("SELECT v.store_name, o.total_amount, o.user_id FROM orders o JOIN vendors v ON o.vendor_id = v.id WHERE o.id = ?");
        $stmtOrder->execute([$order_id]);
        $orderInfo = $stmtOrder->fetch();

        // Notify Student with in-app + email notification
        if ($orderInfo && $orderInfo['user_id']) {
            sendOrderNotification(
                $pdo,
                $orderInfo['user_id'],
                $order_id,
                'cancelled',
                "Your order #$order_id has been cancelled by the admin.",
                [
                    'vendor' => $orderInfo['store_name'] ?? 'Unknown',
                    'total' => floatval($orderInfo['total_amount'] ?? 0),
                    'items' => ''
                ]
            );
        }

        logActivity($pdo, $_SESSION['admin_id'] ?? 1, 'Cancel Order', "Cancelled order ID: $order_id");
    }

    header("Location: order_details.php?id=" . $order_id);
    exit;
}
?>