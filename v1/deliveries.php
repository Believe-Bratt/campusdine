<?php
// api/v1/deliveries.php

$method = $_SERVER['REQUEST_METHOD'];

// Auth Check (Delivery Role)
$token = getBearerToken();
$user = validateJWT($token);
if (!$user || $user['role'] !== 'delivery') {
    jsonResponse(['message' => 'Unauthorized. Delivery Partner access required.'], 403);
}

// Use the correct index from the main router (deliveries is at index 2, so action is at index 3)
$action = $uri[ID_ACTION_IDX] ?? null;
$sub_action = $uri[SUB_RESOURCE_IDX] ?? null;

if ($method == 'GET' && $action == 'available') {
    getAvailableDeliveries($pdo);
} elseif ($method == 'GET' && $action == 'my') {
    getMyDeliveries($pdo, $user['id']);
} elseif ($method == 'GET' && $action == 'dashboard' && $sub_action == 'stats') {
    getDashboardStats($pdo, $user['id']);
} elseif ($method == 'POST' && $action == 'accept') {
    acceptDelivery($pdo, $user['id']);
} elseif ($method == 'POST' && $action == 'pickup') {
    pickedUpDelivery($pdo, $user['id']);
} elseif ($method == 'POST' && $action == 'delivered') {
    completeDelivery($pdo, $user['id']);
} elseif ($method == 'POST' && $action == 'points' && $sub_action == 'award') {
    awardDeliveryPoints($pdo, $user['id']);
} elseif ($method == 'GET' && $action == 'points') {
    getDeliveryPoints($pdo, $user['id']);
} else {
    jsonResponse(['message' => 'Endpoint not found'], 404);
}

function getAvailableDeliveries($pdo)
{
    // Orders ready for delivery but not assigned
    try {
        $stmt = $pdo->prepare("SELECT o.*, v.store_name, v.address as pickup_address FROM orders o JOIN vendors v ON o.vendor_id = v.id WHERE o.status = 'ready' AND o.delivery_partner_id IS NULL");
        $stmt->execute();
        jsonResponse($stmt->fetchAll(PDO::FETCH_ASSOC));
    } catch (PDOException $e) {
        jsonResponse(['message' => 'Error: ' . $e->getMessage()], 500);
    }
}

function acceptDelivery($pdo, $user_id)
{
    $data = getInput();
    if (!isset($data['order_id'])) {
        jsonResponse(['message' => 'Order ID required'], 400);
    }

    $order_id = intval($data['order_id']);

    try {
        $pdo->beginTransaction();

        // Check if order is still available
        $stmt = $pdo->prepare("SELECT id FROM orders WHERE id = :id AND status = 'ready' AND delivery_partner_id IS NULL FOR UPDATE");
        $stmt->execute([':id' => $order_id]);

        if ($stmt->fetch()) {
            // Keep status as ready for vendor clarity, but mark as assigned to this partner
            $stmt = $pdo->prepare("UPDATE orders SET delivery_partner_id = :dpid WHERE id = :id");
            $stmt->execute([':dpid' => $user_id, ':id' => $order_id]);

            $stmt = $pdo->prepare("INSERT INTO deliveries (order_id, delivery_partner_id, status) VALUES (:oid, :dpid, 'assigned')");
            $stmt->execute([':oid' => $order_id, ':dpid' => $user_id]);

            // Get delivery partner name for notification
            $stmtDP = $pdo->prepare("SELECT u.name FROM users u WHERE u.id = ?");
            $stmtDP->execute([$user_id]);
            $dpName = $stmtDP->fetch();
            
            // Notify Student with all notification types (in-app + email)
            $stmtStudent = $pdo->prepare("SELECT user_id FROM orders WHERE id = ?");
            $stmtStudent->execute([$order_id]);
            $order = $stmtStudent->fetch();
            if ($order) {
                sendDeliveryNotification(
                    $pdo,
                    $order['user_id'],
                    $order_id,
                    'assigned',
                    $dpName['name'] ?? 'Delivery Partner',
                    '15-20 mins'
                );
            }

            $pdo->commit();
            jsonResponse(['message' => 'Delivery accepted']);
        } else {
            $pdo->rollBack();
            jsonResponse(['message' => 'Order no longer available'], 409);
        }

    } catch (PDOException $e) {
        $pdo->rollBack();
        jsonResponse(['message' => 'Error: ' . $e->getMessage()], 500);
    }
}

