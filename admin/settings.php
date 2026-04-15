<?php
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';
verifyAdmin();

// Simple file-based settings for now to avoid schema changes late
$settingsFile = '../config/settings.json';
$settings = [];

if (file_exists($settingsFile)) {
    $settings = json_decode(file_get_contents($settingsFile), true);
} else {
    // Defaults
    $settings = [
        // Branding
        'app_name' => 'Campus Dine',
        'app_tagline' => 'Your Campus Food Delivery Platform',
        'support_email' => 'support@campusdine.com',
        'support_phone' => '',
        'address' => '',
        'currency' => 'GHS',
        'currency_symbol' => '₵',
        'timezone' => 'Africa/Accra',
        // Platform controls
        'maintenance_mode' => false,
        'orders_open' => true,
        'registration_open' => true,
        'vendor_registration' => true,
        'allow_guest_checkout' => false,
        // Order settings
        'delivery_fee' => 5.00,
        'min_order' => 10.00,
        'max_order' => 500.00,
        'commission_rate' => 10,
        'service_charge' => 0,
        'tax_rate' => 0,
        'free_delivery_above' => 0,
        // Social links
        'facebook_url' => '',
        'twitter_url' => '',
        'instagram_url' => '',
        'whatsapp_number' => '',
        // Email defaults
        'email_enabled' => true,
        'email_host' => 'smtp.gmail.com',
        'email_port' => 587,
        'email_username' => '',
        'email_password' => '',
        'email_from_name' => 'CampusDine',
        'email_from_email' => 'noreply@campusdine.com',
        // SMS settings
        'sms_enabled' => false,
        'sms_provider' => 'twilio',
        'sms_account_sid' => '',
        'sms_auth_token' => '',
        'sms_api_key' => '',
        'sms_from_number' => '',
        'sms_test_number' => '',
        // Push notifications
        'push_enabled' => true,
        'fcm_server_key' => ''
    ];
}

// Email settings from db.php (these are constants, read-only here but show current config)
$currentEmailSettings = [
    'email_enabled' => defined('EMAIL_ENABLED') ? (EMAIL_ENABLED ? 'Enabled' : 'Disabled') : 'Not Set',
    'email_host' => defined('EMAIL_HOST') ? EMAIL_HOST : 'Not Set',
    'email_port' => defined('EMAIL_PORT') ? EMAIL_PORT : 'Not Set',
    'email_username' => defined('EMAIL_USERNAME') ? EMAIL_USERNAME : 'Not Set',
    'email_from_name' => defined('EMAIL_FROM_NAME') ? EMAIL_FROM_NAME : 'Not Set',
    'email_from_email' => defined('EMAIL_FROM_EMAIL') ? EMAIL_FROM_EMAIL : 'Not Set'
];

