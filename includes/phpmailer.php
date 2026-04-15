<?php
/**
 * PHPMailer Email Helper
 * Provides functions to send emails using PHPMailer with SMTP configuration
 */

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

// Load PHPMailer
require_once __DIR__ . '/../vendor/autoload.php';

/**
 * Send email using PHPMailer with SMTP
 * 
 * @param string $to Email address of recipient
 * @param string $subject Email subject
 * @param string $body Email body (HTML)
 * @param string $altBody Plain text alternative body (optional)
 * @return bool True if email sent successfully, false otherwise
 */
function sendEmailPHPMailer($to, $subject, $body, $altBody = '') {
    // Check if email is enabled
    if (!defined('EMAIL_ENABLED') || !EMAIL_ENABLED) {
        error_log("Email disabled: Would have sent email to $to with subject: $subject");
        return false;
    }
    
    // Create PHPMailer instance
    $mail = new PHPMailer(true);
    
    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host       = defined('EMAIL_HOST') ? EMAIL_HOST : 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = defined('EMAIL_USERNAME') ? EMAIL_USERNAME : '';
        $mail->Password   = defined('EMAIL_PASSWORD') ? EMAIL_PASSWORD : '';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = defined('EMAIL_PORT') ? EMAIL_PORT : 587;
        
        // Disable SSL verification for development (remove in production)
        // $mail->SMTPDebug = SMTP::DEBUG_SERVER;
        
        // Recipients
        $mail->setFrom(
            defined('EMAIL_FROM_EMAIL') ? EMAIL_FROM_EMAIL : 'noreply@campusdine.com',
            defined('EMAIL_FROM_NAME') ? EMAIL_FROM_NAME : 'CampusDine'
        );
        $mail->addAddress($to);
        
        // Content
        $mail->isHTML(true);
        $mail->CharSet = 'UTF-8';
        $mail->Subject = $subject;
        $mail->Body    = $body;
        $mail->AltBody = $altBody ? $altBody : strip_tags($body);
        
        // Send email
        $mail->send();
        return true;
        
    } catch (Exception $e) {
        error_log("PHPMailer Error: {$mail->ErrorInfo}");
        return false;
    }
}

/**
 * Send newsletter confirmation email
 * 
 * @param string $email Subscriber email address
 * @return bool True if email sent successfully
 */
