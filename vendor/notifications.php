<?php
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';

// Check if vendor is logged in
if (!isset($_SESSION['vendor_logged_in']) || $_SESSION['vendor_logged_in'] !== true) {
    header("Location: ../login.php");
    exit;
}

$vendor_id = $_SESSION['vendor_id'];

include 'includes/header.php';
include 'includes/sidebar.php';
?>

<?php
// Get notifications for this vendor
$stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 50");
$stmt->execute([$_SESSION['user_id']]);
$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get unread count
$stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
$stmt->execute([$_SESSION['user_id']]);
$unread_count = $stmt->fetchColumn();
?>

<div class="container mx-auto px-6 py-8">
    <div class="mb-8">
        <h1 class="text-3xl font-bold text-gray-900 tracking-tight">Notification Center</h1>
        <p class="text-gray-600 mt-1">Keep track of your orders, reviews, and system alerts.</p>
    </div>
    <?php if ($unread_count > 0 || !empty($notifications)): ?>
        <div class="flex items-center gap-3">
            <?php if ($unread_count > 0): ?>
                <form action="notification_actions.php" method="POST">
                    <input type="hidden" name="action" value="mark_all_read">
                    <button type="submit"
                        class="bg-orange-50 text-orange-600 px-6 py-3 rounded-2xl font-black text-sm hover:bg-orange-600 hover:text-white transition-all transform hover:-translate-y-1 shadow-sm flex items-center gap-2">
                        <i class="fas fa-check-double"></i>
                        Mark All Read
                    </button>
                </form>
            <?php endif; ?>
            <?php if (!empty($notifications)): ?>
                <a href="notification_actions.php?action=clear_all"
                    onclick="return confirm('Deep clean your notification center? This cannot be undone.')"
                    class="bg-gray-50 text-gray-400 px-6 py-3 rounded-2xl font-black text-sm hover:bg-red-50 hover:text-red-500 transition-all border border-transparent hover:border-red-100 flex items-center gap-2">
                    <i class="fas fa-trash-alt text-xs"></i>
                    Clear All
                </a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
    </header>

    <!-- Unread Indicator -->
    <?php if ($unread_count > 0): ?>
        <div
            class="mb-8 p-6 rounded-[2rem] bg-orange-600 shadow-xl shadow-orange-100 flex items-center justify-between text-white overflow-hidden relative group">
            <div
                class="absolute -right-4 -top-8 text-white/10 text-9xl transform -rotate-12 group-hover:scale-110 transition-transform duration-700">
                <i class="fas fa-bell"></i>
            </div>
            <div class="flex items-center gap-5 relative z-10">
                <div
                    class="w-14 h-14 bg-white/20 backdrop-blur-md rounded-2xl flex items-center justify-center text-2xl shadow-inner">
                    <i class="fas fa-bolt"></i>
                </div>
                <div>
                    <h4 class="text-xl font-black leading-tight tracking-tight">You've got mail!</h4>
                    <p class="text-orange-100 font-medium">There are <?php echo $unread_count; ?>
                        message<?php echo $unread_count > 1 ? 's' : ''; ?> waiting for your attention.</p>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Notifications List -->
    <div class="grid grid-cols-1 gap-4 max-w-5xl">
        <?php if (empty($notifications)): ?>
            <div
                class="text-center py-32 bg-white rounded-[3.5rem] border-2 border-dashed border-gray-100 flex flex-col items-center">
                <div class="w-24 h-24 rounded-full bg-gray-50 text-gray-300 flex items-center justify-center text-4xl mb-8">
                    <i class="fas fa-bell-slash"></i>
                </div>
                <h3 class="text-3xl font-black text-gray-800 mb-3 tracking-tight text-center leading-tight">Quiet as a
                    mouse!</h3>
                <p class="text-gray-400 font-medium max-w-xs text-center">Your notification center is clean. We'll let you
                    know when something happens.</p>
            </div>
        <?php else: ?>
            <?php foreach ($notifications as $notification):
                $icon_config = [
                    'order' => ['icon' => 'fa-shopping-basket', 'color' => 'bg-green-50 text-green-600'],
                    'system' => ['icon' => 'fa-cog', 'color' => 'bg-blue-50 text-blue-600'],
                    'promo' => ['icon' => 'fa-gift', 'color' => 'bg-purple-50 text-purple-600'],
                    'delivery' => ['icon' => 'fa-motorcycle', 'color' => 'bg-orange-50 text-orange-600'],
                    'review' => ['icon' => 'fa-star', 'color' => 'bg-yellow-50 text-yellow-600']
                ];
                $conf = $icon_config[$notification['type']] ?? ['icon' => 'fa-bell', 'color' => 'bg-gray-50 text-gray-600'];
                ?>
                <div
                    class="bg-white rounded-3xl shadow-sm border <?php echo $notification['is_read'] ? 'border-gray-50' : 'border-orange-100 bg-orange-50/30'; ?> p-8 hover:shadow-xl transition-all group relative">
                    <div class="flex items-start gap-6">
                        <div
                            class="w-16 h-16 rounded-[1.25rem] <?php echo $conf['color']; ?> flex-shrink-0 flex items-center justify-center text-2xl shadow-sm group-hover:scale-110 transition-transform">
                            <i class="fas <?php echo $conf['icon']; ?>"></i>
                        </div>

                        <div class="flex-grow">
                            <div class="flex flex-col md:flex-row md:items-center justify-between gap-2 mb-2">
                                <h3
                                    class="text-lg font-black text-gray-800 tracking-tight <?php echo !$notification['is_read'] ? 'text-orange-700' : ''; ?>">
                                    <?php echo htmlspecialchars($notification['title']); ?>
                                    <?php if (!$notification['is_read']): ?>
                                        <span class="inline-block w-2 h-2 bg-orange-500 rounded-full ml-2 animate-pulse"></span>
                                    <?php endif; ?>
                                </h3>
                                <span
                                    class="text-xs font-bold text-gray-400 uppercase tracking-widest bg-gray-50 px-3 py-1 rounded-full">
                                    <?php echo date('M d • h:i A', strtotime($notification['created_at'])); ?>
                                </span>
                            </div>
                            <p class="text-gray-500 font-medium leading-relaxed">
                                <?php echo htmlspecialchars($notification['message']); ?>
                            </p>

                            <div class="mt-6 flex items-center justify-between pt-6 border-t border-gray-50 border-dashed">
                                <div class="flex items-center gap-4">
                                    <?php if (!$notification['is_read']): ?>
                                        <form action="notification_actions.php" method="POST">
                                            <input type="hidden" name="action" value="mark_read">
                                            <input type="hidden" name="notification_id" value="<?php echo $notification['id']; ?>">
                                            <button type="submit"
                                                class="text-[10px] font-black uppercase tracking-[0.2em] text-orange-600 hover:text-orange-700 flex items-center gap-2">
                                                <i class="fas fa-check"></i>
                                                Mark as read
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <div
                                            class="text-[10px] font-black uppercase tracking-[0.2em] text-gray-300 flex items-center gap-2">
                                            <i class="fas fa-check-circle"></i>
                                            Read
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <form action="notification_actions.php" method="POST"
                                    class="opacity-0 group-hover:opacity-100 transition-opacity">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="notification_id" value="<?php echo $notification['id']; ?>">
                                    <button type="submit" onclick="return confirm('Remove this notification?')"
                                        class="w-10 h-10 flex items-center justify-center bg-red-50 text-red-400 rounded-xl hover:bg-red-500 hover:text-white transition-all transform hover:rotate-12"
                                        title="Delete Forever">
                                        <i class="fas fa-trash-alt text-sm"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>
<?php include 'includes/footer.php'; ?>