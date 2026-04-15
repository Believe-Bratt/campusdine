<?php
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';

if (!isset($_SESSION['vendor_logged_in']) || $_SESSION['vendor_logged_in'] !== true) {
    die("Unauthorized");
}

$vendor_id = $_SESSION['vendor_id'];
$action = $_GET['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $store_name = sanitizeInput($_POST['store_name']);
    $address = sanitizeInput($_POST['address']);
    $description = sanitizeInput($_POST['description']);
    $min_order = $_POST['min_order'] ?? 0;

    try {
        $stmt = $pdo->prepare("UPDATE vendors SET store_name = ?, address = ?, description = ?, min_order_amount = ? WHERE id = ?");
        $stmt->execute([$store_name, $address, $description, $min_order, $vendor_id]);
        header("Location: profile.php?success=updated");
    } catch (PDOException $e) {
        die("Error updating profile: " . $e->getMessage());
    }
} elseif ($action === 'toggle_status') {
    try {
        $stmt = $pdo->prepare("UPDATE vendors SET is_open = 1 - is_open WHERE id = ?");
        $stmt->execute([$vendor_id]);
        header("Location: profile.php?success=toggled");
    } catch (PDOException $e) {
        die("Error toggling status: " . $e->getMessage());
    }
} else {
    header("Location: profile.php");
}
