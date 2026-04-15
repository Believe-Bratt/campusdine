<?php
// api/v1/users.php

$method = $_SERVER['REQUEST_METHOD'];

// Auth Check
$token = getBearerToken();
$user = validateJWT($token);
if (!$user) {
    jsonResponse(['message' => 'Unauthorized'], 401);
}

if ($method == 'GET' && isset($uri[ID_ACTION_IDX]) && $uri[ID_ACTION_IDX] == 'me') {
    getUserProfile($pdo, $user['id']);
} elseif ($method == 'GET' && isset($uri[ID_ACTION_IDX]) && $uri[ID_ACTION_IDX] == 'favorites') {
    getFavorites($pdo, $user['id']);
} elseif ($method == 'POST' && isset($uri[ID_ACTION_IDX]) && $uri[ID_ACTION_IDX] == 'favorites') {
    addFavorite($pdo, $user['id']);
} elseif ($method == 'DELETE' && isset($uri[ID_ACTION_IDX]) && $uri[ID_ACTION_IDX] == 'favorites') {
    removeFavorite($pdo, $user['id']);
} elseif ($method == 'PUT' && isset($uri[ID_ACTION_IDX]) && $uri[ID_ACTION_IDX] == 'profile') {
    updateUserProfile($pdo, $user['id']);
} elseif ($method == 'PUT' && isset($uri[ID_ACTION_IDX]) && $uri[ID_ACTION_IDX] == 'change-password') {
    changePassword($pdo, $user['id']);
} else {
    jsonResponse(['message' => 'Endpoint not found'], 404);
}

function getUserProfile($pdo, $id)
{
    try {
        $stmt = $pdo->prepare("SELECT id, name, email, phone, role, status, image, address FROM users WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($user) {
            $user['image_url'] = getImageUrl($user['image']);
        }
        jsonResponse($user);
    } catch (PDOException $e) {
        jsonResponse(['message' => 'Error: ' . $e->getMessage()], 500);
    }
}

function updateUserProfile($pdo, $id)
{
    $data = getInput();
    // Validate and update logic...
    $name = isset($data['name']) ? sanitizeInput($data['name']) : null;
    $phone = isset($data['phone']) ? sanitizeInput($data['phone']) : null;
    $address = isset($data['address']) ? sanitizeInput($data['address']) : null;

    $sql = "UPDATE users SET ";
    $params = [];
    $updates = [];

    if ($name) {
        $updates[] = "name = :name";
        $params[':name'] = $name;
    }
    if ($phone) {
        $updates[] = "phone = :phone";
        $params[':phone'] = $phone;
    }
    if ($address) {
        $updates[] = "address = :address";
        $params[':address'] = $address;
    }

    if (empty($updates)) {
        jsonResponse(['message' => 'No data to update'], 400);
    }

    $sql .= implode(", ", $updates) . " WHERE id = :id";
    $params[':id'] = $id;

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        jsonResponse(['message' => 'Profile updated successfully']);
    } catch (PDOException $e) {
        jsonResponse(['message' => 'Error: ' . $e->getMessage()], 500);
    }
}

function changePassword($pdo, $id)
{
    $data = getInput();
    if (!isset($data['current_password']) || !isset($data['new_password'])) {
        jsonResponse(['message' => 'Missing password data'], 400);
    }

    // Verify current password, then update
    // ... Implementation omitted for brevity
    jsonResponse(['message' => 'Password change logic placeholder']);
}

function getFavorites($pdo, $user_id)
{
    try {
        $stmt = $pdo->prepare("SELECT f.id, f.vendor_id, v.store_name, v.description, v.address, v.rating, v.is_open FROM favorites f JOIN vendors v ON f.vendor_id = v.id WHERE f.user_id = ? ORDER BY f.created_at DESC");
        $stmt->execute([$user_id]);
        $favorites = $stmt->fetchAll(PDO::FETCH_ASSOC);
        jsonResponse($favorites);
    } catch (PDOException $e) {
        jsonResponse(['message' => 'Error: ' . $e->getMessage()], 500);
    }
}

function addFavorite($pdo, $user_id)
{
    $data = getInput();
    if (!isset($data['vendor_id'])) {
        jsonResponse(['message' => 'Vendor ID is required'], 400);
    }

    $vendor_id = intval($data['vendor_id']);

    try {
        // Check if already favorited
        $stmt = $pdo->prepare("SELECT id FROM favorites WHERE user_id = ? AND vendor_id = ?");
        $stmt->execute([$user_id, $vendor_id]);
        if ($stmt->fetch()) {
            jsonResponse(['message' => 'Already in favorites'], 400);
        }

        // Add to favorites
        $stmt = $pdo->prepare("INSERT INTO favorites (user_id, vendor_id) VALUES (?, ?)");
        $stmt->execute([$user_id, $vendor_id]);
        jsonResponse(['message' => 'Added to favorites', 'id' => $pdo->lastInsertId()], 201);
    } catch (PDOException $e) {
        jsonResponse(['message' => 'Error: ' . $e->getMessage()], 500);
    }
}

function removeFavorite($pdo, $user_id)
{
    $data = getInput();
    if (!isset($data['vendor_id'])) {
        jsonResponse(['message' => 'Vendor ID is required'], 400);
    }

    $vendor_id = intval($data['vendor_id']);

    try {
        $stmt = $pdo->prepare("DELETE FROM favorites WHERE user_id = ? AND vendor_id = ?");
        $stmt->execute([$user_id, $vendor_id]);
        if ($stmt->rowCount() > 0) {
            jsonResponse(['message' => 'Removed from favorites']);
        } else {
            jsonResponse(['message' => 'Favorite not found'], 404);
        }
    } catch (PDOException $e) {
        jsonResponse(['message' => 'Error: ' . $e->getMessage()], 500);
    }
}
?>