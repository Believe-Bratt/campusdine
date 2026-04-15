<?php
// api/v1/orders.php

$method = $_SERVER['REQUEST_METHOD'];
$order_id = isset($uri[ID_ACTION_IDX]) && is_numeric($uri[ID_ACTION_IDX]) ? intval($uri[ID_ACTION_IDX]) : null;

// Auth Check
$token = getBearerToken();
$user = validateJWT($token);
if (!$user) {
    jsonResponse(['message' => 'Unauthorized'], 401);
}

if ($method == 'GET') {
    if ($order_id) {
        getOrderDetails($pdo, $order_id, $user['id'], $user['role']);
    } else {
        getUserOrders($pdo, $user['id'], $user['role']);
    }
} elseif ($method == 'POST' && !$order_id) {
    createOrder($pdo, $user['id']);
} elseif ($method == 'PUT' && $order_id) {
    // Update status or rate
    updateOrder($pdo, $order_id, $user, $uri);
} else {
    jsonResponse(['message' => 'Invalid Request Method'], 405);
}

function getUserOrders($pdo, $user_id, $role)
{
    $params = [':id' => $user_id];

    if ($role == 'vendor') {
        // Find vendor id
        $stmtV = $pdo->prepare("SELECT id FROM vendors WHERE user_id = :uid");
        $stmtV->execute([':uid' => $user_id]);
        $vendor = $stmtV->fetch();

        if ($vendor) {
            $sql = "SELECT o.*, u.name as customer_name FROM orders o JOIN users u ON o.user_id = u.id WHERE o.vendor_id = :id ORDER BY o.created_at DESC";
            $params[':id'] = $vendor['id'];
        } else {
            // Role is vendor but no profile? Return empty or their own student orders?
            // Let's return empty to be safe or show their student orders if any.
            // For now, let's treat them as a student regarding orders if no vendor profile found.
            $sql = "SELECT o.*, v.store_name FROM orders o JOIN vendors v ON o.vendor_id = v.id WHERE o.user_id = :id ORDER BY o.created_at DESC";
        }
    } else {
        $sql = "SELECT o.*, v.store_name FROM orders o JOIN vendors v ON o.vendor_id = v.id WHERE o.user_id = :id ORDER BY o.created_at DESC";
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    jsonResponse($stmt->fetchAll(PDO::FETCH_ASSOC));
}

function getOrderDetails($pdo, $order_id, $user_id, $role)
{
    // Security check: Order must belong to user or vendor
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = :id");
    $stmt->execute([':id' => $order_id]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$order) {
        jsonResponse(['message' => 'Order not found'], 404);
    }

    if ($role == 'student' && $order['user_id'] != $user_id) {
        jsonResponse(['message' => 'Unauthorized Access to Order'], 403);
    }

    // Fetch items
    $stmt = $pdo->prepare("SELECT oi.*, p.name as product_name FROM order_items oi JOIN products p ON oi.product_id = p.id WHERE oi.order_id = :id");
    $stmt->execute([':id' => $order_id]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $order['items'] = $items;
    jsonResponse($order);
}

function createOrder($pdo, $user_id)
{
    // ── Enforce platform settings ──────────────────────────────────────
    $sysSettings = getSettings();
    if (!($sysSettings['orders_open'] ?? true)) {
        jsonResponse(['message' => 'Orders are currently closed. Please check back later.'], 503);
    }
    // ──────────────────────────────────────────────────────────────────

    $data = getInput();

    if (!isset($data['vendor_id']) || !isset($data['items']) || !is_array($data['items'])) {
        jsonResponse(['message' => 'Invalid order data'], 400);
    }

    $vendor_id = intval($data['vendor_id']);
    $items = $data['items'];
    $delivery_address = isset($data['delivery_address']) ? sanitizeInput($data['delivery_address']) : 'Default Address';
    $notes = isset($data['notes']) ? sanitizeInput($data['notes']) : '';

    try {
        $pdo->beginTransaction();

        // Calculate total amount from DB prices
        $total_amount = 0;
        $order_items_data = [];

        foreach ($items as $item) {
            $stmt = $pdo->prepare("SELECT price FROM products WHERE id = :pid AND vendor_id = :vid AND is_available = 1");
            $stmt->execute([':pid' => $item['product_id'], ':vid' => $vendor_id]);
            $product = $stmt->fetch();

            if (!$product) {
                $pdo->rollBack();
                jsonResponse(['message' => 'Product ' . $item['product_id'] . ' not available'], 400);
            }

            $price = $product['price'];
            $qty = intval($item['quantity']);
            $line_total = $price * $qty;
            $total_amount += $line_total;

            $order_items_data[] = [
                'product_id' => $item['product_id'],
                'quantity' => $qty,
                'price' => $price,
                'total' => $line_total
            ];
        }

        // ── Settings-driven order constraints ──────────────────────────
        $minOrder = floatval($sysSettings['min_order'] ?? 10.00);
        $maxOrder = floatval($sysSettings['max_order'] ?? 0);
        $deliveryFee = floatval($sysSettings['delivery_fee'] ?? 5.00);
        $freeAbove = floatval($sysSettings['free_delivery_above'] ?? 0);
        $serviceCharge = floatval($sysSettings['service_charge'] ?? 0);
        $taxRate = floatval($sysSettings['tax_rate'] ?? 0);

        if ($total_amount < $minOrder) {
            $pdo->rollBack();
            $sym = $sysSettings['currency_symbol'] ?? '₵';
            jsonResponse(['message' => "Minimum order amount is {$sym}{$minOrder}. Your total is {$sym}{$total_amount}."], 400);
        }

        if ($maxOrder > 0 && $total_amount > $maxOrder) {
            $pdo->rollBack();
            $sym = $sysSettings['currency_symbol'] ?? '₵';
            jsonResponse(['message' => "Maximum order amount is {$sym}{$maxOrder}. Please reduce your cart."], 400);
        }

        // Apply free delivery threshold
        if ($freeAbove > 0 && $total_amount >= $freeAbove) {
            $deliveryFee = 0;
        }

        // Apply service charge and tax
        $service = $serviceCharge > 0 ? round($total_amount * ($serviceCharge / 100), 2) : 0;
        $tax = $taxRate > 0 ? round(($total_amount + $service) * ($taxRate / 100), 2) : 0;
        $grand_total = $total_amount + $deliveryFee + $service + $tax;
        // ──────────────────────────────────────────────────────────────

        // Insert Order
        $stmt = $pdo->prepare("INSERT INTO orders (user_id, vendor_id, total_amount, delivery_fee, delivery_address, notes, status) VALUES (:uid, :vid, :total, :fee, :addr, :notes, 'pending')");
        $stmt->execute([
            ':uid' => $user_id,
            ':vid' => $vendor_id,
            ':total' => $grand_total,
            ':fee' => $deliveryFee,
            ':addr' => $delivery_address,
            ':notes' => $notes
        ]);

        $order_id = $pdo->lastInsertId();

        // Insert Order Items
        $stmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, price, total) VALUES (:oid, :pid, :qty, :price, :total)");
        foreach ($order_items_data as $item) {
            $stmt->execute([
                ':oid' => $order_id,
                ':pid' => $item['product_id'],
                ':qty' => $item['quantity'],
                ':price' => $item['price'],
                ':total' => $item['total']
            ]);
        }

        // Get order details for notification
        $stmtOrder = $pdo->prepare("SELECT v.store_name, o.total_amount FROM orders o JOIN vendors v ON o.vendor_id = v.id WHERE o.id = ?");
        $stmtOrder->execute([$order_id]);
        $orderInfo = $stmtOrder->fetch();

        // Get order items
        $stmtItems = $pdo->prepare("SELECT p.name, oi.quantity FROM order_items oi JOIN products p ON oi.product_id = p.id WHERE oi.order_id = ?");
        $stmtItems->execute([$order_id]);
        $items = $stmtItems->fetchAll(PDO::FETCH_ASSOC);
        $itemsText = implode(', ', array_map(fn($i) => $i['quantity'] . 'x ' . $i['name'], $items));

        // Send notification to customer with full order details (in-app + email)
        sendOrderNotification(
            $pdo,
            $user_id,
            $order_id,
            'confirmed',
            "Your order #$order_id has been placed successfully!",
            [
                'vendor' => $orderInfo['store_name'] ?? 'Unknown',
                'total' => floatval($orderInfo['total_amount'] ?? 0),
                'items' => $itemsText
            ]
        );

        // Notify Vendor with all notification types (in-app + email)
        $stmtVendor = $pdo->prepare("SELECT u.id, u.fcm_token FROM users u JOIN vendors v ON v.user_id = u.id WHERE v.id = ?");
        $stmtVendor->execute([$vendor_id]);
        $vendorUser = $stmtVendor->fetch();
        if ($vendorUser) {
            sendOrderNotification(
                $pdo,
                $vendorUser['id'],
                $order_id,
                'new_order',
                "You have a new order #$order_id!",
                [
                    'vendor' => $orderInfo['store_name'] ?? 'Your Store',
                    'total' => floatval($orderInfo['total_amount'] ?? 0),
                    'items' => $itemsText
                ]
            );
        }

        $pdo->commit();
        jsonResponse(['message' => 'Order placed successfully', 'order_id' => $order_id], 201);

    } catch (PDOException $e) {
        $pdo->rollBack();
        jsonResponse(['message' => 'Order failed: ' . $e->getMessage()], 500);
    }
}

function updateOrder($pdo, $id, $user, $uri)
{
    $data = getInput();
    $status = $data['status'] ?? null;

    if ($status) {
        // Validation: Only Vendor can set preparing/ready. Only Delivery can set delivered.
        $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ?");
        $stmt->execute([$id]);
        $order = $stmt->fetch();

        if (!$order) {
            jsonResponse(['message' => 'Order not found'], 404);
        }

        if ($user['role'] == 'vendor' && in_array($status, ['preparing', 'ready'])) {
            // Check if it's their order
            $stmtV = $pdo->prepare("SELECT id FROM vendors WHERE user_id = ?");
            $stmtV->execute([$user['id']]);
            $vendor = $stmtV->fetch();
            if (!$vendor || $vendor['id'] != $order['vendor_id']) {
                jsonResponse(['message' => 'Unauthorized'], 403);
            }
        } elseif ($user['role'] == 'delivery' && $status == 'delivered') {
            if ($order['delivery_partner_id'] != $user['id']) {
                jsonResponse(['message' => 'Unauthorized'], 403);
            }
        } else {
            jsonResponse(['message' => 'Unauthorized or invalid status'], 403);
        }

        $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
        $stmt->execute([$status, $id]);

        if ($status == 'delivered' && $user['role'] == 'delivery') {
            $stmtDel = $pdo->prepare("UPDATE deliveries SET status = 'delivered', delivery_time = NOW() WHERE order_id = ? AND delivery_partner_id = ?");
            $stmtDel->execute([$id, $user['id']]);
        }

        // Notify Student with all notification types (in-app + email)
        $statusMessages = [
            'preparing' => 'Your order is now being prepared!',
            'ready' => 'Your order is ready! A rider will pick it up soon.',
            'out_for_delivery' => 'Your order is on the way!',
            'delivered' => 'Your order has been delivered! Enjoy your meal!',
            'cancelled' => 'Your order has been cancelled.'
        ];

        $message = $statusMessages[$status] ?? "Your order #$id status is now: " . ucfirst(str_replace('_', ' ', $status));

        // Get order details for rich email
        $stmtOrder = $pdo->prepare("SELECT v.store_name, o.total_amount FROM orders o JOIN vendors v ON o.vendor_id = v.id WHERE o.id = ?");
        $stmtOrder->execute([$id]);
        $orderInfo = $stmtOrder->fetch();

        sendOrderNotification(
            $pdo,
            $order['user_id'],
            $id,
            $status,
            $message,
            [
                'vendor' => $orderInfo['store_name'] ?? 'Unknown',
                'total' => floatval($orderInfo['total_amount'] ?? 0),
                'items' => ''
            ]
        );

        jsonResponse(['message' => 'Order updated successfully']);
    }

    if (isset($uri[SUB_RESOURCE_IDX]) && $uri[SUB_RESOURCE_IDX] == 'cancel') {
        // ... handled above by status generally, but keeping if specific endpoint needed
        jsonResponse(['message' => 'Please use status update'], 400);
    }
    jsonResponse(['message' => 'Invalid action'], 400);
}
?>