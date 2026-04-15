<?php
// includes/functions.php

require_once __DIR__ . '/../config/db.php';

function jsonResponse($data, $status = 200)
{
    header("Content-Type: application/json");
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_SLASHES);
    exit;
}

function getBaseUrl()
{
    $protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')) ? "https" : "http";
    $host = $_SERVER['HTTP_HOST'];
    return "$protocol://$host";
}

function getImageUrl($path)
{
    if (!$path)
        return null;
    // Remove leading slash or 'campusdine/' if present to avoid duplication
    $path = ltrim($path, '/');
    if (strpos($path, 'campusdine/') === 0) {
        $path = substr($path, 11);
    }
    return getBaseUrl() . '/' . $path;
}

function sanitizeInput($data)
{
    return htmlspecialchars(strip_tags(trim($data)));
}

function getInput()
{
    return json_decode(file_get_contents("php://input"), true);
}

/**
 * Load application settings from config/settings.json with safe defaults.
 * Call this from any PHP file: $s = getSettings();
 */
function getSettings(): array
{
    $settingsFile = __DIR__ . '/../config/settings.json';
    $defaults = [
        'app_name' => 'Campus Dine',
        'app_tagline' => 'Your Campus Food Delivery Platform',
        'support_email' => 'support@campusdine.com',
        'support_phone' => '',
        'address' => '',
        'currency' => 'GHS',
        'currency_symbol' => '₵',
        'timezone' => 'Africa/Accra',
        'maintenance_mode' => false,
        'orders_open' => true,
        'registration_open' => true,
        'vendor_registration' => true,
        'allow_guest_checkout' => false,
        'delivery_fee' => 5.00,
        'min_order' => 10.00,
        'max_order' => 500.00,
        'commission_rate' => 10,
        'service_charge' => 0,
        'tax_rate' => 0,
        'free_delivery_above' => 0,
        'facebook_url' => '',
        'twitter_url' => '',
        'instagram_url' => '',
        'whatsapp_number' => '',
    ];
    if (!file_exists($settingsFile)) {
        return $defaults;
    }
    $loaded = json_decode(file_get_contents($settingsFile), true);
    return is_array($loaded) ? array_merge($defaults, $loaded) : $defaults;
}

/**
 * Block user-facing pages when maintenance_mode is ON.
 * Admins are never blocked (checked via session).
 */
function enforceMaintenanceMode(): void
{
    $s = getSettings();
    if (!($s['maintenance_mode'] ?? false)) {
        return;
    }
    // Admins skip maintenance
    if (session_status() === PHP_SESSION_NONE)
        session_start();
    if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
        return;
    }
    http_response_code(503);
    echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Under Maintenance</title>
    <script src="https://cdn.tailwindcss.com"></script></head>
    <body class="bg-gray-950 flex items-center justify-center min-h-screen text-white">
    <div class="text-center max-w-md px-6">
        <div class="text-7xl mb-8">🔧</div>
        <h1 class="text-4xl font-black mb-4">We\'re Under Maintenance</h1>
        <p class="text-gray-400 text-lg mb-8">' . htmlspecialchars($s['app_name']) . ' is currently undergoing scheduled maintenance. We\'ll be back shortly.</p>
        <p class="text-sm text-gray-600">— The ' . htmlspecialchars($s['app_name']) . ' Team</p>
    </div></body></html>';
    exit;
}

function verifyAdmin()
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        header("Location: /admin/index.php");
        exit;
    }
}

/**
 * Build professional email HTML template
 */
