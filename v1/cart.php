<?php
// api/v1/cart.php

$method = $_SERVER['REQUEST_METHOD'];

// Auth Check
$token = getBearerToken();
$user = validateJWT($token);
if (!$user) {
    jsonResponse(['message' => 'Unauthorized'], 401);
}

// Helper to get or create cart
function getUserCart($pdo, $user_id)
{
    $stmt = $pdo->prepare("SELECT id FROM carts WHERE user_id = :uid");
    $stmt->execute([':uid' => $user_id]);
    $cart = $stmt->fetch();
    if ($cart) {
        return $cart['id'];
    } else {
        $stmt = $pdo->prepare("INSERT INTO carts (user_id) VALUES (:uid)");
        $stmt->execute([':uid' => $user_id]);
        return $pdo->lastInsertId();
    }
}

$cart_id = getUserCart($pdo, $user['id']);
$item_id = isset($uri[6]) && is_numeric($uri[6]) ? intval($uri[6]) : null; // /items/{id}

if ($method == 'GET') {
    getCart($pdo, $cart_id);
} elseif ($method == 'POST' && isset($uri[5]) && $uri[5] == 'items') {
    addToCart($pdo, $cart_id);
} elseif ($method == 'PUT' && isset($uri[5]) && $uri[5] == 'items' && $item_id) {
    updateCartItem($pdo, $cart_id, $item_id);
} elseif ($method == 'DELETE' && isset($uri[5]) && $uri[5] == 'items' && $item_id) {
    removeCartItem($pdo, $cart_id, $item_id);
} elseif ($method == 'DELETE') {
    clearCart($pdo, $cart_id);
} else {
    jsonResponse(['message' => 'Endpoint not found'], 404);
}

function getCart($pdo, $cart_id)
{
    try {
        $stmt = $pdo->prepare("SELECT ci.id, ci.quantity, p.name, p.price, p.image, (p.price * ci.quantity) as total 
                               FROM cart_items ci 
                               JOIN products p ON ci.product_id = p.id 
                               WHERE ci.cart_id = :cid");
        $stmt->execute([':cid' => $cart_id]);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $total = 0;
        foreach ($items as $item)
            header("X-Debug: " . $item['total']); // Debug header
        foreach ($items as $item)
            $total += $item['total'];

        jsonResponse(['items' => $items, 'subtotal' => $total]);
    } catch (PDOException $e) {
        jsonResponse(['message' => 'Error: ' . $e->getMessage()], 500);
    }
}

function addToCart($pdo, $cart_id)
{
    $data = getInput();
    $product_id = intval($data['product_id']);
    $quantity = intval($data['quantity']) ?: 1;

    try {
        // Check if item exists in cart
        $stmt = $pdo->prepare("SELECT id, quantity FROM cart_items WHERE cart_id = :cid AND product_id = :pid");
        $stmt->execute([':cid' => $cart_id, ':pid' => $product_id]);
        $existing = $stmt->fetch();

        if ($existing) {
            $new_qty = $existing['quantity'] + $quantity;
            $stmt = $pdo->prepare("UPDATE cart_items SET quantity = :qty WHERE id = :id");
            $stmt->execute([':qty' => $new_qty, ':id' => $existing['id']]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO cart_items (cart_id, product_id, quantity) VALUES (:cid, :pid, :qty)");
            $stmt->execute([':cid' => $cart_id, ':pid' => $product_id, ':qty' => $quantity]);
        }
        jsonResponse(['message' => 'Item added to cart']);
    } catch (PDOException $e) {
        jsonResponse(['message' => 'Error: ' . $e->getMessage()], 500);
    }
}

function updateCartItem($pdo, $cart_id, $item_id)
{
    $data = getInput();
    $quantity = intval($data['quantity']);

    if ($quantity <= 0) {
        removeCartItem($pdo, $cart_id, $item_id);
        return;
    }

    try {
        $stmt = $pdo->prepare("UPDATE cart_items SET quantity = :qty WHERE id = :id AND cart_id = :cid");
        $stmt->execute([':qty' => $quantity, ':id' => $item_id, ':cid' => $cart_id]);
        jsonResponse(['message' => 'Cart updated']);
    } catch (PDOException $e) {
        jsonResponse(['message' => 'Error: ' . $e->getMessage()], 500);
    }
}

function removeCartItem($pdo, $cart_id, $item_id)
{
    try {
        $stmt = $pdo->prepare("DELETE FROM cart_items WHERE id = :id AND cart_id = :cid");
        $stmt->execute([':id' => $item_id, ':cid' => $cart_id]);
        jsonResponse(['message' => 'Item removed']);
    } catch (PDOException $e) {
        jsonResponse(['message' => 'Error: ' . $e->getMessage()], 500);
    }
}

function clearCart($pdo, $cart_id)
{
    try {
        $stmt = $pdo->prepare("DELETE FROM cart_items WHERE cart_id = :cid");
        $stmt->execute([':cid' => $cart_id]);
        jsonResponse(['message' => 'Cart cleared']);
    } catch (PDOException $e) {
        jsonResponse(['message' => 'Error: ' . $e->getMessage()], 500);
    }
}
?>