function pickedUpDelivery($pdo, $user_id)
{
    $data = getInput();
    if (!isset($data['order_id'])) {
        jsonResponse(['message' => 'Order ID required'], 400);
    }

    $order_id = intval($data['order_id']);

    try {
        $pdo->beginTransaction();

        // Check if order is assigned to this partner and is ready
        $stmt = $pdo->prepare("SELECT id FROM orders WHERE id = :id AND delivery_partner_id = :dpid AND status = 'ready' FOR UPDATE");
        $stmt->execute([':id' => $order_id, ':dpid' => $user_id]);

        if ($stmt->fetch()) {
            // Update order status to out_for_delivery
            $stmt = $pdo->prepare("UPDATE orders SET status = 'out_for_delivery', updated_at = NOW() WHERE id = :id");
            $stmt->execute([':id' => $order_id]);

            // Update delivery record
            $stmt = $pdo->prepare("UPDATE deliveries SET status = 'picked_up', pickup_time = NOW() WHERE order_id = :oid AND delivery_partner_id = :dpid AND status = 'assigned'");
            $stmt->execute([':oid' => $order_id, ':dpid' => $user_id]);

            // Get delivery partner name for notification
            $stmtDP = $pdo->prepare("SELECT u.name FROM users u WHERE u.id = ?");
            $stmtDP->execute([$user_id]);
            $dpName = $stmtDP->fetch();
            
            // Notify Student with all notification types (in-app + email)
            $stmtStudent = $pdo->prepare("SELECT user_id FROM orders WHERE id = ?");
            $stmtStudent->execute([$order_id]);
            $order = $stmtStudent->fetch();
            if ($order) {
                sendDeliveryNotification(
                    $pdo,
                    $order['user_id'],
                    $order_id,
                    'picked_up',
                    $dpName['name'] ?? 'Delivery Partner',
                    '10-15 mins'
                );
            }

            $pdo->commit();
            jsonResponse(['message' => 'Order marked as picked up']);
        } else {
            $pdo->rollBack();
            jsonResponse(['message' => 'Order not found, not assigned to you, or not ready for pickup'], 403);
        }

    } catch (PDOException $e) {
        $pdo->rollBack();
        jsonResponse(['message' => 'Error: ' . $e->getMessage()], 500);
    }
}

