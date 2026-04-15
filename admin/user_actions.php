<?php
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';
require_once '../includes/functions.php';
verifyAdmin();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $action = $_POST['action'];
    $user_id = intval($_POST['user_id']);

    if ($action == 'suspend') {
        $stmt = $pdo->prepare("UPDATE users SET status = 'suspended' WHERE id = :id AND role != 'admin'");
        $stmt->execute([':id' => $user_id]);
        logActivity($pdo, $_SESSION['admin_id'] ?? 1, 'Suspend User', "Suspended user ID: $user_id");
    } elseif ($action == 'activate') {
        $stmt = $pdo->prepare("UPDATE users SET status = 'active' WHERE id = :id AND role != 'admin'");
        $stmt->execute([':id' => $user_id]);
        logActivity($pdo, $_SESSION['admin_id'] ?? 1, 'Activate User', "Activated user ID: $user_id");
    } elseif ($action == 'approve') {
        // Approve vendor or delivery partner — activate their user record
        $stmt = $pdo->prepare("SELECT role FROM users WHERE id = :id");
        $stmt->execute([':id' => $user_id]);
        $u = $stmt->fetch();
        $pdo->prepare("UPDATE users SET status = 'active' WHERE id = :id")->execute([':id' => $user_id]);
        if ($u && $u['role'] === 'vendor') {
            // Also approve the vendor record
            $pdo->prepare("UPDATE vendors SET status = 'approved' WHERE user_id = :uid")->execute([':uid' => $user_id]);
        }
        logActivity($pdo, $_SESSION['admin_id'] ?? 1, 'Approve User', "Approved user ID: $user_id ({$u['role']})");
        $_SESSION['success'] = 'Account approved successfully. The user can now log in.';
    } elseif ($action == 'reject') {
        $pdo->prepare("UPDATE users SET status = 'rejected' WHERE id = :id AND role != 'admin'")->execute([':id' => $user_id]);
        if (isset($_POST['vendor_id'])) {
            $pdo->prepare("UPDATE vendors SET status = 'rejected' WHERE id = :id")->execute([':id' => intval($_POST['vendor_id'])]);
        }
        logActivity($pdo, $_SESSION['admin_id'] ?? 1, 'Reject User', "Rejected user ID: $user_id");
        $_SESSION['success'] = 'Account application rejected.';
    } elseif ($action == 'reset_password') {
        $default_pass = password_hash('password123', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET password = :pass WHERE id = :id AND role != 'admin'");
        $stmt->execute([':pass' => $default_pass, ':id' => $user_id]);
        logActivity($pdo, $_SESSION['admin_id'] ?? 1, 'Reset Password', "Reset password for user ID: $user_id");
    } elseif ($action == 'create_user') {
        $name = sanitizeInput($_POST['name']);
        $email = sanitizeInput($_POST['email']);
        $phone = sanitizeInput($_POST['phone']);
        $password = $_POST['password']; // Get custom password
        $role = $_POST['role'];
        $status = $_POST['status'] ?? 'active';
        $hashed_pass = password_hash($password, PASSWORD_DEFAULT);

        // Check for existing email or phone
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = :email OR phone = :phone");
        $stmt->execute([':email' => $email, ':phone' => $phone]);
        if ($stmt->fetch()) {
            $_SESSION['error'] = "Email or Phone already exists.";
        } else {
            $sql = "INSERT INTO users (name, email, phone, password, role, status) VALUES (:name, :email, :phone, :password, :role, :status)";
            $stmt = $pdo->prepare($sql);
            if (
                $stmt->execute([
                    ':name' => $name,
                    ':email' => $email,
                    ':phone' => $phone,
                    ':password' => $hashed_pass,
                    ':role' => $role,
                    ':status' => $status
                ])
            ) {
                $new_id = $pdo->lastInsertId();
                logActivity($pdo, $_SESSION['admin_id'] ?? 1, 'Create User', "Created new user: $name ($role)");
                $_SESSION['success'] = "User created successfully.";
            } else {
                $_SESSION['error'] = "Failed to create user.";
            }
        }
    }

    header("Location: users.php");
    exit;
}
?>