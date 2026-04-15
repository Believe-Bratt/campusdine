<?php
session_start();
require_once 'config/db.php';
require_once 'includes/functions.php';

if (isset($_SESSION['admin_id'])) {
    logActivity($pdo, $_SESSION['admin_id'], 'Admin Logout', "Admin logged out: " . ($_SESSION['admin_name'] ?? 'Unknown'));
} elseif (isset($_SESSION['vendor_id'])) {
    // For vendor, we use the user_id stored in session for the activity log table link
    $logger_id = $_SESSION['user_id'] ?? null;
    if ($logger_id) {
        logActivity($pdo, $logger_id, 'Vendor Logout', "Vendor logged out: " . ($_SESSION['vendor_name'] ?? 'Unknown'));
    }
}

session_unset();
session_destroy();
header("Location: login.php");
exit;
?>