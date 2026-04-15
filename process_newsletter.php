<?php
require_once 'config/db.php';
require_once 'includes/functions.php';
require_once 'includes/phpmailer.php';

header('Content-Type: application/json');

$response = ['success' => false, 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitizeInput($_POST['email'] ?? '');
    
    // Validate email
    if (empty($email)) {
        $response['message'] = 'Email address is required';
        echo json_encode($response);
        exit;
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $response['message'] = 'Please enter a valid email address';
        echo json_encode($response);
        exit;
    }
    
    try {
        // Check if user exists in users table
        $stmt = $pdo->prepare("SELECT id, name FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Insert into newsletter table
        $stmt = $pdo->prepare("INSERT INTO newsletters (title, content, status) VALUES (?, ?, 'active')");
        $stmt->execute([
            'Newsletter Subscription - ' . $email,
            'Email: ' . $email . ($user ? ' (Registered User: ' . $user['name'] . ')' : '')
        ]);
        
        // Send confirmation email using PHPMailer
        $emailSent = sendNewsletterConfirmation($email);
        
        if ($emailSent) {
            $response['success'] = true;
            $response['message'] = 'Thank you for subscribing! Check your inbox for confirmation.';
        } else {
            // Email might be disabled in config, but subscription succeeded
            $response['success'] = true;
            $response['message'] = 'Thank you for subscribing!';
        }
        
        echo json_encode($response);
        exit;
        
    } catch (PDOException $e) {
        $response['message'] = 'An error occurred. Please try again later.';
        error_log("Newsletter subscription error: " . $e->getMessage());
    }
} else {
    $response['message'] = 'Invalid request method';
}

echo json_encode($response);