function getMyDeliveries($pdo, $user_id)
{
    // Get deliveries assigned to this delivery partner
    try {
        $stmt = $pdo->prepare("SELECT d.*, o.*, v.store_name, v.address as pickup_address, 
            u.name as customer_name, u.phone as customer_phone, u.address as customer_address
            FROM deliveries d 
            JOIN orders o ON d.order_id = o.id 
            JOIN vendors v ON o.vendor_id = v.id 
            JOIN users u ON o.user_id = u.id 
            WHERE d.delivery_partner_id = :dpid 
            ORDER BY d.created_at DESC");
        $stmt->execute([':dpid' => $user_id]);
        jsonResponse($stmt->fetchAll(PDO::FETCH_ASSOC));
    } catch (PDOException $e) {
        jsonResponse(['message' => 'Error: ' . $e->getMessage()], 500);
    }
}

function completeDelivery($pdo, $user_id)
{
    $data = getInput();
    if (!isset($data['order_id'])) {
        jsonResponse(['message' => 'Order ID required'], 400);
    }

    $order_id = intval($data['order_id']);

    try {
        $pdo->beginTransaction();

        // Check if order is assigned to this partner and is out_for_delivery
        $stmt = $pdo->prepare("SELECT id FROM orders WHERE id = :id AND delivery_partner_id = :dpid AND status = 'out_for_delivery' FOR UPDATE");
        $stmt->execute([':id' => $order_id, ':dpid' => $user_id]);

        if ($stmt->fetch()) {
            // Update order status to delivered
            $stmt = $pdo->prepare("UPDATE orders SET status = 'delivered', updated_at = NOW() WHERE id = :id");
            $stmt->execute([':id' => $order_id]);

            // Update delivery record
            $stmt = $pdo->prepare("UPDATE deliveries SET status = 'delivered', delivery_time = NOW() WHERE order_id = :oid AND delivery_partner_id = :dpid");
            $stmt->execute([':oid' => $order_id, ':dpid' => $user_id]);

            // Get delivery partner name for notification
            $stmtDP = $pdo->prepare("SELECT u.name FROM users u WHERE u.id = ?");
            $stmtDP->execute([$user_id]);
            $dpName = $stmtDP->fetch();
            
            // Notify Student with all notification types (in-app + email)
            $stmtStudent = $pdo->prepare("SELECT user_id FROM orders WHERE id = ?");
            $stmtStudent->execute([$order_id]);
            $order = $stmtStudent->fetch();
            if ($order) {
                sendDeliveryNotification(
                    $pdo,
                    $order['user_id'],
                    $order_id,
                    'delivered',
                    $dpName['name'] ?? 'Delivery Partner',
                    ''
                );
            }
            
            // Auto-award points for completed delivery
            $POINTS_PER_DELIVERY = 10;
            
            // Add points_awarded column if it doesn't exist
            try {
                $pdo->exec("ALTER TABLE deliveries ADD COLUMN IF NOT EXISTS points_awarded TINYINT(1) DEFAULT 0");
            } catch (PDOException $e) {
                // Column might already exist, continue
            }
            
            // Check if points already awarded for this delivery
            $stmtPointsCheck = $pdo->prepare("SELECT points_awarded FROM deliveries WHERE order_id = ? AND delivery_partner_id = ?");
            $stmtPointsCheck->execute([$order_id, $user_id]);
            $pointsStatus = $stmtPointsCheck->fetch();
            
            if ($pointsStatus && !$pointsStatus['points_awarded']) {
                // Create delivery_points table if not exists
                try {
                    $pdo->exec("
                        CREATE TABLE IF NOT EXISTS delivery_points (
                            id INT AUTO_INCREMENT PRIMARY KEY,
                            user_id INT NOT NULL,
                            order_id INT NOT NULL,
                            points INT NOT NULL DEFAULT 0,
                            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                            UNIQUE KEY unique_order (order_id),
                            INDEX idx_user (user_id)
                        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
                    ");
                } catch (PDOException $e) {
                    // Table might already exist
                }
                
                // Award points
                $stmtAwardPoints = $pdo->prepare("INSERT INTO delivery_points (user_id, order_id, points) VALUES (?, ?, ?)");
                $stmtAwardPoints->execute([$user_id, $order_id, $POINTS_PER_DELIVERY]);
                
                // Mark as awarded
                $stmtMarkAwarded = $pdo->prepare("UPDATE deliveries SET points_awarded = 1 WHERE order_id = ? AND delivery_partner_id = ?");
                $stmtMarkAwarded->execute([$order_id, $user_id]);
            }

            $pdo->commit();
            jsonResponse(['message' => 'Order marked as delivered', 'points_earned' => $POINTS_PER_DELIVERY]);
        } else {
            $pdo->rollBack();
            jsonResponse(['message' => 'Order not found, not assigned to you, or not out for delivery'], 403);
        }

    } catch (PDOException $e) {
        $pdo->rollBack();
        jsonResponse(['message' => 'Error: ' . $e->getMessage()], 500);
    }
}

function getDashboardStats($pdo, $user_id)
{
    try {
        // Get total completed deliveries
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM deliveries WHERE delivery_partner_id = ? AND status = 'delivered'");
        $stmt->execute([$user_id]);
        $completed = $stmt->fetchColumn();

        // Get pending deliveries (assigned or picked up)
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM deliveries WHERE delivery_partner_id = ? AND status IN ('assigned', 'picked_up')");
        $stmt->execute([$user_id]);
        $pending = $stmt->fetchColumn();

        // Get total earnings (from delivered orders - this assumes delivery fee is tracked)
        $stmt = $pdo->prepare("SELECT SUM(o.delivery_fee) FROM orders o JOIN deliveries d ON o.id = d.order_id WHERE d.delivery_partner_id = ? AND d.status = 'delivered'");
        $stmt->execute([$user_id]);
        $earnings = $stmt->fetchColumn() ?: 0;

        jsonResponse([
            'completed_deliveries' => intval($completed),
            'pending_deliveries' => intval($pending),
            'total_earnings' => floatval($earnings)
        ]);
    } catch (PDOException $e) {
        jsonResponse(['message' => 'Error: ' . $e->getMessage()], 500);
    }
}

/**
 * Award points to delivery partner for completed delivery
 * Points are awarded automatically when a delivery is marked as delivered
 * But this endpoint allows manual awarding or recalculation
 */
function awardDeliveryPoints($pdo, $user_id)
{
    $data = getInput();
    $order_id = isset($data['order_id']) ? intval($data['order_id']) : null;
    
    if (!$order_id) {
        jsonResponse(['message' => 'Order ID is required'], 400);
    }
    
    // Points configuration
    $POINTS_PER_DELIVERY = 10; // Points awarded per completed delivery
    $BONUS_POINTS = 5; // Bonus points for on-time delivery (optional)
    
    try {
        // Verify the delivery exists and was completed by this delivery partner
        $stmt = $pdo->prepare("
            SELECT d.id, d.status, d.points_awarded
            FROM deliveries d
            WHERE d.order_id = ? AND d.delivery_partner_id = ?
        ");
        $stmt->execute([$order_id, $user_id]);
        $delivery = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$delivery) {
            jsonResponse(['message' => 'Delivery not found or not assigned to you'], 404);
        }
        
        if ($delivery['status'] !== 'delivered') {
            jsonResponse(['message' => 'Delivery must be completed before awarding points'], 400);
        }
        
        if ($delivery['points_awarded']) {
            jsonResponse(['message' => 'Points already awarded for this delivery', 'points_awarded' => $POINTS_PER_DELIVERY], 200);
        }
        
        // Award points - create or update delivery_points table
        $pdo->beginTransaction();
        
        // Check if delivery_points table exists, if not create it
        try {
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS delivery_points (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    user_id INT NOT NULL,
                    order_id INT NOT NULL,
                    points INT NOT NULL DEFAULT 0,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    UNIQUE KEY unique_order (order_id),
                    INDEX idx_user (user_id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
        } catch (PDOException $e) {
            // Table might already exist, continue
        }
        
        // Insert points record
        $stmt = $pdo->prepare("
            INSERT INTO delivery_points (user_id, order_id, points)
            VALUES (?, ?, ?)
        ");
        $stmt->execute([$user_id, $order_id, $POINTS_PER_DELIVERY]);
        
        // Update delivery record to mark points as awarded
        $stmt = $pdo->prepare("UPDATE deliveries SET points_awarded = 1 WHERE order_id = ? AND delivery_partner_id = ?");
        $stmt->execute([$order_id, $user_id]);
        
        // Get total points
        $stmt = $pdo->prepare("SELECT SUM(points) FROM delivery_points WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $total_points = $stmt->fetchColumn() ?: 0;
        
        $pdo->commit();
        
        jsonResponse([
            'message' => 'Points awarded successfully',
            'order_id' => $order_id,
            'points_awarded' => $POINTS_PER_DELIVERY,
            'total_points' => intval($total_points)
        ], 201);
        
    } catch (PDOException $e) {
        $pdo->rollBack();
        jsonResponse(['message' => 'Error awarding points: ' . $e->getMessage()], 500);
    }
}

/**
 * Get delivery points for the authenticated delivery partner
 */
function getDeliveryPoints($pdo, $user_id)
{
    try {
        // Check if delivery_points table exists
        $stmt = $pdo->prepare("SHOW TABLES LIKE 'delivery_points'");
        $stmt->execute();
        
        if (!$stmt->fetch()) {
            jsonResponse([
                'total_points' => 0,
                'total_deliveries' => 0,
                'recent_points' => []
            ]);
        }
        
        // Get total points
        $stmt = $pdo->prepare("SELECT COALESCE(SUM(points), 0) FROM delivery_points WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $total_points = $stmt->fetchColumn() ?: 0;
        
        // Get total completed deliveries
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM deliveries WHERE delivery_partner_id = ? AND status = 'delivered'");
        $stmt->execute([$user_id]);
        $total_deliveries = $stmt->fetchColumn() ?: 0;
        
        // Get recent points history
        $stmt = $pdo->prepare("
            SELECT dp.order_id, dp.points, dp.created_at, o.total_amount
            FROM delivery_points dp
            JOIN orders o ON dp.order_id = o.id
            WHERE dp.user_id = ?
            ORDER BY dp.created_at DESC
            LIMIT 10
        ");
        $stmt->execute([$user_id]);
        $recent_points = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Calculate tier based on total deliveries
        $tier = 'Bronze';
        $next_tier = 'Silver';
        $points_to_next = 50;
        
        if ($total_deliveries >= 100) {
            $tier = 'Platinum';
            $next_tier = null;
            $points_to_next = 0;
        } elseif ($total_deliveries >= 50) {
            $tier = 'Gold';
            $next_tier = 'Platinum';
            $points_to_next = 100 - $total_deliveries;
        } elseif ($total_deliveries >= 25) {
            $tier = 'Silver';
            $next_tier = 'Gold';
            $points_to_next = 50 - $total_deliveries;
        }
        
        jsonResponse([
            'total_points' => intval($total_points),
            'total_deliveries' => intval($total_deliveries),
            'tier' => $tier,
            'next_tier' => $next_tier,
            'points_to_next_tier' => $points_to_next,
            'recent_points' => $recent_points
        ]);
        
    } catch (PDOException $e) {
        jsonResponse(['message' => 'Error: ' . $e->getMessage()], 500);
    }
}
?>