$activeTab = $_GET['tab'] ?? 'general';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $tab = $_POST['tab'] ?? 'general';

    if ($tab == 'general') {
        // Branding
        $settings['app_name'] = sanitizeInput($_POST['app_name']);
        $settings['app_tagline'] = sanitizeInput($_POST['app_tagline']);
        $settings['support_email'] = sanitizeInput($_POST['support_email']);
        $settings['support_phone'] = sanitizeInput($_POST['support_phone']);
        $settings['address'] = sanitizeInput($_POST['address']);
        $settings['currency'] = sanitizeInput($_POST['currency']);
        $settings['currency_symbol'] = sanitizeInput($_POST['currency_symbol']);
        $settings['timezone'] = sanitizeInput($_POST['timezone']);
        // Platform controls
        $settings['maintenance_mode'] = isset($_POST['maintenance_mode']);
        $settings['orders_open'] = isset($_POST['orders_open']);
        $settings['registration_open'] = isset($_POST['registration_open']);
        $settings['vendor_registration'] = isset($_POST['vendor_registration']);
        $settings['allow_guest_checkout'] = isset($_POST['allow_guest_checkout']);
        // Order settings
        $settings['delivery_fee'] = floatval($_POST['delivery_fee']);
        $settings['min_order'] = floatval($_POST['min_order']);
        $settings['max_order'] = floatval($_POST['max_order']);
        $settings['commission_rate'] = floatval($_POST['commission_rate']);
        $settings['service_charge'] = floatval($_POST['service_charge']);
        $settings['tax_rate'] = floatval($_POST['tax_rate']);
        $settings['free_delivery_above'] = floatval($_POST['free_delivery_above']);
        // Social
        $settings['facebook_url'] = sanitizeInput($_POST['facebook_url']);
        $settings['twitter_url'] = sanitizeInput($_POST['twitter_url']);
        $settings['instagram_url'] = sanitizeInput($_POST['instagram_url']);
        $settings['whatsapp_number'] = sanitizeInput($_POST['whatsapp_number']);
    } elseif ($tab == 'email') {
        $settings['email_enabled'] = isset($_POST['email_enabled']);
        $settings['email_host'] = sanitizeInput($_POST['email_host']);
        $settings['email_port'] = intval($_POST['email_port']);
        $settings['email_username'] = sanitizeInput($_POST['email_username']);
        $settings['email_password'] = $_POST['email_password'];
        $settings['email_from_name'] = sanitizeInput($_POST['email_from_name']);
        $settings['email_from_email'] = sanitizeInput($_POST['email_from_email']);
    } elseif ($tab == 'notifications') {
        $settings['push_enabled'] = isset($_POST['push_enabled']);
        $settings['fcm_server_key'] = sanitizeInput($_POST['fcm_server_key']);
    } elseif ($tab == 'sms') {
        $settings['sms_enabled'] = isset($_POST['sms_enabled']);
        $settings['sms_provider'] = sanitizeInput($_POST['sms_provider'] ?? 'twilio');
        $settings['sms_account_sid'] = sanitizeInput($_POST['sms_account_sid'] ?? '');
        $settings['sms_auth_token'] = $_POST['sms_auth_token'] ?? '';
        $settings['sms_api_key'] = sanitizeInput($_POST['sms_api_key'] ?? '');
        $settings['sms_from_number'] = sanitizeInput($_POST['sms_from_number'] ?? '');
        $settings['sms_test_number'] = sanitizeInput($_POST['sms_test_number'] ?? '');
    }

    file_put_contents($settingsFile, json_encode($settings, JSON_PRETTY_PRINT));
    $success = "Settings saved successfully!";
    $activeTab = $tab;

    // Reload current settings
    $currentEmailSettings = [
        'email_enabled' => $settings['email_enabled'] ? 'Enabled' : 'Disabled',
        'email_host' => $settings['email_host'],
        'email_port' => $settings['email_port'],
        'email_username' => $settings['email_username'],
        'email_from_name' => $settings['email_from_name'],
        'email_from_email' => $settings['email_from_email']
    ];
}

include 'includes/header.php';
?>

<style>
    .settings-tabs {
        display: flex;
        border-bottom: 2px solid #e5e7eb;
        margin-bottom: 24px;
    }

    .settings-tab {
        padding: 12px 24px;
        font-weight: 600;
        color: #6b7280;
        border-bottom: 2px solid transparent;
        margin-bottom: -2px;
        cursor: pointer;
        transition: all 0.2s;
    }

    .settings-tab:hover {
        color: #f97316;
    }

    .settings-tab.active {
        color: #f97316;
        border-bottom-color: #f97316;
    }

    .settings-card {
        background: white;
        border-radius: 16px;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
        overflow: hidden;
    }

    .settings-card-header {
        background: linear-gradient(135deg, #f97316 0%, #ea580c 100%);
        padding: 20px 24px;
        color: white;
    }

    .settings-card-body {
        padding: 24px;
    }

    .form-group {
        margin-bottom: 20px;
    }

    .form-label {
        display: block;
        font-weight: 600;
        color: #374151;
        margin-bottom: 8px;
        font-size: 14px;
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
        box-shadow: 0 0 0 3px rgba(249, 115, 22, 0.1);
    }

    .form-checkbox {
        width: 20px;
        height: 20px;
        border-radius: 6px;
        border: 2px solid #d1d5db;
        cursor: pointer;
    }

    .form-checkbox:checked {
        background: #f97316;
        border-color: #f97316;
    }

    .btn-save {
        background: linear-gradient(135deg, #f97316 0%, #ea580c 100%);
        color: white;
        padding: 14px 28px;
        border-radius: 10px;
        font-weight: 600;
        border: none;
        cursor: pointer;
        transition: all 0.2s;
        font-size: 15px;
    }

    .btn-save:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 20px rgba(249, 115, 22, 0.3);
    }

    .status-badge {
        display: inline-flex;
        align-items: center;
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
    }

    .status-enabled {
        background: #dcfce7;
        color: #166534;
    }

    .status-disabled {
        background: #fee2e2;
        color: #991b1b;
    }

    .help-text {
        font-size: 12px;
        color: #6b7280;
        margin-top: 4px;
    }

    .section-divider {
        height: 1px;
        background: #e5e7eb;
        margin: 24px 0;
    }

    .info-box {
        background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%);
        border: 1px solid #bfdbfe;
        border-radius: 12px;
        padding: 16px;
        margin-bottom: 20px;
    }

    .info-box p {
        color: #1e40af;
        font-size: 14px;
        margin: 0;
    }

    .warning-box {
        background: linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%);
        border: 1px solid #fde68a;
        border-radius: 12px;
        padding: 16px;
        margin-top: 16px;
    }

    .warning-box p {
        color: #92400e;
        font-size: 14px;
        margin: 0;
    }
