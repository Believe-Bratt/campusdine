<?php
// config/db.php

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'campusdine');

// FCM Configuration
define('FCM_SERVER_KEY', 'YOUR_FCM_SERVER_KEY_HERE');

// Email Configuration (SMTP)
define('EMAIL_ENABLED', true);
define('EMAIL_HOST', 'smtp.gmail.com');
define('EMAIL_PORT', 587);
define('EMAIL_USERNAME', 'believebrat@gmail.com');
define('EMAIL_PASSWORD', 'bcol ffqs dfvx obhu');
define('EMAIL_FROM_NAME', 'CampusDine');
define('EMAIL_FROM_EMAIL', 'noreply@campusdine.com');

try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("ERROR: Could not connect. " . $e->getMessage());
}
?>