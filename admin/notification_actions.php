<?php
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';
require_once '../includes/functions.php';
verifyAdmin();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $action = $_POST['action'];
    $notification_id = intval($_POST['id']);

    if ($action == 'delete') {
        // We delete by title and created_at if we want to delete for all, but notifications are individually stored.
        // To delete a whole announcement, we might need a grouping or just delete the specific user notification.
        // For simplicity, let's delete that specific entry.

        // Fetch title for logging
        $stmt = $pdo->prepare("SELECT title FROM notifications WHERE id = ?");
        $stmt->execute([$notification_id]);
        $notif = $stmt->fetch();
        $title = $notif['title'] ?? 'Unknown';

        $stmt = $pdo->prepare("DELETE FROM notifications WHERE id = ?");
        $stmt->execute([$notification_id]);

        logActivity($pdo, $_SESSION['admin_id'] ?? 1, 'Delete Notification', "Deleted notification: $title (ID: $notification_id)");
    }

    header("Location: notifications.php");
    exit;
}
?>