function sendNewsletterConfirmation($email) {
    $subject = "Welcome to CampusDine Newsletter!";
    
    $body = "
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset='UTF-8'>
        <style>
            body { font-family: 'Segoe UI', Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: linear-gradient(135deg, #f97316 0%, #ea580c 100%); padding: 30px; text-align: center; border-radius: 10px 10px 0 0; }
            .content { background: #ffffff; padding: 30px; border: 1px solid #e5e7eb; }
            .footer { background: #f9fafb; padding: 20px; text-align: center; font-size: 12px; color: #6b7280; border-radius: 0 0 10px 10px; }
            h1 { color: white; margin: 0; }
            .btn { display: inline-block; background: #f97316; color: white; padding: 12px 24px; text-decoration: none; border-radius: 25px; margin-top: 20px; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>CampusDine</h1>
            </div>
            <div class='content'>
                <h2 style='color: #f97316;'>Welcome to Our Newsletter! 🎉</h2>
                <p>Thank you for subscribing to the CampusDine newsletter!</p>
                <p>You'll now receive exclusive updates about:</p>
                <ul>
                    <li>New vendors and menu items</li>
                    <li>Special promotions and discounts</li>
                    <li>Campus events and offers</li>
                    <li>Order tips and tricks</li>
                </ul>
                <p>Stay hungry, stay connected!</p>
                <a href='" . (defined('BASE_URL') ? BASE_URL : 'http://localhost/campusdine') . "' class='btn'>Start Ordering</a>
            </div>
            <div class='footer'>
                <p>&copy; " . date('Y') . " CampusDine Platform. All rights reserved.</p>
                <p>This email was sent to $email</p>
            </div>
        </div>
    </body>
    </html>
    ";
    
    return sendEmailPHPMailer($email, $subject, $body);
}

/**
 * Send password reset email
 * 
 * @param string $email User email address
 * @param string $resetLink Password reset link
 * @param string $name User name (optional)
 * @return bool True if email sent successfully
 */
function sendPasswordResetEmail($email, $resetLink, $name = '') {
    $subject = "CampusDine - Password Reset Request";
    
    $body = "
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset='UTF-8'>
        <style>
            body { font-family: 'Segoe UI', Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: linear-gradient(135deg, #f97316 0%, #ea580c 100%); padding: 30px; text-align: center; border-radius: 10px 10px 0 0; }
            .content { background: #ffffff; padding: 30px; border: 1px solid #e5e7eb; }
            .footer { background: #f9fafb; padding: 20px; text-align: center; font-size: 12px; color: #6b7280; border-radius: 0 0 10px 10px; }
            h1 { color: white; margin: 0; }
            .btn { display: inline-block; background: #f97316; color: white; padding: 12px 24px; text-decoration: none; border-radius: 25px; margin: 20px 0; }
            .warning { background: #fef3c7; padding: 15px; border-left: 4px solid #f59e0b; margin: 20px 0; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>CampusDine</h1>
            </div>
            <div class='content'>
                <h2 style='color: #f97316;'>Password Reset Request</h2>
                <p>Hello" . ($name ? " $name" : "") . ",</p>
                <p>We received a request to reset your password. Click the button below to create a new password:</p>
                <div style='text-align: center;'>
                    <a href='$resetLink' class='btn'>Reset Password</a>
                </div>
                <div class='warning'>
                    <strong>Important:</strong>
                    <ul>
                        <li>This link will expire in 1 hour</li>
                        <li>If you didn't request this, please ignore this email</li>
                    </ul>
                </div>
            </div>
            <div class='footer'>
                <p>&copy; " . date('Y') . " CampusDine Platform. All rights reserved.</p>
            </div>
        </div>
    </body>
    </html>
    ";
    
    return sendEmailPHPMailer($email, $subject, $body);
}

/**
 * Send password reset confirmation email
 * 
 * @param string $email User email address
 * @param string $name User name (optional)
 * @return bool True if email sent successfully
 */
function sendPasswordResetConfirmation($email, $name = '') {
    $subject = "CampusDine - Password Successfully Reset";
    
    $body = "
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset='UTF-8'>
        <style>
            body { font-family: 'Segoe UI', Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: linear-gradient(135deg, #f97316 0%, #ea580c 100%); padding: 30px; text-align: center; border-radius: 10px 10px 0 0; }
            .content { background: #ffffff; padding: 30px; border: 1px solid #e5e7eb; }
            .footer { background: #f9fafb; padding: 20px; text-align: center; font-size: 12px; color: #6b7280; border-radius: 0 0 10px 10px; }
            h1 { color: white; margin: 0; }
            .btn { display: inline-block; background: #f97316; color: white; padding: 12px 24px; text-decoration: none; border-radius: 25px; margin-top: 20px; }
            .alert { background: #dcfce7; padding: 15px; border-left: 4px solid #22c55e; margin: 20px 0; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>CampusDine</h1>
            </div>
            <div class='content'>
                <h2 style='color: #f97316;'>Password Successfully Reset</h2>
                <p>Hello" . ($name ? " $name" : "") . ",</p>
                <div class='alert'>
                    <strong>✓ Your password has been reset successfully.</strong>
                </div>
                <p>If you did not reset your password, please contact support immediately.</p>
                <a href='" . (defined('BASE_URL') ? BASE_URL : 'http://localhost/campusdine') . "/login.php' class='btn'>Login Now</a>
            </div>
            <div class='footer'>
                <p>&copy; " . date('Y') . " CampusDine Platform. All rights reserved.</p>
            </div>
        </div>
    </body>
    </html>
    ";
    
    return sendEmailPHPMailer($email, $subject, $body);
}
