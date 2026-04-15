<?php
require_once '../config/db.php';
require_once '../includes/functions.php';
session_start();
if (isset($_SESSION['admin_id'])) {
    logActivity($pdo, $_SESSION['admin_id'], 'Admin Logout', "Admin logged out: " . ($_SESSION['admin_name'] ?? 'Unknown'));
}
session_unset();
session_destroy();
header("Location: index.php");
exit;
?>