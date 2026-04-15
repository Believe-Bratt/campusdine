<?php
// api/v1/notifications.php

$method = $_SERVER['REQUEST_METHOD'];
$notification_id = isset($uri[ID_ACTION_IDX]) && is_numeric($uri[ID_ACTION_IDX]) ? intval($uri[ID_ACTION_IDX]) : null;
$sub_action = $uri[SUB_RESOURCE_IDX] ?? null;

// Auth Check
$token = getBearerToken();
$user = validateJWT($token);
if (!$user) {
    jsonResponse(['message' => 'Unauthorized'], 401);
}

if ($method == 'GET' && !$notification_id) {
    // Get all notifications
    getNotifications($pdo, $user['id']);
} elseif ($method == 'GET' && $notification_id) {
    // Get single notification
    getNotification($pdo, $notification_id, $user['id']);
} elseif ($method == 'GET' && $sub_action == 'unread-count') {
    // Get unread count
    getUnreadCount($pdo, $user['id']);
} elseif ($method == 'PUT' && $notification_id) {
    // Mark single notification as read
    markAsRead($pdo, $notification_id, $user['id']);
} elseif ($method == 'PUT' && $sub_action == 'read-all') {
    // Mark all as read
    markAllAsRead($pdo, $user['id']);
} elseif ($method == 'DELETE' && $notification_id) {
    // Delete single notification
    deleteNotification($pdo, $notification_id, $user['id']);
} elseif ($method == 'DELETE' && $sub_action == 'clear') {
    // Clear all notifications
    clearAllNotifications($pdo, $user['id']);
} else {
    jsonResponse(['message' => 'Endpoint not found'], 404);
}

function getNotifications($pdo, $user_id)
{
    try {
        $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 20;
        $stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = :uid ORDER BY created_at DESC LIMIT :limit");
        $stmt->bindValue(':uid', $user_id, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        jsonResponse($stmt->fetchAll(PDO::FETCH_ASSOC));
    } catch (PDOException $e) {
        jsonResponse(['message' => 'Error: ' . $e->getMessage()], 500);
    }
}

function getNotification($pdo, $notification_id, $user_id)
{
    try {
        $stmt = $pdo->prepare("SELECT * FROM notifications WHERE id = :id AND user_id = :uid");
        $stmt->execute([':id' => $notification_id, ':uid' => $user_id]);
        $notification = $stmt->fetch();
        if (!$notification) {
            jsonResponse(['message' => 'Notification not found'], 404);
        }
        jsonResponse($notification);
    } catch (PDOException $e) {
        jsonResponse(['message' => 'Error: ' . $e->getMessage()], 500);
    }
}

function getUnreadCount($pdo, $user_id)
{
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = :uid AND is_read = 0");
        $stmt->execute([':uid' => $user_id]);
        $count = $stmt->fetchColumn();
        jsonResponse(['unread_count' => intval($count)]);
    } catch (PDOException $e) {
        jsonResponse(['message' => 'Error: ' . $e->getMessage()], 500);
    }
}

function markAsRead($pdo, $notification_id, $user_id)
{
    try {
        $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id = :id AND user_id = :uid");
        $stmt->execute([':id' => $notification_id, ':uid' => $user_id]);
        if ($stmt->rowCount() == 0) {
            jsonResponse(['message' => 'Notification not found'], 404);
        }
        jsonResponse(['message' => 'Notification marked as read']);
    } catch (PDOException $e) {
        jsonResponse(['message' => 'Error: ' . $e->getMessage()], 500);
    }
}

function markAllAsRead($pdo, $user_id)
{
    try {
        $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = :uid");
        $stmt->execute([':uid' => $user_id]);
        jsonResponse(['message' => 'All notifications marked as read']);
    } catch (PDOException $e) {
        jsonResponse(['message' => 'Error: ' . $e->getMessage()], 500);
    }
}

function deleteNotification($pdo, $notification_id, $user_id)
{
    try {
        $stmt = $pdo->prepare("DELETE FROM notifications WHERE id = :id AND user_id = :uid");
        $stmt->execute([':id' => $notification_id, ':uid' => $user_id]);
        if ($stmt->rowCount() == 0) {
            jsonResponse(['message' => 'Notification not found'], 404);
        }
        jsonResponse(['message' => 'Notification deleted']);
    } catch (PDOException $e) {
        jsonResponse(['message' => 'Error: ' . $e->getMessage()], 500);
    }
}

function clearAllNotifications($pdo, $user_id)
{
    try {
        $stmt = $pdo->prepare("DELETE FROM notifications WHERE user_id = :uid");
        $stmt->execute([':uid' => $user_id]);
        jsonResponse(['message' => 'All notifications cleared']);
    } catch (PDOException $e) {
        jsonResponse(['message' => 'Error: ' . $e->getMessage()], 500);
    }
}
?>