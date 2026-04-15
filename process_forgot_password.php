<?php
session_start();
require_once 'config/db.php';
require_once 'includes/functions.php';
require_once 'includes/phpmailer.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: forgot_password.php");
    exit;
}

$action = $_POST['action'] ?? '';

// Request password reset link
if ($action === 'request') {
    $email = sanitizeInput($_POST['email'] ?? '');
    
    if (empty($email)) {
        header("Location: forgot_password.php?error=Email is required");
        exit;
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        header("Location: forgot_password.php?error=Invalid email format");
        exit;
    }
    
    try {
        // Check if email exists
        $stmt = $pdo->prepare("SELECT id, name FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$user) {
            // Don't reveal if email exists or not for security
            header("Location: forgot_password.php?success=sent");
            exit;
        }
        
        // Generate reset token
        $token = bin2hex(random_bytes(32));
        $tokenExpiry = date('Y-m-d H:i:s', strtotime('+1 hour'));
        
        // Save token to database
        $stmt = $pdo->prepare("UPDATE users SET reset_token = ?, reset_token_expire = ? WHERE id = ?");
        $stmt->execute([$token, $tokenExpiry, $user['id']]);
        
        // Send reset email
        $resetLink = getBaseUrl() . '/forgot_password.php?token=' . $token;
        
        $emailSubject = "CampusDine - Password Reset Request";
        $emailBody = "
            <html>
            <body style='font-family: Arial, sans-serif; padding: 20px; background-color: #f9f9f9;'>
                <div style='max-width: 600px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px;'>
                    <div style='text-align: center; margin-bottom: 30px;'>
                        <img src='" . getBaseUrl() . "/assets/img/logo.png' alt='CampusDine' style='height: 50px;'>
                        <h1 style='color: #f97316; margin: 10px 0;'>CampusDine</h1>
                    </div>
                    <h2 style='color: #333;'>Password Reset Request</h2>
                    <p style='color: #666; line-height: 1.6;'>Hello " . htmlspecialchars($user['name']) . ",</p>
                    <p style='color: #666; line-height: 1.6;'>We received a request to reset your password. Click the button below to create a new password:</p>
                    <div style='text-align: center; margin: 30px 0;'>
                        <a href='" . $resetLink . "' style='display: inline-block; background: linear-gradient(135deg, #f97316 0%, #ea580c 100%); color: white; padding: 15px 30px; text-decoration: none; border-radius: 25px; font-weight: bold;'>Reset Password</a>
                    </div>
                    <p style='color: #666; line-height: 1.6;'>This link will expire in 1 hour.</p>
                    <p style='color: #999; font-size: 12px; line-height: 1.6;'>If you didn't request this password reset, please ignore this email or contact support if you have concerns.</p>
                    <hr style='border: none; border-top: 1px solid #eee; margin: 30px 0;'>
                    <p style='color: #999; font-size: 12px; text-align: center;'>
                        &copy; " . date('Y') . " CampusDine Platform. All rights reserved.
                    </p>
                </div>
            </body>
            </html>
        ";
        
        // Send email using PHPMailer
        $emailSent = sendPasswordResetEmail($email, $resetLink, $user['name']);
        
        // For development: show link in URL if email not configured
        if (!defined('EMAIL_ENABLED') || !EMAIL_ENABLED) {
            // In development mode, display the link for testing
            error_log("Password Reset Link: " . $resetLink);
        }
        
        // Always redirect to success (don't reveal if email was sent)
        header("Location: forgot_password.php?success=sent");
        exit;
        
    } catch (PDOException $e) {
        error_log("Password reset error: " . $e->getMessage());
        header("Location: forgot_password.php?error=An error occurred. Please try again.");
        exit;
    }
}

// Reset password with token
if ($action === 'reset') {
    $token = $_POST['token'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    
    if (empty($token)) {
        header("Location: forgot_password.php?error=Invalid reset token");
        exit;
    }
    
    if (empty($password) || empty($confirmPassword)) {
        header("Location: forgot_password.php?token=" . $token . "&error=All fields are required");
        exit;
    }
    
    if (strlen($password) < 8) {
        header("Location: forgot_password.php?token=" . $token . "&error=Password must be at least 8 characters");
        exit;
    }
    
    if (!preg_match('/[a-zA-Z]/', $password) || !preg_match('/[0-9]/', $password)) {
        header("Location: forgot_password.php?token=" . $token . "&error=Password must contain letters and numbers");
        exit;
    }
    
    if ($password !== $confirmPassword) {
        header("Location: forgot_password.php?token=" . $token . "&error=Passwords do not match");
        exit;
    }
    
    try {
        // Find user with this token
        $stmt = $pdo->prepare("SELECT id, name, email FROM users WHERE reset_token = ? AND reset_token_expire > NOW() LIMIT 1");
        $stmt->execute([$token]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$user) {
            header("Location: forgot_password.php?error=Invalid or expired reset token");
            exit;
        }
        
        // Hash new password
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        
        // Update password and clear reset token
        $stmt = $pdo->prepare("UPDATE users SET password = ?, reset_token = NULL, reset_token_expire = NULL WHERE id = ?");
        $stmt->execute([$hashedPassword, $user['id']]);
        
        // Send confirmation email
        $emailSubject = "CampusDine - Password Successfully Reset";
        $emailBody = "
            <html>
            <body style='font-family: Arial, sans-serif; padding: 20px; background-color: #f9f9f9;'>
                <div style='max-width: 600px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px;'>
                    <div style='text-align: center; margin-bottom: 30px;'>
                        <img src='" . getBaseUrl() . "/assets/img/logo.png' alt='CampusDine' style='height: 50px;'>
                        <h1 style='color: #f97316; margin: 10px 0;'>CampusDine</h1>
                    </div>
                    <h2 style='color: #333;'>Password Successfully Reset</h2>
                    <p style='color: #666; line-height: 1.6;'>Hello " . htmlspecialchars($user['name']) . ",</p>
                    <p style='color: #666; line-height: 1.6;'>Your password has been successfully reset. You can now login with your new password.</p>
                    <div style='text-align: center; margin: 30px 0;'>
                        <a href='" . getBaseUrl() . "/login.php' style='display: inline-block; background: linear-gradient(135deg, #f97316 0%, #ea580c 100%); color: white; padding: 15px 30px; text-decoration: none; border-radius: 25px; font-weight: bold;'>Login Now</a>
                    </div>
                    <p style='color: #999; font-size: 12px; line-height: 1.6;'>If you did not reset your password, please contact support immediately.</p>
                    <hr style='border: none; border-top: 1px solid #eee; margin: 30px 0;'>
                    <p style='color: #999; font-size: 12px; text-align: center;'>
                        &copy; " . date('Y') . " CampusDine Platform. All rights reserved.
                    </p>
                </div>
            </body>
            </html>
        ";
        
        // Send confirmation email using PHPMailer
        sendPasswordResetConfirmation($user['email'], $user['name']);
        
        // Log the activity
        logActivity($pdo, $user['id'], 'Password Reset', 'User reset their password');
        
        header("Location: forgot_password.php?success=reset");
        exit;
        
    } catch (PDOException $e) {
        error_log("Password reset error: " . $e->getMessage());
        header("Location: forgot_password.php?token=" . $token . "&error=An error occurred. Please try again.");
        exit;
    }
}

// Invalid action
header("Location: forgot_password.php");
exit;
