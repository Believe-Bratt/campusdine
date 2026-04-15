<?php
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';
require_once '../includes/phpmailer.php';
verifyAdmin();

// Get statistics
try {
    $totalUsers = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $totalVendors = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'vendor'")->fetchColumn();
    $totalDelivery = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'delivery'")->fetchColumn();
    $totalStudents = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'student'")->fetchColumn();
} catch (PDOException $e) {
    $totalUsers = $totalVendors = $totalDelivery = $totalStudents = 0;
}

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $target_audience = $_POST['audience'];
    $title = sanitizeInput($_POST['title']);
    $message = sanitizeInput($_POST['message']);

    $query = "INSERT INTO notifications (user_id, title, message, type) SELECT id, :title, :message, 'system' FROM users";

    if ($target_audience == 'vendors') {
        $query .= " WHERE role = 'vendor'";
    } elseif ($target_audience == 'delivery') {
        $query .= " WHERE role = 'delivery'";
    } elseif ($target_audience == 'students') {
        $query .= " WHERE role = 'student'";
    }

    try {
        $stmt = $pdo->prepare($query);
        $stmt->execute([':title' => $title, ':message' => $message]);

        // Activity Logging
        logActivity($pdo, $_SESSION['admin_id'] ?? 1, 'Send Notification', "Topic: $target_audience, Title: $title");

        // Get user emails for the target audience
        $emailQuery = "SELECT id, email, name, fcm_token FROM users WHERE email IS NOT NULL AND email != ''";
        if ($target_audience == 'vendors') {
            $emailQuery .= " AND role = 'vendor'";
        } elseif ($target_audience == 'delivery') {
            $emailQuery .= " AND role = 'delivery'";
        } elseif ($target_audience == 'students') {
            $emailQuery .= " AND role = 'student'";
        }

        $stmtUsers = $pdo->query($emailQuery);
        $users = $stmtUsers->fetchAll(PDO::FETCH_ASSOC);

        // Build email content
        $emailContent = "
            <h2>Hello,</h2>
            <p>$message</p>
            <div class='alert alert-info'>
                <p style='margin: 0;'>This is an important announcement from CampusDine.</p>
            </div>
            <p style='margin-top: 30px;'><a href='" . getBaseUrl() . "' class='btn'>Visit CampusDine</a></p>
        ";
        $emailBody = buildEmailTemplate($title, $emailContent);

        // Count sent notifications
        $emailSent = 0;
        $pushSent = 0;

        // Send FCM notifications and emails to relevant users
        foreach ($users as $user) {
            // Send FCM notification if token exists
            if (!empty($user['fcm_token'])) {
                sendFCM($user['fcm_token'], $title, $message);
                $pushSent++;
            }

            // Send email notification
            if (!empty($user['email'])) {
                sendEmailNotification($user['email'], "CampusDine: $title", $emailBody);
                $emailSent++;
            }
        }

        $success = "Announcement sent to " . count($users) . " users! ($emailSent emails, $pushSent push notifications)";
    } catch (PDOException $e) {
        $error = "Error sending notifications: " . $e->getMessage();
    }
}

// Fetch notification history
try {
    $sqlHistory = "SELECT title, message, type, created_at, COUNT(*) as recipient_count, MIN(id) as sample_id 
                   FROM notifications 
                   GROUP BY title, message, type, created_at 
                   ORDER BY created_at DESC 
                   LIMIT 50";
    $stmtHistory = $pdo->query($sqlHistory);
    $history = $stmtHistory->fetchAll();
} catch (PDOException $e) {
    $history = [];
}

include 'includes/header.php';
?>

