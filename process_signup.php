<?php
require_once 'config/db.php';
require_once 'includes/functions.php';

// Session-based error messages
session_start();

// ── Enforce platform settings ──────────────────────────────────────────
$_sysSettings = getSettings();
$_role = $_POST['role'] ?? 'student';

if (!($_sysSettings['registration_open'] ?? true)) {
    $_SESSION['signup_errors'] = ['Registration is currently closed. Please try again later.'];
    header('Location: signup.php');
    exit;
}

if ($_role === 'vendor' && !($_sysSettings['vendor_registration'] ?? true)) {
    $_SESSION['signup_errors'] = ['Vendor registration is currently closed. Please try again later.'];
    header('Location: signup.php');
    exit;
}
// ──────────────────────────────────────────────────────────────────────

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $role = $_POST['role'] ?? 'student';
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // Validation errors array
    $errors = [];

    // Validate name
    if (empty($name)) {
        $errors[] = "Full name is required.";
    } elseif (strlen($name) < 2) {
        $errors[] = "Full name must be at least 2 characters.";
    } elseif (!preg_match('/^[a-zA-Z\s\'-]+$/', $name)) {
        $errors[] = "Full name can only contain letters, spaces, hyphens, and apostrophes.";
    }

    // Validate email
    if (empty($email)) {
        $errors[] = "Email address is required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address.";
    } else {
        // Check if email already exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        if ($stmt->rowCount() > 0) {
            $errors[] = "This email address is already registered.";
        }
    }

    // Validate phone
    if (empty($phone)) {
        $errors[] = "Phone number is required.";
    } elseif (!preg_match('/^[\+]?[0-9]{10,15}$/', str_replace(' ', '', $phone))) {
        $errors[] = "Please enter a valid phone number (10-15 digits).";
    } else {
        // Check if phone already exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE phone = ? LIMIT 1");
        $stmt->execute([$phone]);
        if ($stmt->rowCount() > 0) {
            $errors[] = "This phone number is already registered.";
        }
    }

    // Validate password
    if (empty($password)) {
        $errors[] = "Password is required.";
    } elseif (strlen($password) < 8) {
        $errors[] = "Password must be at least 8 characters.";
    } elseif (!preg_match('/[a-zA-Z]/', $password)) {
        $errors[] = "Password must contain at least one letter.";
    } elseif (!preg_match('/[0-9]/', $password)) {
        $errors[] = "Password must contain at least one number.";
    }

    // Validate confirm password
    if (empty($confirm_password)) {
        $errors[] = "Please confirm your password.";
    } elseif ($password !== $confirm_password) {
        $errors[] = "Passwords do not match.";
    }

    // Role-specific validation
    if ($role === 'vendor') {
        $store_name = trim($_POST['store_name'] ?? '');
        $address = trim($_POST['address'] ?? '');

        if (empty($store_name)) {
            $errors[] = "Business name is required.";
        } elseif (strlen($store_name) < 2) {
            $errors[] = "Business name must be at least 2 characters.";
        }

        if (empty($address)) {
            $errors[] = "Business location is required.";
        }
    }

    if ($role === 'delivery') {
        if (!isset($_FILES['id_verification']) || $_FILES['id_verification']['error'] === UPLOAD_ERR_NO_FILE) {
            $errors[] = "ID verification document is required.";
        } else {
            $file = $_FILES['id_verification'];
            $allowed_types = ['image/jpeg', 'image/png', 'image/jpg', 'application/pdf'];
            $max_size = 5 * 1024 * 1024; // 5MB

            if (!in_array($file['type'], $allowed_types)) {
                $errors[] = "Invalid file type. Please upload JPG, PNG, or PDF.";
            } elseif ($file['size'] > $max_size) {
                $errors[] = "File size must be less than 5MB.";
            }
        }
    }

    // If there are errors, redirect back with error messages
    if (!empty($errors)) {
        $_SESSION['signup_errors'] = $errors;
        $_SESSION['signup_data'] = $_POST;
        header("Location: signup.php");
        exit();
    }

    // Hash password
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    try {
        $pdo->beginTransaction();

        // Insert into users table — vendor/delivery start as 'pending' until admin approves
        $userStatus = in_array($role, ['vendor', 'delivery']) ? 'pending' : 'active';
        $stmt = $pdo->prepare("INSERT INTO users (name, email, phone, password, role, status) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$name, $email, $phone, $hashed_password, $role, $userStatus]);
        $user_id = $pdo->lastInsertId();

        if ($role === 'vendor') {
            $store_name = $_POST['store_name'] ?? '';
            $address = $_POST['address'] ?? '';

            // Insert into vendors table
            $stmt = $pdo->prepare("INSERT INTO vendors (user_id, store_name, address, status) VALUES (?, ?, ?, 'pending')");
            $stmt->execute([$user_id, $store_name, $address]);
        }

        if ($role === 'delivery') {
            // Handle file upload for delivery ID - store in users table image field
            $file = $_FILES['id_verification'];
            $upload_dir = 'assets/img/verifications/';

            // Create directory if it doesn't exist
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }

            $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $new_filename = 'del_' . $user_id . '_' . time() . '.' . $file_extension;
            $target_path = $upload_dir . $new_filename;

            if (move_uploaded_file($file['tmp_name'], $target_path)) {
                // Update user record with ID document path
                $stmt = $pdo->prepare("UPDATE users SET image = ? WHERE id = ?");
                $stmt->execute([$new_filename, $user_id]);
            } else {
                throw new Exception("Failed to upload ID verification document.");
            }
        }

        $pdo->commit();

        // Redirect with appropriate message
        if (in_array($role, ['vendor', 'delivery'])) {
            header("Location: login.php?pending=1&role=" . urlencode($role));
        } else {
            header("Location: login.php?signup=success");
        }
        exit();

    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['signup_errors'] = ["Registration failed. Please try again."];
        $_SESSION['signup_data'] = $_POST;
        header("Location: signup.php");
        exit();
    }
} else {
    header("Location: signup.php");
    exit();
}
