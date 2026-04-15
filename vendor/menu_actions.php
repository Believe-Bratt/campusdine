<?php
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';

if (!isset($_SESSION['vendor_logged_in']) || $_SESSION['vendor_logged_in'] !== true) {
    die("Unauthorized");
}

$vendor_id = $_SESSION['vendor_id'];
$action = $_GET['action'] ?? '';

if ($action === 'add' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitizeInput($_POST['name']);
    $price = $_POST['price'] ?? 0;
    $description = sanitizeInput($_POST['description']);
    $category_id = $_POST['category_id'] ?: null;
    $image_path = null;

    // Handle image upload
    if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
        $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
        $new_name = 'prod_' . time() . '.' . $ext;
        $target = '../assets/img/products/' . $new_name;

        if (!is_dir('../assets/img/products')) {
            mkdir('../assets/img/products', 0777, true);
        }

        if (move_uploaded_file($_FILES['image']['tmp_name'], $target)) {
            $image_path = 'assets/img/products/' . $new_name;
        }
    }

    try {
        $stmt = $pdo->prepare("INSERT INTO products (vendor_id, category_id, name, description, price, image, is_available) VALUES (?, ?, ?, ?, ?, ?, 1)");
        $stmt->execute([$vendor_id, $category_id, $name, $description, $price, $image_path]);
        header("Location: menu.php?success=added");
    } catch (PDOException $e) {
        die("Error adding item: " . $e->getMessage());
    }

} elseif ($action === 'edit' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = intval($_POST['id'] ?? 0);
    $name = sanitizeInput($_POST['name']);
    $price = floatval($_POST['price'] ?? 0);
    $description = sanitizeInput($_POST['description']);
    $category_id = $_POST['category_id'] ?: null;
    $is_available = isset($_POST['is_available']) ? 1 : 0;

    // Fetch current image to keep if no new one uploaded
    $stmt = $pdo->prepare("SELECT image FROM products WHERE id = ? AND vendor_id = ?");
    $stmt->execute([$id, $vendor_id]);
    $existing = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$existing) {
        header("Location: menu.php?error=not_found");
        exit;
    }

    $image_path = $existing['image'];

    // Handle optional image replacement
    if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
        $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
        $new_name = 'prod_' . time() . '.' . $ext;
        $target = '../assets/img/products/' . $new_name;
        if (!is_dir('../assets/img/products')) {
            mkdir('../assets/img/products', 0777, true);
        }
        if (move_uploaded_file($_FILES['image']['tmp_name'], $target)) {
            $image_path = 'assets/img/products/' . $new_name;
        }
    }

    try {
        $stmt = $pdo->prepare("UPDATE products SET name=?, description=?, price=?, category_id=?, image=?, is_available=? WHERE id=? AND vendor_id=?");
        $stmt->execute([$name, $description, $price, $category_id, $image_path, $is_available, $id, $vendor_id]);
        header("Location: menu.php?success=updated");
    } catch (PDOException $e) {
        die("Error updating item: " . $e->getMessage());
    }

} elseif ($action === 'delete') {
    $id = $_GET['id'] ?? 0;

    try {
        // Ensure product belongs to vendor
        $stmt = $pdo->prepare("DELETE FROM products WHERE id = ? AND vendor_id = ?");
        $stmt->execute([$id, $vendor_id]);
        header("Location: menu.php?success=deleted");
    } catch (PDOException $e) {
        die("Error deleting item: " . $e->getMessage());
    }
} else {
    header("Location: menu.php");
}
