<?php
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';

if (!isset($_SESSION['vendor_logged_in']) || $_SESSION['vendor_logged_in'] !== true) {
    die("Unauthorized");
}

$user_id = $_SESSION['user_id'];
$action = $_POST['action'] ?? $_GET['action'] ?? '';

try {
    if ($action === 'mark_read') {
        $notification_id = $_POST['notification_id'] ?? 0;
        
        $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
        $stmt->execute([$notification_id, $user_id]);
        
        header("Location: notifications.php");
        exit;
        
    } elseif ($action === 'mark_all_read') {
        
        $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
        $stmt->execute([$user_id]);
        
        header("Location: notifications.php?success=all_marked");
        exit;
        
    } elseif ($action === 'delete') {
        $notification_id = $_POST['notification_id'] ?? 0;
        
        $stmt = $pdo->prepare("DELETE FROM notifications WHERE id = ? AND user_id = ?");
        $stmt->execute([$notification_id, $user_id]);
        
        header("Location: notifications.php");
        exit;
        
    } elseif ($action === 'clear_all') {
        
        $stmt = $pdo->prepare("DELETE FROM notifications WHERE user_id = ?");
        $stmt->execute([$user_id]);
        
        header("Location: notifications.php?success=cleared");
        exit;
        
    } else {
        header("Location: notifications.php");
        exit;
    }
} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}
