<?php
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';
require_once '../includes/functions.php';
verifyAdmin();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $action = $_POST['action'];
    $vendor_id = intval($_POST['vendor_id']);

    if ($action == 'approve') {
        $stmt = $pdo->prepare("UPDATE vendors SET status = 'approved' WHERE id = :id");
        $stmt->execute([':id' => $vendor_id]);

        // Also ensure the user role is vendor
        $stmt = $pdo->prepare("UPDATE users SET role = 'vendor' WHERE id = (SELECT user_id FROM vendors WHERE id = :id)");
        $stmt->execute([':id' => $vendor_id]);
        logActivity($pdo, $_SESSION['admin_id'] ?? 1, 'Approve Vendor', "Approved vendor ID: $vendor_id");
    } elseif ($action == 'reject' || $action == 'suspend') {
        $status = ($action == 'reject') ? 'suspended' : 'suspended'; // Using suspended for reject for now or could delete
        $stmt = $pdo->prepare("UPDATE vendors SET status = :status WHERE id = :id");
        $stmt->execute([':status' => $status, ':id' => $vendor_id]);
        logActivity($pdo, $_SESSION['admin_id'] ?? 1, ucfirst($action) . ' Vendor', ucfirst($action) . "ed vendor ID: $vendor_id");
    }

    header("Location: vendors.php");
    exit;
}
?>