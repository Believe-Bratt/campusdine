<?php
session_start();
require_once 'config/db.php';
require_once 'includes/functions.php';

// Login attempt limiting configuration
$maxAttempts = 5;
$lockoutDuration = 300; // 5 minutes

// Get client info for attempt tracking
$ip = $_SERVER['REMOTE_ADDR'];
$userAgent = $_SERVER['HTTP_USER_AGENT'];
$attemptKey = 'login_attempts_' . md5($ip . $userAgent);

// Check if account is locked
$lockedUntil = isset($_SESSION[$attemptKey . '_locked']) ? $_SESSION[$attemptKey . '_locked'] : 0;
$now = time();

if ($lockedUntil > $now) {
    $remainingTime = ceil(($lockedUntil - $now) / 60);
    header("Location: login.php?error=Too many failed attempts. Please try again in {$remainingTime} minutes.");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = sanitizeInput($_POST['email']);
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
        header("Location: login.php?error=All fields are required");
        exit;
    }

    // Validate email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        header("Location: login.php?error=Invalid email format");
        exit;
    }

    try {
        $stmt = $pdo->prepare("SELECT id, name, email, password, role, status FROM users WHERE email = :email LIMIT 1");
        $stmt->bindParam(":email", $email);
        $stmt->execute();
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password'])) {

            // Reset failed attempts on successful login
            $_SESSION[$attemptKey] = 0;
            $_SESSION[$attemptKey . '_locked'] = 0;

            // Check general account status first
            if ($user['status'] === 'suspended') {
                header("Location: login.php?error=Your account has been suspended. Contact support.");
                exit;
            }

            if ($user['role'] === 'admin') {
                $_SESSION['admin_logged_in'] = true;
                $_SESSION['admin_id'] = $user['id'];
                $_SESSION['admin_name'] = $user['name'];
                $_SESSION['role'] = 'admin';
                logActivity($pdo, $user['id'], 'Admin Login', "Admin logged in: " . $user['email']);
                header("Location: admin/dashboard.php");
                exit;
            } elseif ($user['role'] === 'vendor') {
                // Check if vendor record exists and is approved
                $vstmt = $pdo->prepare("SELECT id, status FROM vendors WHERE user_id = :user_id LIMIT 1");
                $vstmt->bindParam(":user_id", $user['id']);
                $vstmt->execute();
                $vendor = $vstmt->fetch(PDO::FETCH_ASSOC);

                if (!$vendor) {
                    header("Location: login.php?error=Vendor profile not found. Please contact support.");
                    exit;
                }

                if ($vendor['status'] === 'pending') {
                    header("Location: login.php?pending=1&role=vendor");
                    exit;
                }

                if ($vendor['status'] !== 'approved') {
                    header("Location: login.php?error=Your vendor account is " . $vendor['status'] . ". Please contact support.");
                    exit;
                }

                $_SESSION['vendor_logged_in'] = true;
                $_SESSION['vendor_id'] = $vendor['id'];
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['vendor_name'] = $user['name'];
                $_SESSION['role'] = 'vendor';
                logActivity($pdo, $user['id'], 'Vendor Login', "Vendor logged in: " . $user['email']);
                header("Location: vendor/index.php");
                exit;
            } elseif ($user['role'] === 'delivery') {
                // Delivery partners must be approved (user status = 'active')
                if ($user['status'] === 'pending') {
                    header("Location: login.php?pending=1&role=delivery");
                    exit;
                }
                // Delivery partners use the mobile app — deny web login
                header("Location: login.php?error=Delivery partners access the platform via the mobile app.");
                exit;
            } else {
                // Students use the mobile app
                header("Location: login.php?error=Student accounts access the platform via the mobile app.");
                exit;
            }
        } else {
            // Increment failed attempts
            $attempts = isset($_SESSION[$attemptKey]) ? $_SESSION[$attemptKey] + 1 : 1;
            $_SESSION[$attemptKey] = $attempts;

            // Check if max attempts reached
            if ($attempts >= $maxAttempts) {
                $_SESSION[$attemptKey . '_locked'] = time() + $lockoutDuration;
                $remainingAttempts = 0;
            } else {
                $remainingAttempts = $maxAttempts - $attempts;
            }

            if ($remainingAttempts === 0) {
                header("Location: login.php?error=Too many failed attempts. Account locked for 5 minutes.");
            } elseif ($remainingAttempts <= 2) {
                header("Location: login.php?error=Invalid credentials. {$remainingAttempts} attempts remaining.");
            } else {
                header("Location: login.php?error=Invalid credentials");
            }
            exit;
        }
    } catch (PDOException $e) {
        header("Location: login.php?error=System error. Please try again later.");
        exit;
    }
} else {
    header("Location: login.php");
    exit;
}
