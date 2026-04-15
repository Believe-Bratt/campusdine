<?php
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';
require_once '../includes/functions.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = sanitizeInput($_POST['email']);
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
        header("Location: index.php?error=All fields are required");
        exit;
    }

    try {
        $stmt = $pdo->prepare("SELECT id, name, email, password, role FROM users WHERE email = :email AND role = 'admin' LIMIT 1");
        $stmt->bindParam(":email", $email);
        $stmt->execute();
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_id'] = $user['id'];
            $_SESSION['admin_name'] = $user['name'];
            logActivity($pdo, $user['id'], 'Admin Login', "Admin logged in: " . $user['email']);
            header("Location: dashboard.php");
            exit;
        } else {
            // For security, do not reveal if email exists
            header("Location: index.php?error=Invalid credentials");
            exit;
        }
    } catch (PDOException $e) {
        header("Location: index.php?error=System error");
        exit;
    }
} else {
    header("Location: index.php");
    exit;
}
?>