<style>
    .stats-card {
        background: white;
        border-radius: 16px;
        padding: 16px;
        text-align: left;
        border: 1px solid #f1f5f9;
    }

    .stats-value {
        font-size: 24px;
        font-weight: 800;
        color: #1f2937;
        line-height: 1;
    }

    .stats-label {
        font-size: 11px;
        font-weight: 700;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-top: 8px;
    }

    .form-card {
        background: white;
        border-radius: 16px;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
    }

    .form-input {
        width: 100%;
        padding: 12px 16px;
        border: 2px solid #e5e7eb;
        border-radius: 10px;
        font-size: 15px;
        transition: all 0.2s;
        background: #f9fafb;
    }

    .form-input:focus {
        outline: none;
        border-color: #f97316;
        background: white;
    }

    .form-select {
        width: 100%;
        padding: 12px 16px;
        border: 2px solid #e5e7eb;
        border-radius: 10px;
        font-size: 15px;
        background: #f9fafb;
        cursor: pointer;
    }

    .btn-broadcast {
        background: linear-gradient(135deg, #f97316 0%, #ea580c 100%);
        color: white;
        padding: 14px 28px;
        border-radius: 10px;
        font-weight: 600;
        border: none;
        cursor: pointer;
        width: 100%;
        transition: all 0.2s;
    }

    .btn-broadcast:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 20px rgba(249, 115, 22, 0.3);
    }

    .table-container {
        overflow-x: auto;
    }

    .data-table {
        width: 100%;
        border-collapse: collapse;
    }

    .data-table th {
        text-align: left;
        padding: 16px;
        font-size: 12px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: #6b7280;
        border-bottom: 2px solid #f3f4f6;
    }

    .data-table td {
        padding: 16px;
        border-bottom: 1px solid #f3f4f6;
    }

    .data-table tr:hover td {
        background: #f9fafb;
    }

    .audience-badge {
        display: inline-flex;
        align-items: center;
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
    }

    .audience-all {
        background: #e0e7ff;
        color: #4338ca;
    }

    .audience-vendors {
        background: #dbeafe;
        color: #1e40af;
    }

    .audience-delivery {
        background: #dcfce7;
        color: #166534;
    }

    .audience-students {
        background: #fef3c7;
        color: #92400e;
    }

    .empty-state {
        text-align: center;
        padding: 40px 20px;
    }
</style>

<?php include 'includes/sidebar.php'; ?>

