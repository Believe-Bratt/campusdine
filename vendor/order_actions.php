<?php
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';

if (!isset($_SESSION['vendor_logged_in']) || $_SESSION['vendor_logged_in'] !== true) {
    die("Unauthorized");
}

$vendor_id = $_SESSION['vendor_id'];
$action = $_GET['action'] ?? '';

if ($action === 'update_status') {
    $id = $_GET['id'] ?? 0;
    $status = $_GET['status'] ?? '';

    $allowed_statuses = ['preparing', 'ready', 'cancelled'];
    if (!in_array($status, $allowed_statuses)) {
        die("Invalid status");
    }

    try {
        // Ensure order belongs to vendor
        $stmt = $pdo->prepare("SELECT o.*, u.id as customer_user_id FROM orders o JOIN users u ON o.user_id = u.id WHERE o.id = ? AND o.vendor_id = ?");
        $stmt->execute([$id, $vendor_id]);
        $order = $stmt->fetch();
        if (!$order) {
            die("Order not found or access denied");
        }

        $stmt = $pdo->prepare("UPDATE orders SET status = ?, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$status, $id]);

        // LOG ACTIVITY
        logActivity($pdo, $_SESSION['user_id'], 'Order Status Change', "Changed order #$id to $status");

        // Send notifications based on status
        $statusMessages = [
            'preparing' => [
                'title' => 'Order Being Prepared',
                'message' => "Your order #$id is now being prepared!"
            ],
            'ready' => [
                'title' => 'Order Ready for Pickup',
                'message' => "Your order #$id is ready! A delivery partner will pick it up soon."
            ],
            'cancelled' => [
                'title' => 'Order Cancelled',
                'message' => "Your order #$id has been cancelled by the vendor."
            ]
        ];

        if (isset($statusMessages[$status])) {
            sendNotification(
                $pdo,
                $order['customer_user_id'],
                $statusMessages[$status]['title'],
                $statusMessages[$status]['message'],
                'order',
                ['order_id' => $id, 'status' => $status]
            );
        }

        header("Location: orders.php?success=updated");
    } catch (PDOException $e) {
        die("Error updating order: " . $e->getMessage());
    }
} elseif ($action === 'assign_delivery_partner') {
    $order_id = $_POST['order_id'] ?? 0;
    $delivery_partner_id = $_POST['delivery_partner_id'] ?? 0;

    if (!$order_id || !$delivery_partner_id) {
        die("Order ID and Delivery Partner ID are required");
    }

    try {
        // Ensure order belongs to vendor and is in 'ready' status
        $stmt = $pdo->prepare("SELECT id, status FROM orders WHERE id = ? AND vendor_id = ?");
        $stmt->execute([$order_id, $vendor_id]);
        $order = $stmt->fetch();

        if (!$order) {
            die("Order not found or access denied");
        }

        if (!in_array($order['status'], ['preparing', 'ready'])) {
            die("Order must be in 'preparing' or 'ready' status to assign a delivery partner");
        }

        // Verify delivery partner exists and is active
        $stmt = $pdo->prepare("SELECT id FROM users WHERE id = ? AND role = 'delivery' AND status = 'active'");
        $stmt->execute([$delivery_partner_id]);
        if (!$stmt->fetch()) {
            die("Invalid or inactive delivery partner");
        }

        // Assign delivery partner to order
        $stmt = $pdo->prepare("UPDATE orders SET delivery_partner_id = ?, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$delivery_partner_id, $order_id]);

        // Create or update delivery record
        $stmt = $pdo->prepare("SELECT id FROM deliveries WHERE order_id = ?");
        $stmt->execute([$order_id]);
        $existing_delivery = $stmt->fetch();

        if ($existing_delivery) {
            // Update existing delivery record
            $stmt = $pdo->prepare("UPDATE deliveries SET delivery_partner_id = ? WHERE order_id = ?");
            $stmt->execute([$delivery_partner_id, $order_id]);
        } else {
            // Create new delivery record
            $stmt = $pdo->prepare("INSERT INTO deliveries (order_id, delivery_partner_id, status) VALUES (?, ?, 'assigned')");
            $stmt->execute([$order_id, $delivery_partner_id]);
        }

        // Get delivery partner name for logging
        $stmt = $pdo->prepare("SELECT name FROM users WHERE id = ?");
        $stmt->execute([$delivery_partner_id]);
        $partner = $stmt->fetch();

        // LOG ACTIVITY
        logActivity($pdo, $_SESSION['user_id'], 'Assign Delivery Partner', "Assigned delivery partner '{$partner['name']}' to order #$order_id");

        // Notify delivery partner with all notification types
        sendNotification(
            $pdo,
            $delivery_partner_id,
            'New Delivery Assignment',
            "You have been assigned to deliver order #$order_id!",
            'order',
            ['order_id' => $order_id, 'type' => 'delivery_assignment']
        );

        // Also notify the customer that a rider has been assigned
        $stmt = $pdo->prepare("SELECT user_id FROM orders WHERE id = ?");
        $stmt->execute([$order_id]);
        $order_customer = $stmt->fetch();
        if ($order_customer) {
            sendNotification(
                $pdo,
                $order_customer['user_id'],
                'Rider Assigned',
                "A rider has been assigned to pick up your order #$order_id!",
                'order',
                ['order_id' => $order_id, 'type' => 'rider_assigned']
            );
        }

        header("Location: orders.php?success=partner_assigned");
    } catch (PDOException $e) {
        die("Error assigning delivery partner: " . $e->getMessage());
    }
} else {
    header("Location: orders.php");
}