</style>

<?php include 'includes/sidebar.php'; ?>

<div class="flex-1 flex flex-col overflow-hidden">
    <header class="flex justify-between items-center py-4 px-6 bg-white border-b border-gray-200">
        <div class="flex items-center gap-3">
            <div class="p-2 bg-brand-orange bg-opacity-10 rounded-lg">
                <svg class="w-6 h-6 text-brand-orange" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z">
                    </path>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M15 12a3 3 0 11-6 0 3 3 0 016 0z">
                    </path>
                </svg>
            </div>
            <h2 class="text-2xl font-bold text-gray-800">System Settings</h2>
        </div>
    </header>

    <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50">
        <div class="container mx-auto px-6 py-8">

            <?php if (isset($success)): ?>
                    <div class="mb-6 flex items-center p-4 bg-emerald-50 border-l-4 border-emerald-500 rounded-r-lg">
                        <svg class="w-5 h-5 text-emerald-500 mr-3" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd"
                                d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                                clip-rule="evenodd"></path>
                        </svg>
                        <span class="text-emerald-700 font-medium"><?= $success ?></span>
                    </div>
            <?php endif; ?>

            <!-- Settings Tabs -->
            <div class="settings-tabs">
                <a href="?tab=general" class="settings-tab <?= $activeTab == 'general' ? 'active' : '' ?>">
                    <svg class="w-5 h-5 inline-block mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z">
                        </path>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                    </svg>
                    General
                </a>
                <a href="?tab=email" class="settings-tab <?= $activeTab == 'email' ? 'active' : '' ?>">
                    <svg class="w-5 h-5 inline-block mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z">
                        </path>
                    </svg>
                    Email
                </a>
                <a href="?tab=notifications" class="settings-tab <?= $activeTab == 'notifications' ? 'active' : '' ?>">
                    <svg class="w-5 h-5 inline-block mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9">
                        </path>
                    </svg>
                    Push Notifications
                </a>
                <a href="?tab=sms" class="settings-tab <?= $activeTab == 'sms' ? 'active' : '' ?>">
                    <svg class="w-5 h-5 inline-block mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z">
                        </path>
                    </svg>
                    SMS
                </a>
            </div>

            <!-- General Settings -->
            <?php if ($activeTab == 'general'): ?>
                <form method="POST" class="space-y-6">
                    <input type="hidden" name="tab" value="general">

                    <?php
                    $mmOn = ($settings['maintenance_mode'] ?? false);
                    $ordOn = ($settings['orders_open'] ?? true);
                    $regOn = ($settings['registration_open'] ?? true);
                    $vendOn = ($settings['vendor_registration'] ?? true);
                    $guestOn = ($settings['allow_guest_checkout'] ?? false);
                    ?>

                    <!-- ① Platform Status -->
                    <div class="settings-card">
                        <div class="settings-card-header flex items-center justify-between">
                            <div>
                                <h3 class="text-lg font-bold">Platform Controls</h3>
                                <p class="text-sm text-white text-opacity-80">Live switches for critical system behaviour</p>
                            </div>
                            <div class="flex gap-2">
                                <?php if ($mmOn): ?>
                                        <span class="px-3 py-1 bg-white bg-opacity-20 rounded-full text-xs font-black uppercase tracking-widest">⚠ Maintenance ON</span>
                                <?php endif; ?>
                                <?php if (!$ordOn): ?>
                                        <span class="px-3 py-1 bg-white bg-opacity-20 rounded-full text-xs font-black uppercase tracking-widest">🚫 Orders CLOSED</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="settings-card-body">
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                                <?php
                                $toggles = [
                                    ['maintenance_mode', $mmOn, 'Maintenance Mode', 'Puts the site in read-only mode for users.', '#ef4444'],
                                    ['orders_open', $ordOn, 'Accept Orders', 'Allow customers to place new orders.', '#10b981'],
                                    ['registration_open', $regOn, 'Student Registration', 'Allow new students to create accounts.', '#3b82f6'],
                                    ['vendor_registration', $vendOn, 'Vendor Registration', 'Allow new vendors to apply.', '#8b5cf6'],
                                    ['allow_guest_checkout', $guestOn, 'Guest Checkout', 'Let users order without logging in.', '#f59e0b'],
                                ];
                                foreach ($toggles as [$name, $checked, $label, $help, $color]):
                                    ?>
                                    <label for="toggle_<?= $name ?>" class="relative flex items-start gap-4 p-4 rounded-xl border <?= $checked ? 'border-emerald-200 bg-emerald-50' : 'border-gray-100 bg-gray-50' ?> cursor-pointer hover:border-indigo-200 transition group">
                                        <div class="pt-0.5">
                                            <div class="relative w-10 h-6 flex-shrink-0">
                                                <input type="checkbox" id="toggle_<?= $name ?>" name="<?= $name ?>" class="sr-only peer" <?= $checked ? 'checked' : '' ?>>
                                                <div class="absolute inset-0 rounded-full bg-gray-300 peer-checked:bg-emerald-500 transition"></div>
                                                <div class="absolute top-1 left-1 w-4 h-4 rounded-full bg-white shadow transition peer-checked:translate-x-4"></div>
                                            </div>
                                        </div>
                                        <div>
                                            <p class="text-sm font-black text-gray-900"><?= $label ?></p>
                                            <p class="text-[11px] text-gray-400 font-medium mt-0.5"><?= $help ?></p>
                                        </div>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>

                    <!-- ② Branding & Contact -->
                    <div class="settings-card">
                        <div class="settings-card-header">
                            <h3 class="text-lg font-bold">Branding &amp; Contact</h3>
                            <p class="text-sm text-white text-opacity-80">App identity and support information</p>
                        </div>
                        <div class="settings-card-body">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div class="form-group">
                                    <label class="form-label">App Name</label>
                                    <input type="text" name="app_name" value="<?= htmlspecialchars($settings['app_name'] ?? 'Campus Dine') ?>" class="form-input" placeholder="CampusDine">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">App Tagline</label>
                                    <input type="text" name="app_tagline" value="<?= htmlspecialchars($settings['app_tagline'] ?? '') ?>" class="form-input" placeholder="Your Campus Food Delivery Platform">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Support Email</label>
                                    <input type="email" name="support_email" value="<?= htmlspecialchars($settings['support_email'] ?? '') ?>" class="form-input" placeholder="support@campusdine.com">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Support Phone</label>
                                    <input type="text" name="support_phone" value="<?= htmlspecialchars($settings['support_phone'] ?? '') ?>" class="form-input" placeholder="+233 XX XXX XXXX">
                                </div>
                                <div class="form-group md:col-span-2">
                                    <label class="form-label">Business Address</label>
                                    <input type="text" name="address" value="<?= htmlspecialchars($settings['address'] ?? '') ?>" class="form-input" placeholder="University Road, Accra, Ghana">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ③ Order & Finance Settings -->
                    <div class="settings-card">
                        <div class="settings-card-header">
                            <h3 class="text-lg font-bold">Order &amp; Finance</h3>
                            <p class="text-sm text-white text-opacity-80">Fees, commissions, and order thresholds</p>
                        </div>
                        <div class="settings-card-body">
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                                <div class="form-group">
                                    <label class="form-label">Delivery Fee (<?= htmlspecialchars($settings['currency_symbol'] ?? '₵') ?>)</label>
                                    <input type="number" step="0.01" name="delivery_fee" value="<?= $settings['delivery_fee'] ?? 5.00 ?>" class="form-input" placeholder="5.00">
                                    <p class="help-text">Base delivery fee per order.</p>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Free Delivery Above (<?= htmlspecialchars($settings['currency_symbol'] ?? '₵') ?>)</label>
                                    <input type="number" step="0.01" name="free_delivery_above" value="<?= $settings['free_delivery_above'] ?? 0 ?>" class="form-input" placeholder="0">
                                    <p class="help-text">Set 0 to disable free delivery threshold.</p>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Min Order Amount (<?= htmlspecialchars($settings['currency_symbol'] ?? '₵') ?>)</label>
                                    <input type="number" step="0.01" name="min_order" value="<?= $settings['min_order'] ?? 10.00 ?>" class="form-input" placeholder="10.00">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Max Order Amount (<?= htmlspecialchars($settings['currency_symbol'] ?? '₵') ?>)</label>
                                    <input type="number" step="0.01" name="max_order" value="<?= $settings['max_order'] ?? 500.00 ?>" class="form-input" placeholder="500.00">
                                    <p class="help-text">Set 0 for no maximum limit.</p>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Commission Rate (%)</label>
                                    <input type="number" step="0.1" name="commission_rate" value="<?= $settings['commission_rate'] ?? 10 ?>" class="form-input" placeholder="10">
                                    <p class="help-text">% deducted from vendor payouts.</p>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Service Charge (%)</label>
                                    <input type="number" step="0.1" name="service_charge" value="<?= $settings['service_charge'] ?? 0 ?>" class="form-input" placeholder="0">
                                    <p class="help-text">Extra charge added to customer total.</p>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Tax / VAT Rate (%)</label>
                                    <input type="number" step="0.1" name="tax_rate" value="<?= $settings['tax_rate'] ?? 0 ?>" class="form-input" placeholder="0">
                                    <p class="help-text">Applied to the order subtotal.</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ④ Locale & Currency -->
                    <div class="settings-card">
                        <div class="settings-card-header">
                            <h3 class="text-lg font-bold">Locale &amp; Currency</h3>
                            <p class="text-sm text-white text-opacity-80">Regional formatting preferences</p>
                        </div>
                        <div class="settings-card-body">
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                                <div class="form-group">
                                    <label class="form-label">Currency Code</label>
                                    <input type="text" name="currency" value="<?= htmlspecialchars($settings['currency'] ?? 'GHS') ?>" class="form-input" placeholder="GHS" maxlength="5">
                                    <p class="help-text">ISO 4217 code, e.g. GHS, USD, NGN.</p>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Currency Symbol</label>
                                    <input type="text" name="currency_symbol" value="<?= htmlspecialchars($settings['currency_symbol'] ?? '₵') ?>" class="form-input" placeholder="₵" maxlength="5">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Timezone</label>
                                    <select name="timezone" class="form-input">
                                        <?php
                                        $timezones = ['Africa/Accra', 'Africa/Lagos', 'Africa/Nairobi', 'Africa/Cairo', 'Europe/London', 'America/New_York', 'America/Chicago', 'America/Los_Angeles', 'Asia/Dubai', 'Asia/Kolkata'];
                                        foreach ($timezones as $tz):
                                            ?>
                                                <option value="<?= $tz ?>" <?= ($settings['timezone'] ?? 'Africa/Accra') == $tz ? 'selected' : '' ?>><?= $tz ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ⑤ Social Media -->
                    <div class="settings-card">
                        <div class="settings-card-header">
                            <h3 class="text-lg font-bold">Social Media Links</h3>
                            <p class="text-sm text-white text-opacity-80">Shown in the app footer and contact pages</p>
                        </div>
                        <div class="settings-card-body">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div class="form-group">
                                    <label class="form-label">Facebook URL</label>
                                    <input type="url" name="facebook_url" value="<?= htmlspecialchars($settings['facebook_url'] ?? '') ?>" class="form-input" placeholder="https://facebook.com/campusdine">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Twitter / X URL</label>
                                    <input type="url" name="twitter_url" value="<?= htmlspecialchars($settings['twitter_url'] ?? '') ?>" class="form-input" placeholder="https://twitter.com/campusdine">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Instagram URL</label>
                                    <input type="url" name="instagram_url" value="<?= htmlspecialchars($settings['instagram_url'] ?? '') ?>" class="form-input" placeholder="https://instagram.com/campusdine">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">WhatsApp Number</label>
                                    <input type="text" name="whatsapp_number" value="<?= htmlspecialchars($settings['whatsapp_number'] ?? '') ?>" class="form-input" placeholder="+233XXXXXXXXX">
                                    <p class="help-text">Include country code for click-to-chat links.</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Save -->
                    <div class="flex items-center justify-between bg-white rounded-2xl border border-gray-100 px-6 py-4">
                        <p class="text-xs font-black text-gray-400 uppercase tracking-widest">Saved to <code>config/settings.json</code></p>
                        <button type="submit" class="btn-save flex items-center gap-2">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                            Save All General Settings
                        </button>
                    </div>

                </form>
            <?php endif; ?>

            <!-- Email Settings -->
            <?php if ($activeTab == 'email'): ?>
                    <div class="settings-card">
                        <div class="settings-card-header">
                            <h3 class="text-lg font-bold">Email Settings (SMTP)</h3>
                            <p class="text-sm text-white text-opacity-80">Configure your email server for sending notifications
                            </p>
                        </div>
                        <div class="settings-card-body">

                            <div class="info-box">
                                <p class="font-medium">Current Configuration</p>
                                <div class="mt-2 flex flex-wrap gap-3">
                                    <span
                                        class="status-badge <?= $currentEmailSettings['email_enabled'] == 'Enabled' ? 'status-enabled' : 'status-disabled' ?>">
                                        Email: <?= $currentEmailSettings['email_enabled'] ?>
                                    </span>
                                    <span class="text-sm text-blue-800">Host:
                                        <?= htmlspecialchars($currentEmailSettings['email_host']) ?></span>
                                    <span class="text-sm text-blue-800">Port:
                                        <?= htmlspecialchars($currentEmailSettings['email_port']) ?></span>
                                </div>
                            </div>

                            <form method="POST">
                                <input type="hidden" name="tab" value="email">

                                <div class="form-group flex items-center">
                                    <input type="checkbox" name="email_enabled" id="email_enabled" class="form-checkbox mr-3"
                                        <?= ($settings['email_enabled'] ?? true) ? 'checked' : '' ?>>
                                    <label for="email_enabled" class="text-gray-700 font-medium">
                                        Enable Email Notifications
                                    </label>
                                </div>

                                <div class="section-divider"></div>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                    <div class="form-group">
                                        <label class="form-label">SMTP Host</label>
                                        <input type="text" name="email_host"
                                            value="<?= htmlspecialchars($settings['email_host'] ?? 'smtp.gmail.com') ?>"
                                            class="form-input" placeholder="smtp.gmail.com">
                                        <p class="help-text">e.g., smtp.gmail.com, smtp.mailgun.org</p>
                                    </div>

                                    <div class="form-group">
                                        <label class="form-label">SMTP Port</label>
                                        <input type="number" name="email_port" value="<?= $settings['email_port'] ?? 587 ?>"
                                            class="form-input" placeholder="587">
                                        <p class="help-text">Usually 587 (TLS) or 465 (SSL)</p>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label class="form-label">SMTP Username / Email</label>
                                    <input type="email" name="email_username"
                                        value="<?= htmlspecialchars($settings['email_username'] ?? '') ?>" class="form-input"
                                        placeholder="your-email@gmail.com">
                                </div>

                                <div class="form-group">
                                    <label class="form-label">SMTP Password / App Password</label>
                                    <input type="password" name="email_password"
                                        value="<?= htmlspecialchars($settings['email_password'] ?? '') ?>" class="form-input"
                                        placeholder="••••••••">
                                    <p class="help-text">
                                        For Gmail, use an App Password.
                                        <a href="https://myaccount.google.com/security" target="_blank"
                                            class="text-brand-orange underline">Generate here</a>
                                    </p>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                    <div class="form-group">
                                        <label class="form-label">From Name</label>
                                        <input type="text" name="email_from_name"
                                            value="<?= htmlspecialchars($settings['email_from_name'] ?? 'CampusDine') ?>"
                                            class="form-input" placeholder="CampusDine">
                                    </div>

                                    <div class="form-group">
                                        <label class="form-label">From Email</label>
                                        <input type="email" name="email_from_email"
                                            value="<?= htmlspecialchars($settings['email_from_email'] ?? 'noreply@campusdine.com') ?>"
                                            class="form-input" placeholder="noreply@campusdine.com">
                                    </div>
                                </div>

                                <div class="warning-box">
                                    <p class="font-medium">Production Note:</p>
                                    <p class="mt-1">Settings are saved in <code>config/settings.json</code>. For production,
                                        also update <code>config/db.php</code> constants to ensure persistence.</p>
                                </div>

                                <button type="submit" class="btn-save mt-4">
                                    <svg class="w-5 h-5 inline-block mr-2" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M5 13l4 4L19 7"></path>
                                    </svg>
                                    Save Email Settings
                                </button>
                            </form>
                        </div>
                    </div>
            <?php endif; ?>

            <!-- Push Notifications Settings -->
            <?php if ($activeTab == 'notifications'): ?>
                    <div class="settings-card">
                        <div class="settings-card-header">
                            <h3 class="text-lg font-bold">Push Notifications (FCM)</h3>
                            <p class="text-sm text-white text-opacity-80">Configure Firebase Cloud Messaging for push
                                notifications</p>
                        </div>
                        <div class="settings-card-body">

                            <div class="info-box">
                                <p class="font-medium">Current Status</p>
                                <div class="mt-2">
                                    <span
                                        class="status-badge <?= !empty($settings['fcm_server_key']) && $settings['fcm_server_key'] != 'YOUR_FCM_SERVER_KEY_HERE' ? 'status-enabled' : 'status-disabled' ?>">
                                        Push:
                                        <?= !empty($settings['fcm_server_key']) && $settings['fcm_server_key'] != 'YOUR_FCM_SERVER_KEY_HERE' ? 'Enabled' : 'Disabled' ?>
                                    </span>
                                </div>
                            </div>

                            <form method="POST">
                                <input type="hidden" name="tab" value="notifications">

                                <div class="form-group flex items-center">
                                    <input type="checkbox" name="push_enabled" id="push_enabled" class="form-checkbox mr-3"
                                        <?= ($settings['push_enabled'] ?? true) ? 'checked' : '' ?>>
                                    <label for="push_enabled" class="text-gray-700 font-medium">
                                        Enable Push Notifications
                                    </label>
                                </div>

                                <div class="section-divider"></div>

                                <div class="form-group">
                                    <label class="form-label">FCM Server Key</label>
                                    <input type="text" name="fcm_server_key"
                                        value="<?= htmlspecialchars($settings['fcm_server_key'] ?? '') ?>" class="form-input"
                                        placeholder="Enter your FCM server key">
                                    <p class="help-text">
                                        Get your FCM server key from Firebase Console → Project Settings → Cloud Messaging
                                    </p>
                                </div>

                                <div class="warning-box">
                                    <p class="font-medium">Note:</p>
                                    <p class="mt-1">In-app notifications work even without FCM. Push notifications require a
                                        valid FCM server key.</p>
                                </div>

                                <button type="submit" class="btn-save mt-4">
                                    <svg class="w-5 h-5 inline-block mr-2" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M5 13l4 4L19 7"></path>
                                    </svg>
                                    Save Notification Settings
                                </button>
                            </form>
                        </div>
                    </div>
            <?php endif; ?>

            <!-- SMS Settings -->
            <?php if ($activeTab == 'sms'): ?>
                    <div class="settings-card">
                        <div class="settings-card-header">
                            <h3 class="text-lg font-bold">SMS Settings</h3>
                            <p class="text-sm text-white text-opacity-80">Configure your SMS gateway for order and delivery
                                alerts</p>
                        </div>
                        <div class="settings-card-body">

                            <div class="info-box">
                                <p class="font-medium">Current SMS Status</p>
                                <div class="mt-2 flex flex-wrap gap-3">
                                    <span
                                        class="status-badge <?= ($settings['sms_enabled'] ?? false) ? 'status-enabled' : 'status-disabled' ?>">
                                        SMS:
                                        <?= ($settings['sms_enabled'] ?? false) ? 'Enabled' : 'Disabled' ?>
                                    </span>
                                    <?php if (!empty($settings['sms_provider'])): ?>
                                            <span class="text-sm text-blue-700 font-semibold">
                                                Provider:
                                                <?= ucfirst(htmlspecialchars($settings['sms_provider'])) ?>
                                            </span>
                                    <?php endif; ?>
                                    <?php if (!empty($settings['sms_from_number'])): ?>
                                            <span class="text-sm text-blue-700">
                                                From:
                                                <?= htmlspecialchars($settings['sms_from_number']) ?>
                                            </span>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <form method="POST">
                                <input type="hidden" name="tab" value="sms">

                                <div class="form-group flex items-center">
                                    <input type="checkbox" name="sms_enabled" id="sms_enabled" class="form-checkbox mr-3"
                                        <?= ($settings['sms_enabled'] ?? false) ? 'checked' : '' ?>> <label for="sms_enabled"
                                        class="text-gray-700 font-medium">
                                        Enable SMS Notifications
                                    </label>
                                </div>

                                <div class="section-divider"></div>

                                <div class="form-group">
                                    <label class="form-label">SMS Provider</label>
                                    <select name="sms_provider" class="form-input">
                                        <option value="twilio" <?= ($settings['sms_provider'] ?? 'twilio') == 'twilio' ? 'selected' : '' ?>>Twilio</option>
                                        <option value="nexmo" <?= ($settings['sms_provider'] ?? '') == 'nexmo' ? 'selected' : '' ?>>Vonage (Nexmo)</option>
                                        <option value="termii" <?= ($settings['sms_provider'] ?? '') == 'termii' ? 'selected' : '' ?>>Termii</option>
                                        <option value="hubtel" <?= ($settings['sms_provider'] ?? '') == 'hubtel' ? 'selected' : '' ?>>Hubtel</option>
                                        <option value="generic" <?= ($settings['sms_provider'] ?? '') == 'generic' ? 'selected' : '' ?>>Generic API (Webhook)</option>
                                    </select>
                                    <p class="help-text">Select your SMS sending service provider.</p>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                    <div class="form-group">
                                        <label class="form-label">Account SID / API ID</label>
                                        <input type="text" name="sms_account_sid"
                                            value="<?= htmlspecialchars($settings['sms_account_sid'] ?? '') ?>"
                                            class="form-input" placeholder="e.g. ACxxxxxxxxxxxxxxxx">
                                        <p class="help-text">Twilio: Account SID &bull; Nexmo/Vonage: API Key &bull; Termii: API
                                            Key</p>
                                    </div>

                                    <div class="form-group">
                                        <label class="form-label">Auth Token / API Secret</label>
                                        <input type="password" name="sms_auth_token"
                                            value="<?= htmlspecialchars($settings['sms_auth_token'] ?? '') ?>"
                                            class="form-input" placeholder="••••••••">
                                        <p class="help-text">Twilio: Auth Token &bull; Nexmo/Vonage: API Secret</p>
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                    <div class="form-group">
                                        <label class="form-label">From Phone Number / Sender ID</label>
                                        <input type="text" name="sms_from_number"
                                            value="<?= htmlspecialchars($settings['sms_from_number'] ?? '') ?>"
                                            class="form-input" placeholder="e.g. +233XXXXXXXXX or CampusDine">
                                        <p class="help-text">Your registered number or approved Sender ID.</p>
                                    </div>

                                    <div class="form-group">
                                        <label class="form-label">Generic API Endpoint (optional)</label>
                                        <input type="text" name="sms_api_key"
                                            value="<?= htmlspecialchars($settings['sms_api_key'] ?? '') ?>" class="form-input"
                                            placeholder="https://api.provider.com/send">
                                        <p class="help-text">Only required for Generic/Webhook provider.</p>
                                    </div>
                                </div>

                                <div class="section-divider"></div>

                                <div class="form-group">
                                    <label class="form-label">Test Phone Number (for verification)</label>
                                    <input type="text" name="sms_test_number"
                                        value="<?= htmlspecialchars($settings['sms_test_number'] ?? '') ?>" class="form-input"
                                        placeholder="+233XXXXXXXXX">
                                    <p class="help-text">Optional: Number to send a test SMS to after saving.</p>
                                </div>

                                <div class="warning-box">
                                    <p class="font-medium">Integration Note:</p>
                                    <p class="mt-1">After saving, update <code>includes/functions.php</code> to call
                                        <code>sendSMS()</code> using these stored credentials from
                                        <code>config/settings.json</code>. SMS usage is billed by your provider.
                                    </p>
                                </div>

                                <button type="submit" class="btn-save mt-4">
                                    <svg class="w-5 h-5 inline-block mr-2" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M5 13l4 4L19 7"></path>
                                    </svg>
                                    Save SMS Settings
                                </button>
                            </form>
                        </div>
                    </div>
            <?php endif; ?>

        </div>
    </main>
</div>

<?php include 'includes/footer.php'; ?>