<div class="flex-1 flex flex-col overflow-hidden bg-gray-50">
    <header class="flex justify-between items-center py-4 px-6 bg-white border-b border-gray-200">
        <div class="flex items-center gap-3">
            <div class="p-2 bg-brand-orange bg-opacity-10 rounded-lg">
                <svg class="w-6 h-6 text-brand-orange" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9">
                    </path>
                </svg>
            </div>
            <h2 class="text-2xl font-bold text-gray-800">Notification Center</h2>
        </div>
    </header>

    <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50">
        <div class="container mx-auto px-6 py-8">

            <!-- User Statistics -->
            <div class="grid grid-cols-2 md:grid-cols-4 gap-6 mb-8">
                <div class="stats-card" style="border-left: 4px solid #64748b;">
                    <div class="stats-value"><?= number_format($totalUsers) ?></div>
                    <div class="stats-label">Reach</div>
                </div>
                <div class="stats-card" style="border-left: 4px solid #3b82f6;">
                    <div class="stats-value text-blue-600"><?= number_format($totalVendors) ?></div>
                    <div class="stats-label">Vendors</div>
                </div>
                <div class="stats-card" style="border-left: 4px solid #f59e0b;">
                    <div class="stats-value text-amber-600"><?= number_format($totalDelivery) ?></div>
                    <div class="stats-label">Partners</div>
                </div>
                <div class="stats-card" style="border-left: 4px solid #ed4035;">
                    <div class="stats-value text-red-600"><?= number_format($totalStudents) ?></div>
                    <div class="stats-label">Students</div>
                </div>
            </div>

            <!-- FCM Warning -->
            <?php if (!defined('FCM_SERVER_KEY') || FCM_SERVER_KEY == 'YOUR_FCM_SERVER_KEY_HERE'): ?>
                <div class="mb-6 flex items-center p-4 bg-amber-50 border-l-4 border-amber-400 rounded-r-lg">
                    <svg class="w-5 h-5 text-amber-500 mr-3" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd"
                            d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z"
                            clip-rule="evenodd"></path>
                    </svg>
                    <p class="text-sm text-amber-700">
                        <span class="font-bold">Push Notifications Disabled:</span> Configure FCM Server Key in
                        <a href="settings.php" class="underline font-medium">Settings</a> to enable push notifications.
                    </p>
                </div>
            <?php endif; ?>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <!-- Send Notification Form -->
                <div class="lg:col-span-1">
                    <div class="form-card">
                        <div class="p-6 border-b border-gray-100 bg-gradient-to-r from-orange-50 to-white">
                            <h3 class="text-lg font-bold text-gray-800 flex items-center gap-2">
                                <svg class="w-5 h-5 text-brand-orange" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"></path>
                                </svg>
                                Send Announcement
                            </h3>
                            <p class="text-xs text-gray-500 mt-1">Broadcast to selected user group</p>
                        </div>

                        <div class="p-6">
                            <?php if (isset($success)): ?>
                                <div
                                    class="mb-4 p-4 bg-emerald-50 text-emerald-700 rounded-xl border border-emerald-200 flex items-start gap-3">
                                    <svg class="w-5 h-5 mt-0.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd"
                                            d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                                            clip-rule="evenodd"></path>
                                    </svg>
                                    <span><?= $success ?></span>
                                </div>
                            <?php endif; ?>

                            <?php if (isset($error)): ?>
                                <div
                                    class="mb-4 p-4 bg-rose-50 text-rose-700 rounded-xl border border-rose-200 flex items-start gap-3">
                                    <svg class="w-5 h-5 mt-0.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd"
                                            d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z"
                                            clip-rule="evenodd"></path>
                                    </svg>
                                    <span><?= $error ?></span>
                                </div>
                            <?php endif; ?>

                            <form method="POST" class="space-y-5">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Recipient Group</label>
                                    <select name="audience" required class="form-select">
                                        <option value="all">All Users (<?= $totalUsers ?>)</option>
                                        <option value="vendors">Vendors Only (<?= $totalVendors ?>)</option>
                                        <option value="delivery">Delivery Partners (<?= $totalDelivery ?>)</option>
                                        <option value="students">Students Only (<?= $totalStudents ?>)</option>
                                    </select>
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Announcement
                                        Title</label>
                                    <input type="text" name="title" required class="form-input"
                                        placeholder="e.g., System Maintenance Notice">
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Message</label>
                                    <textarea name="message" rows="5" required class="form-input resize-none"
                                        placeholder="Enter your announcement message..."></textarea>
                                </div>

                                <button type="submit" class="btn-broadcast">
                                    <svg class="w-5 h-5 inline-block mr-2" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z">
                                        </path>
                                    </svg>
                                    Broadcast Announcement
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Broadcast History -->
                <div class="lg:col-span-2">
                    <div class="form-card">
                        <div class="p-6 border-b border-gray-100 flex justify-between items-center">
                            <div>
                                <h3 class="text-lg font-bold text-gray-800 flex items-center gap-2">
                                    <svg class="w-5 h-5 text-gray-500" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                    </svg>
                                    Broadcast History
                                </h3>
                                <p class="text-sm text-gray-500 mt-1">Recent announcements</p>
                            </div>
                            <span class="px-4 py-2 bg-gray-100 rounded-full text-xs font-bold text-gray-600 uppercase">
                                <?= count($history) ?> Records
                            </span>
                        </div>

                        <div class="table-container">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Date & Time</th>
                                        <th>Announcement</th>
                                        <th>Recipients</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($history)): ?>
                                        <tr>
                                            <td colspan="4">
                                                <div class="empty-state">
                                                    <svg class="w-12 h-12 text-gray-300 mx-auto mb-3" fill="none"
                                                        stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            stroke-width="2"
                                                            d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4">
                                                        </path>
                                                    </svg>
                                                    <p class="text-gray-500">No broadcasts recorded yet</p>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($history as $item): ?>
                                            <tr>
                                                <td>
                                                    <div class="text-sm font-medium text-gray-900">
                                                        <?= date('M d, Y', strtotime($item['created_at'])) ?>
                                                    </div>
                                                    <div class="text-xs text-gray-500">
                                                        <?= date('h:i A', strtotime($item['created_at'])) ?>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="font-medium text-gray-900">
                                                        <?= htmlspecialchars($item['title']) ?></div>
                                                    <div class="text-sm text-gray-500 max-w-xs truncate">
                                                        <?= htmlspecialchars($item['message']) ?></div>
                                                </td>
                                                <td>
                                                    <span class="audience-badge audience-all">
                                                        <?= $item['recipient_count'] ?> Users
                                                    </span>
                                                </td>
                                                <td>
                                                    <form action="notification_actions.php" method="POST"
                                                        onsubmit="return confirm('Delete this notification record?');">
                                                        <input type="hidden" name="action" value="delete">
                                                        <input type="hidden" name="id" value="<?= $item['sample_id'] ?>">
                                                        <button type="submit"
                                                            class="p-2 text-gray-400 hover:text-rose-500 hover:bg-rose-50 rounded-lg transition">
                                                            <svg class="w-5 h-5" fill="none" stroke="currentColor"
                                                                viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                                    stroke-width="2"
                                                                    d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16">
                                                                </path>
                                                            </svg>
                                                        </button>
                                                    </form>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<?php include 'includes/footer.php'; ?>