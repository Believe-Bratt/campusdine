<?php
// Get vendor info for sidebar
$vendor_name = 'Vendor';
$vendor_image = null;
if (isset($_SESSION['vendor_id'])) {
    try {
        $stmt = $pdo->prepare("SELECT store_name, image FROM vendors WHERE id = ?");
        $stmt->execute([$_SESSION['vendor_id']]);
        $vendor = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($vendor) {
            $vendor_name = $vendor['store_name'];
            $vendor_image = $vendor['image'];
        }
    } catch (PDOException $e) {
        // Ignore error
    }
}
?>

<div class="flex h-screen bg-gray-100">
    <!-- Sidebar -->
    <div class="hidden md:flex md:flex-shrink-0">
        <div class="flex flex-col w-64 bg-gray-800">
            <div class="flex items-center h-16 px-4 bg-gray-900">
                <a href="dashboard.php" class="flex items-center gap-2">
                    <img src="../assets/img/logo.png" alt="Campus Dine" class="h-8 w-auto">
                    <span class="text-white text-lg font-bold">Campus<span class="text-orange-500">Dine</span></span>
                </a>
            </div>
            <div class="flex flex-col flex-grow overflow-y-auto">
                <nav class="flex-1 px-2 py-4 space-y-1">
                    <a href="dashboard.php"
                        class="flex items-center px-4 py-3 text-gray-300 hover:bg-gray-700 hover:text-white rounded-md transition-colors duration-200 <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'bg-gray-900 text-white' : ''; ?>">
                        <i class="fas fa-tachometer-alt w-5"></i>
                        <span class="ml-3">Dashboard</span>
                    </a>
                    <a href="products.php"
                        class="flex items-center px-4 py-3 text-gray-300 hover:bg-gray-700 hover:text-white rounded-md transition-colors duration-200 <?php echo basename($_SERVER['PHP_SELF']) == 'products.php' || basename($_SERVER['PHP_SELF']) == 'product_add.php' || basename($_SERVER['PHP_SELF']) == 'product_edit.php' ? 'bg-gray-900 text-white' : ''; ?>">
                        <i class="fas fa-utensils w-5"></i>
                        <span class="ml-3">Products</span>
                    </a>
                    <a href="orders.php"
                        class="flex items-center px-4 py-3 text-gray-300 hover:bg-gray-700 hover:text-white rounded-md transition-colors duration-200 <?php echo basename($_SERVER['PHP_SELF']) == 'orders.php' ? 'bg-gray-900 text-white' : ''; ?>">
                        <i class="fas fa-shopping-bag w-5"></i>
                        <span class="ml-3">Orders</span>
                    </a>
                    <a href="profile.php"
                        class="flex items-center px-4 py-3 text-gray-300 hover:bg-gray-700 hover:text-white rounded-md transition-colors duration-200 <?php echo basename($_SERVER['PHP_SELF']) == 'profile.php' ? 'bg-gray-900 text-white' : ''; ?>">
                        <i class="fas fa-user w-5"></i>
                        <span class="ml-3">Profile</span>
                    </a>
                    <a href="reviews.php"
                        class="flex items-center px-4 py-3 text-gray-300 hover:bg-gray-700 hover:text-white rounded-md transition-colors duration-200 <?php echo basename($_SERVER['PHP_SELF']) == 'reviews.php' ? 'bg-gray-900 text-white' : ''; ?>">
                        <i class="fas fa-star w-5"></i>
                        <span class="ml-3">Reviews</span>
                    </a>
                </nav>
            </div>
            <div class="flex-shrink-0 flex border-t border-gray-700 p-4">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <?php if ($vendor_image): ?>
                            <img class="h-10 w-10 rounded-full object-cover"
                                src="../<?php echo htmlspecialchars($vendor_image); ?>"
                                alt="<?php echo htmlspecialchars($vendor_name); ?>">
                        <?php else: ?>
                            <div class="h-10 w-10 rounded-full bg-gray-600 flex items-center justify-center">
                                <i class="fas fa-store text-white"></i>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="ml-3">
                        <p class="text-sm font-medium text-white"><?php echo htmlspecialchars($vendor_name); ?></p>
                        <a href="../logout.php" class="text-xs text-gray-400 hover:text-white">Logout</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Mobile menu button -->
    <div class="md:hidden fixed top-0 left-0 right-0 z-50 bg-gray-800 px-4 py-3 flex items-center justify-between">
        <a href="dashboard.php" class="flex items-center gap-2">
            <img src="../assets/img/logo.png" alt="Campus Dine" class="h-8 w-auto">
            <span class="text-white text-lg font-bold">Campus<span class="text-orange-500">Dine</span></span>
        </a>
        <button onclick="document.getElementById('mobileSidebar').classList.toggle('hidden')" class="text-white">
            <i class="fas fa-bars text-xl"></i>
        </button>
    </div>

    <!-- Mobile Sidebar -->
    <div id="mobileSidebar" class="hidden fixed inset-0 z-40 md:hidden">
        <div class="fixed inset-0 bg-gray-600 bg-opacity-75"
            onclick="document.getElementById('mobileSidebar').classList.add('hidden')"></div>
        <div class="relative flex-1 flex flex-col max-w-xs w-full bg-gray-800">
            <div class="absolute top-0 right-0 -mr-12 pt-2">
                <button onclick="document.getElementById('mobileSidebar').classList.add('hidden')"
                    class="ml-1 flex items-center justify-center h-10 w-10 rounded-full focus:outline-none focus:ring-2 focus:ring-inset focus:ring-white">
                    <i class="fas fa-times text-white"></i>
                </button>
            </div>
            <div class="flex-1 h-0 pt-5 pb-4 overflow-y-auto">
                <div class="flex-shrink-0 flex items-center px-4">
                    <img src="../assets/img/logo.png" alt="Campus Dine" class="h-8 w-auto">
                    <span class="text-white text-lg font-bold ml-2">Campus<span
                            class="text-orange-500">Dine</span></span>
                </div>
                <nav class="mt-5 px-2 space-y-1">
                    <a href="dashboard.php"
                        class="flex items-center px-4 py-3 text-gray-300 hover:bg-gray-700 hover:text-white rounded-md <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'bg-gray-900 text-white' : ''; ?>">
                        <i class="fas fa-tachometer-alt w-5"></i>
                        <span class="ml-3">Dashboard</span>
                    </a>
                    <a href="products.php"
                        class="flex items-center px-4 py-3 text-gray-300 hover:bg-gray-700 hover:text-white rounded-md <?php echo basename($_SERVER['PHP_SELF']) == 'products.php' || basename($_SERVER['PHP_SELF']) == 'product_add.php' || basename($_SERVER['PHP_SELF']) == 'product_edit.php' ? 'bg-gray-900 text-white' : ''; ?>">
                        <i class="fas fa-utensils w-5"></i>
                        <span class="ml-3">Products</span>
                    </a>
                    <a href="orders.php"
                        class="flex items-center px-4 py-3 text-gray-300 hover:bg-gray-700 hover:text-white rounded-md <?php echo basename($_SERVER['PHP_SELF']) == 'orders.php' ? 'bg-gray-900 text-white' : ''; ?>">
                        <i class="fas fa-shopping-bag w-5"></i>
                        <span class="ml-3">Orders</span>
                    </a>
                    <a href="profile.php"
                        class="flex items-center px-4 py-3 text-gray-300 hover:bg-gray-700 hover:text-white rounded-md <?php echo basename($_SERVER['PHP_SELF']) == 'profile.php' ? 'bg-gray-900 text-white' : ''; ?>">
                        <i class="fas fa-user w-5"></i>
                        <span class="ml-3">Profile</span>
                    </a>
                    <a href="reviews.php"
                        class="flex items-center px-4 py-3 text-gray-300 hover:bg-gray-700 hover:text-white rounded-md <?php echo basename($_SERVER['PHP_SELF']) == 'reviews.php' ? 'bg-gray-900 text-white' : ''; ?>">
                        <i class="fas fa-star w-5"></i>
                        <span class="ml-3">Reviews</span>
                    </a>
                </nav>
            </div>
            <div class="flex-shrink-0 flex border-t border-gray-700 p-4">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <?php if ($vendor_image): ?>
                            <img class="h-10 w-10 rounded-full object-cover"
                                src="../<?php echo htmlspecialchars($vendor_image); ?>"
                                alt="<?php echo htmlspecialchars($vendor_name); ?>">
                        <?php else: ?>
                            <div class="h-10 w-10 rounded-full bg-gray-600 flex items-center justify-center">
                                <i class="fas fa-store text-white"></i>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="ml-3">
                        <p class="text-sm font-medium text-white"><?php echo htmlspecialchars($vendor_name); ?></p>
                        <a href="../logout.php" class="text-xs text-gray-400 hover:text-white">Logout</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Main content container -->
    <div class="flex flex-col flex-1 overflow-hidden">
        <!-- Top header -->
        <header class="relative z-10 flex-shrink-0 flex h-16 bg-white shadow-sm border-b border-gray-100">
            <button onclick="document.getElementById('mobileSidebar').classList.remove('hidden')"
                class="px-4 border-r border-gray-200 text-gray-500 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-orange-500 md:hidden">
                <i class="fas fa-bars"></i>
            </button>
            <div class="flex-1 px-8 flex justify-between items-center">
                <div class="flex-1 flex">
                    <h2 class="text-xl font-bold text-gray-800">
                        <?php
                        $page_names = [
                            'dashboard.php' => 'Dashboard',
                            'products.php' => 'Products',
                            'product_add.php' => 'Add Product',
                            'product_edit.php' => 'Edit Product',
                            'orders.php' => 'Orders',
                            'profile.php' => 'Profile',
                            'notifications.php' => 'Notifications',
                            'earnings.php' => 'Earnings',
                            'reviews.php' => 'Reviews'
                        ];
                        echo $page_names[basename($_SERVER['PHP_SELF'])] ?? 'Vendor Panel';
                        ?>
                    </h2>
                </div>
                <div class="flex items-center gap-4">
                    <a href="notifications.php"
                        class="p-2 text-gray-400 hover:text-orange-600 transition-colors relative">
                        <i class="fas fa-bell text-xl"></i>
                        <?php
                        // Get unread count
                        if (isset($_SESSION['user_id'])) {
                            $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
                            $stmt->execute([$_SESSION['user_id']]);
                            $unread = $stmt->fetchColumn();
                            if ($unread > 0) {
                                echo '<span class="absolute top-0 right-0 block h-2.5 w-2.5 rounded-full bg-red-500 ring-2 ring-white"></span>';
                            }
                        }
                        ?>
                    </a>
                    <div class="h-8 w-px bg-gray-200 mx-2"></div>
                    <a href="../logout.php"
                        class="flex items-center gap-2 text-sm font-semibold text-gray-700 hover:text-orange-600 transition-colors">
                        <i class="fas fa-sign-out-alt"></i>
                        <span>Logout</span>
                    </a>
                </div>
            </div>
        </header>

        <!-- Dynamic content area -->
        <main class="flex-1 relative overflow-y-auto focus:outline-none bg-gray-50">