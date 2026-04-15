<?php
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
?>