<?php
// process_contact.php — AJAX handler for the contact form
header('Content-Type: application/json');

require_once 'config/db.php';
require_once 'includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit;
}

$firstName = sanitizeInput($_POST['first_name'] ?? '');
$lastName = sanitizeInput($_POST['last_name'] ?? '');
$email = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);
$phone = sanitizeInput($_POST['phone'] ?? '');
$subject = sanitizeInput($_POST['subject'] ?? '');
$message = sanitizeInput($_POST['message'] ?? '');

// Validation
if (!$firstName || !$lastName || !$email || !$subject || !$message) {
    echo json_encode(['success' => false, 'message' => 'Please fill in all required fields.']);
    exit;
}

$s = getSettings();
$adminEmail = $s['support_email'] ?? 'support@campusdine.com';
$appName = $s['app_name'] ?? 'CampusDine';

// ── Save to DB (optional, if a contact_messages table exists) ──────────
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS contact_messages (
        id INT AUTO_INCREMENT PRIMARY KEY,
        first_name VARCHAR(100) NOT NULL,
        last_name VARCHAR(100) NOT NULL,
        email VARCHAR(255) NOT NULL,
        phone VARCHAR(30) DEFAULT NULL,
        subject VARCHAR(255) NOT NULL,
        message TEXT NOT NULL,
        is_read TINYINT(1) DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $stmt = $pdo->prepare("INSERT INTO contact_messages (first_name, last_name, email, phone, subject, message) VALUES (?,?,?,?,?,?)");
    $stmt->execute([$firstName, $lastName, $email, $phone, $subject, $message]);
} catch (PDOException $e) {
    // Non-fatal: log but still attempt email
    error_log('Contact form DB error: ' . $e->getMessage());
}

// ── Send email notification ────────────────────────────────────────────
$emailBody = buildEmailTemplate(
    "New Contact Message – {$subject}",
    "
    <p style='font-size:16px;color:#374151;'>You received a new message via the {$appName} contact form.</p>
    <table style='width:100%;border-collapse:collapse;margin-top:16px;'>
        <tr><td style='padding:10px 0;font-weight:700;color:#6b7280;font-size:13px;text-transform:uppercase;border-bottom:1px solid #f3f4f6;width:120px;'>Name</td>
            <td style='padding:10px 0;color:#1f2937;border-bottom:1px solid #f3f4f6;'>" . htmlspecialchars("{$firstName} {$lastName}") . "</td></tr>
        <tr><td style='padding:10px 0;font-weight:700;color:#6b7280;font-size:13px;text-transform:uppercase;border-bottom:1px solid #f3f4f6;'>Email</td>
            <td style='padding:10px 0;color:#1f2937;border-bottom:1px solid #f3f4f6;'><a href='mailto:{$email}'>{$email}</a></td></tr>
        " . ($phone ? "<tr><td style='padding:10px 0;font-weight:700;color:#6b7280;font-size:13px;text-transform:uppercase;border-bottom:1px solid #f3f4f6;'>Phone</td>
            <td style='padding:10px 0;color:#1f2937;border-bottom:1px solid #f3f4f6;'>{$phone}</td></tr>" : '') . "
        <tr><td style='padding:10px 0;font-weight:700;color:#6b7280;font-size:13px;text-transform:uppercase;border-bottom:1px solid #f3f4f6;'>Subject</td>
            <td style='padding:10px 0;color:#1f2937;border-bottom:1px solid #f3f4f6;'>" . htmlspecialchars($subject) . "</td></tr>
    </table>
    <div style='margin-top:24px;background:#f9fafb;border-radius:12px;padding:20px;'>
        <p style='font-weight:700;color:#6b7280;font-size:13px;text-transform:uppercase;margin:0 0 10px;'>Message</p>
        <p style='color:#374151;line-height:1.7;margin:0;'>" . nl2br(htmlspecialchars($message)) . "</p>
    </div>
    <div style='margin-top:24px;'>
        <a href='mailto:{$email}?subject=Re: " . rawurlencode($subject) . "' style='display:inline-block;background:linear-gradient(135deg,#f97316,#ea580c);color:white;padding:12px 28px;border-radius:10px;font-weight:700;text-decoration:none;'>Reply to {$firstName}</a>
    </div>
    "
);

sendEmailNotification($adminEmail, "📩 New Contact: {$subject}", $emailBody);

// Auto-reply to sender
$autoReply = buildEmailTemplate(
    "We Received Your Message!",
    "
    <p style='font-size:16px;color:#374151;'>Hi <strong>" . htmlspecialchars($firstName) . "</strong>,</p>
    <p style='color:#374151;line-height:1.7;'>Thank you for reaching out to {$appName}! We've received your message about <strong>" . htmlspecialchars($subject) . "</strong> and will get back to you within 24 hours.</p>
    <div style='background:#fff7ed;border:1px solid #fed7aa;border-radius:12px;padding:20px;margin:20px 0;'>
        <p style='font-weight:700;color:#9a3412;margin:0 0 6px;font-size:13px;text-transform:uppercase;'>Your Message Summary</p>
        <p style='color:#374151;margin:0;font-style:italic;line-height:1.7;'>" . nl2br(htmlspecialchars(substr($message, 0, 200))) . (strlen($message) > 200 ? '...' : '') . "</p>
    </div>
    <p style='color:#6b7280;'>In the meantime, you can also reach us at <a href='mailto:{$adminEmail}' style='color:#f97316;'>{$adminEmail}</a>.</p>
    <p style='color:#374151;margin-top:24px;'>Warm regards,<br><strong>The {$appName} Team</strong></p>
    "
);

sendEmailNotification($email, "We received your message – {$appName}", $autoReply);

echo json_encode(['success' => true, 'message' => 'Your message was sent! We\'ll be in touch within 24 hours.']);
