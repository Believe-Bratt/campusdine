<?php
// api/v1/reviews.php

$method = $_SERVER['REQUEST_METHOD'];
$action = isset($uri[ID_ACTION_IDX]) ? $uri[ID_ACTION_IDX] : null;

// Auth Check for methods that require it
if ($method == 'POST' || ($method == 'GET' && $action == 'my-reviews')) {
    $token = getBearerToken();
    $user = validateJWT($token);
    if (!$user) {
        jsonResponse(['message' => 'Unauthorized'], 401);
    }
}

if ($method == 'GET') {
    if ($action == 'my-reviews') {
        getMyReviews($pdo, $user['id']);
    } elseif ($action == 'vendor' && isset($uri[SUB_RESOURCE_IDX]) && is_numeric($uri[SUB_RESOURCE_IDX])) {
        getVendorReviews($pdo, intval($uri[SUB_RESOURCE_IDX]));
    } else {
        jsonResponse(['message' => 'Invalid GET endpoint'], 404);
    }
} elseif ($method == 'POST') {
    addReview($pdo, $user['id']);
} else {
    jsonResponse(['message' => 'Request Method Not Allowed'], 405);
}

function getMyReviews($pdo, $user_id)
{
    try {
        $sql = "SELECT r.*, v.store_name, p.name as product_name 
                FROM reviews r 
                LEFT JOIN vendors v ON r.vendor_id = v.id 
                LEFT JOIN products p ON r.product_id = p.id 
                WHERE r.user_id = :uid 
                ORDER BY r.created_at DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':uid' => $user_id]);
        jsonResponse($stmt->fetchAll(PDO::FETCH_ASSOC));
    } catch (PDOException $e) {
        jsonResponse(['message' => 'Error: ' . $e->getMessage()], 500);
    }
}

function getVendorReviews($pdo, $vendor_id)
{
    try {
        $sql = "SELECT r.*, u.name as reviewer_name, u.image as reviewer_image 
                FROM reviews r 
                JOIN users u ON r.user_id = u.id 
                WHERE r.vendor_id = :vid 
                ORDER BY r.created_at DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':vid' => $vendor_id]);
        $reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Construct image URLs for reviewers
        foreach ($reviews as &$r) {
            $r['reviewer_image_url'] = getImageUrl($r['reviewer_image']);
        }

        jsonResponse($reviews);
    } catch (PDOException $e) {
        jsonResponse(['message' => 'Error: ' . $e->getMessage()], 500);
    }
}

function addReview($pdo, $user_id)
{
    $data = getInput();

    if (!isset($data['order_id']) || !isset($data['rating'])) {
        jsonResponse(['message' => 'Missing required fields: order_id and rating'], 400);
    }

    $order_id = intval($data['order_id']);
    $rating = intval($data['rating']);
    $comment = isset($data['comment']) ? sanitizeInput($data['comment']) : null;

    try {
        // Verify order exists and belongs to user
        $stmt = $pdo->prepare("SELECT vendor_id FROM orders WHERE id = :oid AND user_id = :uid");
        $stmt->execute([':oid' => $order_id, ':uid' => $user_id]);
        $order = $stmt->fetch();

        if (!$order) {
            jsonResponse(['message' => 'Order not found or unauthorized'], 404);
        }

        // Optional: Get product_id if the review is for a specific item (simplified for now)
        $product_id = isset($data['product_id']) ? intval($data['product_id']) : null;
        $delivery_partner_id = isset($data['delivery_partner_id']) ? intval($data['delivery_partner_id']) : null;

        $sql = "INSERT INTO reviews (user_id, vendor_id, product_id, delivery_partner_id, order_id, rating, comment) 
                VALUES (:uid, :vid, :pid, :dpid, :oid, :rating, :comment)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':uid' => $user_id,
            ':vid' => $order['vendor_id'],
            ':pid' => $product_id,
            ':dpid' => $delivery_partner_id,
            ':oid' => $order_id,
            ':rating' => $rating,
            ':comment' => $comment
        ]);

        jsonResponse(['message' => 'Review submitted successfully'], 201);
    } catch (PDOException $e) {
        jsonResponse(['message' => 'Error: ' . $e->getMessage()], 500);
    }
}
?>