function buildEmailTemplate($title, $content, $footer = true)
{
    $baseUrl = getBaseUrl();
    return "
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset='UTF-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <title>$title</title>
        <style>
            /* Reset & Base */
            * { margin: 0; padding: 0; box-sizing: border-box; }
            body { 
                font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif; 
                line-height: 1.6; 
                color: #1f2937; 
                margin: 0; 
                padding: 0; 
                background-color: #f3f4f6;
                -webkit-font-smoothing: antialiased;
            }
            .container { 
                max-width: 600px; 
                margin: 0 auto; 
                padding: 20px; 
            }
            .email-wrapper { 
                background: #ffffff; 
                border-radius: 24px; 
                overflow: hidden; 
                box-shadow: 0 10px 40px rgba(0,0,0,0.08), 0 0 1px rgba(0,0,0,0.1);
            }
            /* Header */
            .header { 
                background: linear-gradient(135deg, #f97316 0%, #ea580c 100%); 
                padding: 48px 40px;
                text-align: center; 
                position: relative;
                overflow: hidden;
            }
            .header::before {
                content: '';
                position: absolute;
                top: 0;
                left: 0;
                right: 0;
                bottom: 0;
                background: url('data:image/svg+xml,<svg xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 100 100\"><circle cx=\"50\" cy=\"50\" r=\"40\" fill=\"rgba(255,255,255,0.1)\"/></svg>') no-repeat center center;
                background-size: 200px;
                opacity: 0.5;
            }
            .header-content {
                position: relative;
                z-index: 1;
            }
            .header img { 
                height: 48px; 
                margin-bottom: 12px; 
            }
            .header h1 { 
                color: white; 
                margin: 0; 
                font-size: 28px; 
                font-weight: 700;
                letter-spacing: -0.5px;
                text-shadow: 0 2px 4px rgba(0,0,0,0.1);
            }
            .header-subtitle {
                color: rgba(255,255,255,0.9);
                font-size: 14px;
                margin-top: 8px;
                font-weight: 500;
            }
            /* Content */
            .content { 
                padding: 48px 40px;
            }
            .content h2 { 
                color: #f97316; 
                margin-top: 0;
                font-size: 24px;
                font-weight: 700;
                margin-bottom: 16px;
            }
            .content p { 
                color: #4b5563; 
                font-size: 16px; 
                margin-bottom: 16px;
                line-height: 1.7;
            }
            /* Buttons */
            .btn { 
                display: inline-block; 
                background: linear-gradient(135deg, #f97316 0%, #ea580c 100%); 
                color: white; 
                padding: 16px 32px; 
                text-decoration: none; 
                border-radius: 50px; 
                font-weight: 600;
                font-size: 16px;
                margin: 16px 0;
                box-shadow: 0 4px 14px rgba(249, 115, 22, 0.4);
                transition: transform 0.2s, box-shadow 0.2s;
            }
            .btn:hover { 
                transform: translateY(-2px);
                box-shadow: 0 6px 20px rgba(249, 115, 22, 0.5);
            }
            .btn-outline { 
                display: inline-block; 
                background: white; 
                color: #f97316; 
                border: 2px solid #f97316;
                padding: 14px 30px; 
                text-decoration: none; 
                border-radius: 50px; 
                font-weight: 600;
                margin: 16px 0;
            }
            /* Alerts */
            .alert { 
                padding: 24px;
                border-radius: 16px; 
                margin: 24px 0;
            }
            .alert-success { 
                background: linear-gradient(135deg, #dcfce7 0%, #bbf7d0 100%); 
                border-left: 4px solid #22c55e; 
                color: #166534;
            }
            .alert-warning { 
                background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%); 
                border-left: 4px solid #f59e0b; 
                color: #92400e;
            }
            .alert-info { 
                background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%); 
                border-left: 4px solid #3b82f6; 
                color: #1e40af;
            }
            /* Footer */
            .footer { 
                background: #1f2937; 
                padding: 32px 40px;
                text-align: center; 
            }
            .footer p { 
                color: #9ca3af; 
                font-size: 14px; 
                margin: 8px 0;
            }
            .footer a { 
                color: #f97316; 
                text-decoration: none;
            }
            .footer-divider {
                height: 1px;
                background: linear-gradient(90deg, transparent, #374151, transparent);
                margin: 20px 0;
            }
            /* Order Details */
            .order-details {
                background: linear-gradient(135deg, #f9fafb 0%, #f3f4f6 100%);
                border-radius: 16px;
                padding: 24px;
                margin: 24px 0;
                border: 1px solid #e5e7eb;
            }
            .order-details table {
                width: 100%;
            }
            .order-details td {
                padding: 12px 0;
                border-bottom: 1px solid #e5e7eb;
                color: #4b5563;
            }
            .order-details td:last-child {
                text-align: right;
                font-weight: 600;
                color: #1f2937;
            }
            .order-details tr:last-child td {
                border-bottom: none;
            }
            /* Status Badges */
            .status-badge {
                display: inline-block;
                padding: 6px 16px;
                border-radius: 50px;
                font-size: 13px;
                font-weight: 600;
                text-transform: uppercase;
                letter-spacing: 0.5px;
            }
            .status-pending { background: #fef3c7; color: #92400e; }
            .status-processing { background: #dbeafe; color: #1e40af; }
            .status-completed { background: #dcfce7; color: #166534; }
            .status-cancelled { background: #fee2e2; color: #991b1b; }
            .status-preparing { background: #fef3c7; color: #92400e; }
            .status-ready { background: #dbeafe; color: #1e40af; }
            .status-out_for_delivery { background: #e0e7ff; color: #4338ca; }
            /* Icon styling */
            .icon-container {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                width: 64px;
                height: 64px;
                border-radius: 50%;
                margin-bottom: 20px;
            }
            .icon-success { background: linear-gradient(135deg, #dcfce7 0%, #bbf7d0 100%); }
            .icon-info { background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%); }
            .icon-warning { background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%); }
            /* Mobile responsive */
            @media only screen and (max-width: 600px) {
                .container { padding: 10px; }
                .email-wrapper { border-radius: 16px; }
                .header { padding: 32px 24px; }
                .header h1 { font-size: 24px; }
                .content { padding: 32px 24px; }
                .content h2 { font-size: 20px; }
                .footer { padding: 24px; }
                .btn { padding: 14px 28px; font-size: 15px; }
            }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='email-wrapper'>
                <div class='header'>
                    <div class='header-content'>
                        <img src='$baseUrl/assets/img/logo.png' alt='CampusDine'>
                        <h1>CampusDine</h1>
                        <p class='header-subtitle'>Your Campus Food Delivery Platform</p>
                    </div>
                </div>
                <div class='content'>
                    $content
                </div>
                " . ($footer ? "
                <div class='footer'>
                    <div class='footer-divider'></div>
                    <p>&copy; " . date('Y') . " CampusDine Platform. All rights reserved.</p>
                    <p>
                        <a href='$baseUrl/privacy.php'>Privacy Policy</a> | 
                        <a href='$baseUrl/terms.php'>Terms of Service</a> | 
                        <a href='$baseUrl/contact.php'>Contact Us</a>
                    </p>
                </div>" : "") . "
            </div>
        </div>
    </body>
    </html>
    ";
}

/**
 * Activity Logging
 */
if (!function_exists('logActivity')) {
    function logActivity($pdo, $user_id, $action, $details = null)
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
        try {
            $stmt = $pdo->prepare("INSERT INTO activity_logs (user_id, action, details, ip_address) VALUES (?, ?, ?, ?)");
            return $stmt->execute([$user_id, $action, $details, $ip]);
        } catch (PDOException $e) {
            error_log("Logging error: " . $e->getMessage());
            return false;
        }
    }
}

/**
 * Send Email Notification using native PHP mail()
 */
if (!function_exists('sendEmail')) {
    function sendEmail($to, $subject, $body, $isHTML = true)
    {
        if (!defined('EMAIL_ENABLED') || !EMAIL_ENABLED) {
            return false;
        }

        $fromName = defined('EMAIL_FROM_NAME') ? EMAIL_FROM_NAME : 'CampusDine';
        $fromEmail = defined('EMAIL_FROM_EMAIL') ? EMAIL_FROM_EMAIL : 'believebrat@gmail.com';

        $headers = "From: $fromName <$fromEmail>\r\n";
        $headers .= "MIME-Version: 1.0\r\n";
        $headers .= "Content-Type: " . ($isHTML ? 'text/html' : 'text/plain') . "; charset=UTF-8\r\n";

        return mail($to, $subject, $body, $headers);
    }
}

/**
 * Send Email Notification (Alias)
 */
if (!function_exists('sendEmailNative')) {
    function sendEmailNative($to, $subject, $message)
    {
        return sendEmail($to, $subject, $message, true);
    }
}

/**
 * FCM Push Notification Helper
 */
if (!function_exists('sendFCM')) {
    function sendFCM($to, $title, $body, $data = [])
    {
        if (!defined('FCM_SERVER_KEY') || FCM_SERVER_KEY == 'YOUR_FCM_SERVER_KEY_HERE') {
            return false;
        }

        $url = 'https://fcm.googleapis.com/fcm/send';

        $fields = [
            'to' => $to,
            'notification' => [
                'title' => $title,
                'body' => $body,
                'sound' => 'default'
            ],
            'data' => $data
        ];

        $headers = [
            'Authorization: key=' . FCM_SERVER_KEY,
            'Content-Type: application/json'
        ];

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($fields));

        $result = curl_exec($ch);
        if ($ch !== false) {
            curl_close($ch);
        }

        return $result;
    }
}

/**
 * Send In-App Notification (Store in Database)
 */
if (!function_exists('sendInAppNotification')) {
    function sendInAppNotification($pdo, $user_id, $title, $message, $type = 'system')
    {
        try {
            $stmt = $pdo->prepare("INSERT INTO notifications (user_id, title, message, type) VALUES (?, ?, ?, ?)");
            return $stmt->execute([$user_id, $title, $message, $type]);
        } catch (PDOException $e) {
            error_log("In-app notification error: " . $e->getMessage());
            return false;
        }
    }
}

/**
 * Send email notification using PHPMailer
 */
if (!function_exists('sendEmailNotification')) {
    function sendEmailNotification($to, $subject, $content)
    {
        // Try to use PHPMailer if available
        if (file_exists(__DIR__ . '/phpmailer.php')) {
            require_once __DIR__ . '/phpmailer.php';
            return sendEmailPHPMailer($to, $subject, $content);
        }

        // Fallback to native mail
        return sendEmailNative($to, $subject, $content);
    }
}

/**
 * Complete Notification Handler - Sends all notification types
 */
if (!function_exists('sendNotification')) {
    function sendNotification($pdo, $user_id, $title, $message, $type = 'system', $data = [])
    {
        // 1. Send In-App Notification (always)
        sendInAppNotification($pdo, $user_id, $title, $message, $type);

        // 2. Get user for FCM and Email
        try {
            $stmt = $pdo->prepare("SELECT id, name, email, fcm_token FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user) {
                // Send Push Notification (FCM)
                if (!empty($user['fcm_token'])) {
                    sendFCM($user['fcm_token'], $title, $message, $data);
                }

                // Send Email with professional template
                if (!empty($user['email'])) {
                    $emailContent = "
                        <h2>Hello" . ($user['name'] ? " " . htmlspecialchars($user['name']) : "") . ",</h2>
                        <p>$message</p>
                        <div class='alert alert-info'>
                            <strong>Notification Type:</strong> " . ucfirst($type) . "
                        </div>
                        <p style='margin-top: 30px;'>
                            <a href='" . getBaseUrl() . "' class='btn'>Visit CampusDine</a>
                        </p>
                    ";

                    $emailBody = buildEmailTemplate($title, $emailContent);
                    sendEmailNotification($user['email'], "CampusDine: $title", $emailBody);
                }
            }
        } catch (PDOException $e) {
            error_log("Notification error: " . $e->getMessage());
        }
    }
}

/**
 * Send Order Notification - Specialized for order-related notifications
 */
if (!function_exists('sendOrderNotification')) {
    function sendOrderNotification($pdo, $user_id, $order_id, $status, $message, $order_details = [])
    {
        $title = "Order #" . $order_id . " - " . ucfirst($status);

        // Build order details content
        $orderContent = "
            <h2>Hello,</h2>
            <p>$message</p>
            <div class='order-details'>
                <table>
                    <tr>
                        <td>Order Number:</td>
                        <td>#$order_id</td>
                    </tr>
        ";

        if (!empty($order_details['vendor'])) {
            $orderContent .= "<tr><td>Vendor:</td><td>" . htmlspecialchars($order_details['vendor']) . "</td></tr>";
        }
        if (!empty($order_details['total'])) {
            $orderContent .= "<tr><td>Total Amount:</td><td>₵" . number_format($order_details['total'], 2) . "</td></tr>";
        }
        if (!empty($order_details['items'])) {
            $orderContent .= "<tr><td>Items:</td><td>" . htmlspecialchars($order_details['items']) . "</td></tr>";
        }

        $statusClass = 'status-' . strtolower($status);
        $orderContent .= "
                    <tr>
                        <td>Status:</td>
                        <td><span class='status-badge $statusClass'>" . ucfirst($status) . "</span></td>
                    </tr>
                </table>
            </div>
        ";

        switch ($status) {
            case 'confirmed':
            case 'preparing':
                $orderContent .= "<p>Your order is being prepared. We'll notify you when it's ready!</p>";
                break;
            case 'ready':
                $orderContent .= "<p>Your order is ready for pickup!</p>";
                break;
            case 'out_for_delivery':
                $orderContent .= "<p>Your order is on its way! Track your delivery in real-time.</p>";
                break;
            case 'delivered':
                $orderContent .= "<p>Your order has been delivered. Enjoy your meal!</p>";
                break;
            case 'cancelled':
                $orderContent .= "<p>If you have any questions, please contact support.</p>";
                break;
        }

        $orderContent .= "<p style='margin-top: 30px;'><a href='" . getBaseUrl() . "/orders.php' class='btn'>View Order Details</a></p>";

        $emailBody = buildEmailTemplate($title, $orderContent);

        // Send in-app notification
        sendInAppNotification($pdo, $user_id, $title, $message, 'order');

        // Send email
        try {
            $stmt = $pdo->prepare("SELECT email, name FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && !empty($user['email'])) {
                sendEmailNotification($user['email'], "CampusDine - $title", $emailBody);
            }
        } catch (PDOException $e) {
            error_log("Order notification error: " . $e->getMessage());
        }
    }
}

/**
 * Send Payment Notification
 */
if (!function_exists('sendPaymentNotification')) {
    function sendPaymentNotification($pdo, $user_id, $order_id, $amount, $status, $method = 'cash')
    {
        $title = "Payment " . ucfirst($status) . " - Order #$order_id";

        $paymentContent = "
            <h2>Hello,</h2>
            <p>Your payment for Order #$order_id has been <strong>" . strtolower($status) . "</strong>.</p>
            <div class='order-details'>
                <table>
                    <tr>
                        <td>Order Number:</td>
                        <td>#$order_id</td>
                    </tr>
                    <tr>
                        <td>Amount Paid:</td>
                        <td>₵" . number_format($amount, 2) . "</td>
                    </tr>
                    <tr>
                        <td>Payment Method:</td>
                        <td>" . ucfirst($method) . "</td>
                    </tr>
                    <tr>
                        <td>Status:</td>
                        <td><span class='status-badge " . ($status === 'completed' ? 'status-completed' : 'status-pending') . "'>" . ucfirst($status) . "</span></td>
                    </tr>
                </table>
            </div>
        ";

        if ($status === 'completed') {
            $paymentContent .= "<p>Thank you for your payment! Your order is now being processed.</p>";
        } elseif ($status === 'failed') {
            $paymentContent .= "<p>Please try again or use a different payment method.</p>";
        }

        $paymentContent .= "<p style='margin-top: 30px;'><a href='" . getBaseUrl() . "/orders.php' class='btn'>View Order</a></p>";

        $emailBody = buildEmailTemplate($title, $paymentContent);

        // Send in-app notification
        sendInAppNotification($pdo, $user_id, $title, "Payment $status for order #$order_id", 'payment');

        // Send email
        try {
            $stmt = $pdo->prepare("SELECT email, name FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && !empty($user['email'])) {
                sendEmailNotification($user['email'], "CampusDine - $title", $emailBody);
            }
        } catch (PDOException $e) {
            error_log("Payment notification error: " . $e->getMessage());
        }
    }
}

/**
 * Send Delivery Notification
 */
if (!function_exists('sendDeliveryNotification')) {
    function sendDeliveryNotification($pdo, $user_id, $order_id, $status, $delivery_partner = '', $eta = '')
    {
        $title = "Delivery Update - Order #$order_id";

        $deliveryContent = "
            <h2>Hello,</h2>
            <p>Here's an update on your delivery for Order #$order_id:</p>
            <div class='order-details'>
                <table>
                    <tr>
                        <td>Order Number:</td>
                        <td>#$order_id</td>
                    </tr>
        ";

        if ($delivery_partner) {
            $deliveryContent .= "<tr><td>Delivery Partner:</td><td>" . htmlspecialchars($delivery_partner) . "</td></tr>";
        }

        if ($eta) {
            $deliveryContent .= "<tr><td>Estimated Arrival:</td><td>" . htmlspecialchars($eta) . "</td></tr>";
        }

        $statusIcon = '';
        switch ($status) {
            case 'assigned':
                $deliveryContent .= "<p>A delivery partner has been assigned to your order.</p>";
                break;
            case 'picked_up':
                $deliveryContent .= "<p>Your order has been picked up and is on its way!</p>";
                break;
            case 'delivered':
                $deliveryContent .= "<p>Your order has been delivered. Enjoy your meal!</p>";
                break;
            case 'cancelled':
                $deliveryContent .= "<p>Your delivery has been cancelled. Please contact support.</p>";
                break;
        }

        $deliveryContent .= "
                    <tr>
                        <td>Status:</td>
                        <td><span class='status-badge " . ($status === 'delivered' ? 'status-completed' : 'status-processing') . "'>" . ucfirst(str_replace('_', ' ', $status)) . "</span></td>
                    </tr>
                </table>
            </div>
        ";

        if ($status !== 'delivered') {
            $deliveryContent .= "<p>Track your delivery in real-time through the app.</p>";
        }

        $deliveryContent .= "<p style='margin-top: 30px;'><a href='" . getBaseUrl() . "/orders.php' class='btn'>Track Order</a></p>";

        $emailBody = buildEmailTemplate($title, $deliveryContent);

        // Send in-app notification
        sendInAppNotification($pdo, $user_id, $title, "Delivery $status for order #$order_id", 'delivery');

        // Send email
        try {
            $stmt = $pdo->prepare("SELECT email, name FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && !empty($user['email'])) {
                sendEmailNotification($user['email'], "CampusDine - $title", $emailBody);
            }
        } catch (PDOException $e) {
            error_log("Delivery notification error: " . $e->getMessage());
        }
    }
}

/**
 * Send Account Notification - For account-related updates
 */
if (!function_exists('sendAccountNotification')) {
    function sendAccountNotification($pdo, $user_id, $title, $message)
    {
        $accountContent = "
            <h2>Hello,</h2>
            <p>$message</p>
            <div class='alert alert-info'>
                <p style='margin: 0;'>This is an important account notification.</p>
            </div>
            <p style='margin-top: 30px;'><a href='" . getBaseUrl() . "/profile.php' class='btn'>Manage Account</a></p>
        ";

        $emailBody = buildEmailTemplate($title, $accountContent);

        // Send in-app notification
        sendInAppNotification($pdo, $user_id, $title, $message, 'account');

        // Send email
        try {
            $stmt = $pdo->prepare("SELECT email, name FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && !empty($user['email'])) {
                sendEmailNotification($user['email'], "CampusDine - $title", $emailBody);
            }
        } catch (PDOException $e) {
            error_log("Account notification error: " . $e->getMessage());
        }
    }
}

/**
 * Send Promo/ Marketing Notification
 */
if (!function_exists('sendPromoNotification')) {
    function sendPromoNotification($pdo, $user_id, $title, $message, $promo_code = '', $discount = '')
    {
        $promoContent = "
            <h2>Special Offer Just For You! 🎉</h2>
            <p>$message</p>
        ";

        if ($discount) {
            $promoContent .= "
                <div class='alert alert-success' style='text-align: center;'>
                    <h3 style='margin: 0 0 10px;'>$discount OFF</h3>
                </div>
            ";
        }

        if ($promo_code) {
            $promoContent .= "
                <div style='background: #f3f4f6; padding: 20px; border-radius: 12px; text-align: center; margin: 20px 0;'>
                    <p style='margin: 0 0 10px; color: #6b7280;'>Use Code:</p>
                    <p style='font-size: 24px; font-weight: bold; color: #f97316; margin: 0;'>$promo_code</p>
                </div>
            ";
        }

        $promoContent .= "<p style='margin-top: 30px;'><a href='" . getBaseUrl() . "' class='btn'>Order Now</a></p>";

        $emailBody = buildEmailTemplate($title, $promoContent);

        // Send in-app notification (optional - might be too many for promos)
        // sendInAppNotification($pdo, $user_id, $title, $message, 'promo');

        // Send email
        try {
            $stmt = $pdo->prepare("SELECT email, name FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && !empty($user['email'])) {
                sendEmailNotification($user['email'], "CampusDine - $title", $emailBody);
            }
        } catch (PDOException $e) {
            error_log("Promo notification error: " . $e->getMessage());
        }
    }
}

/**
 * Get notification count for a user
 */
if (!function_exists('getNotificationCount')) {
    function getNotificationCount($pdo, $user_id)
    {
        try {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
            $stmt->execute([$user_id]);
            return $stmt->fetchColumn();
        } catch (PDOException $e) {
            return 0;
        }
    }
}
?>