<?php
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';
require_once '../includes/functions.php';
verifyAdmin();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $action = $_POST['action'];
    $product_id = intval($_POST['product_id']);

    if ($action == 'disable') {
        $stmt = $pdo->prepare("UPDATE products SET is_available = 0 WHERE id = :id");
        $stmt->execute([':id' => $product_id]);
        logActivity($pdo, $_SESSION['admin_id'] ?? 1, 'Disable Product', "Disabled product ID: $product_id");
    } elseif ($action == 'enable') {
        $stmt = $pdo->prepare("UPDATE products SET is_available = 1 WHERE id = :id");
        $stmt->execute([':id' => $product_id]);
        logActivity($pdo, $_SESSION['admin_id'] ?? 1, 'Enable Product', "Enabled product ID: $product_id");
    }

    header("Location: products.php");
    exit;
}
?>