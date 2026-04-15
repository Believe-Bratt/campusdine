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
$error = null;
$success = null;

// Get vendor info
try {
    $stmt = $pdo->prepare("SELECT v.*, u.name as owner_name, u.email as owner_email, u.phone as owner_phone, u.image
                           FROM vendors v
                           JOIN users u ON v.user_id = u.id
                           WHERE v.id = ?");
    $stmt->execute([$vendor_id]);
    $vendor = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = "Error loading vendor profile: " . $e->getMessage();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $store_name = sanitizeInput($_POST['store_name'] ?? '');
    $description = sanitizeInput($_POST['description'] ?? '');
    $address = sanitizeInput($_POST['address'] ?? '');
    $min_order_amount = floatval($_POST['min_order_amount'] ?? 0);
    $is_open = isset($_POST['is_open']) ? 1 : 0;

    // Handle image upload
    $image_path = $vendor['image'] ?? null;
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $filename = $_FILES['image']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        if (in_array($ext, $allowed)) {
            $newName = uniqid('vendor_') . '.' . $ext;
            $uploadPath = '../assets/img/vendors/';

            if (!is_dir($uploadPath)) {
                mkdir($uploadPath, 0777, true);
            }

            if (move_uploaded_file($_FILES['image']['tmp_name'], $uploadPath . $newName)) {
                // Delete old image if exists
                if ($image_path && file_exists('../' . $image_path)) {
                    unlink('../' . $image_path);
                }
                $image_path = 'assets/img/vendors/' . $newName;
            } else {
                $error = "Failed to upload image.";
            }
        } else {
            $error = "Invalid file type. Only JPG, PNG, and GIF allowed.";
        }
    }

    if (!$error) {
        try {
            $stmt = $pdo->prepare("UPDATE vendors SET store_name = ?, description = ?, address = ?, min_order_amount = ?, is_open = ? WHERE id = ?");
            $stmt->execute([$store_name, $description, $address, $min_order_amount, $is_open, $vendor_id]);

            // Update user info if provided
            $owner_name = sanitizeInput($_POST['owner_name'] ?? '');
            $owner_phone = sanitizeInput($_POST['owner_phone'] ?? '');

            if ($owner_name || $owner_phone || $image_path) {
                $stmt = $pdo->prepare("UPDATE users SET name = ?, phone = ?, image = ? WHERE id = (SELECT user_id FROM vendors WHERE id = ?)");
                $stmt->execute([
                    $owner_name ?: $vendor['owner_name'],
                    $owner_phone ?: $vendor['owner_phone'],
                    $image_path,
                    $vendor_id
                ]);
            }

            $success = "Profile updated successfully!";

            // Refresh vendor data
            $stmt = $pdo->prepare("SELECT v.*, u.name as owner_name, u.email as owner_email, u.phone as owner_phone, u.image
                                   FROM vendors v
                                   JOIN users u ON v.user_id = u.id
                                   WHERE v.id = ?");
            $stmt->execute([$vendor_id]);
            $vendor = $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $error = "Error updating profile: " . $e->getMessage();
        }
    }
}

include 'includes/header.php';
include 'includes/sidebar.php';
?>

<div class="container mx-auto px-6 py-8">
    <div class="max-w-4xl mx-auto">
        <div class="flex items-center gap-4 mb-8">
            <a href="dashboard.php"
                class="p-2 bg-white rounded-xl shadow-sm border border-gray-100 text-gray-400 hover:text-orange-600 transition-all">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                </svg>
            </a>
            <div>
                <h1 class="text-3xl font-bold text-gray-900 tracking-tight">Store Profile</h1>
                <p class="text-gray-600 mt-1">Update your store details and owner information.</p>
            </div>
        </div>
        <?php if ($error): ?>
            <div
                class="mb-6 p-4 bg-rose-50 text-rose-700 text-sm rounded-xl border border-rose-100 flex items-center gap-2">
                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd"
                        d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z"
                        clip-rule="evenodd"></path>
                </svg>
                <?= $error ?>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div
                class="mb-6 p-4 bg-green-50 text-green-700 text-sm rounded-xl border border-green-100 flex items-center gap-2">
                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd"
                        d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                        clip-rule="evenodd"></path>
                </svg>
                <?= $success ?>
            </div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data" class="space-y-6">
            <!-- Store Image -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                <h2 class="text-xl font-bold text-gray-900 mb-4">
                    <i class="fas fa-image text-orange-600 mr-2"></i>Store Image
                </h2>
                <div class="flex items-start gap-6">
                    <div class="flex-shrink-0">
                        <?php if (!empty($vendor['image'])): ?>
                            <img src="../<?= htmlspecialchars($vendor['image']) ?>" alt="Store Image"
                                class="w-32 h-32 object-cover rounded-xl shadow-sm border border-gray-100">
                        <?php else: ?>
                            <div class="w-32 h-32 bg-gray-100 rounded-xl flex items-center justify-center">
                                <i class="fas fa-store text-4xl text-gray-400"></i>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="flex-1">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Upload Store Image</label>
                        <input type="file" name="image" accept="image/*"
                            class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-orange-50 file:text-orange-600 hover:file:bg-orange-100 cursor-pointer">
                        <p class="text-xs text-gray-500 mt-2">Recommended size: 800x600px (JPG, PNG, GIF)</p>
                    </div>
                </div>
            </div>

            <!-- Store Information -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                <h2 class="text-xl font-bold text-gray-900 mb-4">
                    <i class="fas fa-store text-orange-600 mr-2"></i>Store Information
                </h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Store Name *</label>
                        <input type="text" name="store_name" value="<?= htmlspecialchars($vendor['store_name']) ?>"
                            required
                            class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Minimum Order Amount (₵)</label>
                        <input type="number" name="min_order_amount"
                            value="<?= htmlspecialchars($vendor['min_order_amount']) ?>" step="0.01" min="0"
                            class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent">
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Store Address *</label>
                        <textarea name="address" rows="2" required
                            class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent"><?= htmlspecialchars($vendor['address'] ?? '') ?></textarea>
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Store Description</label>
                        <textarea name="description" rows="3"
                            class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent"><?= htmlspecialchars($vendor['description'] ?? '') ?></textarea>
                    </div>
                    <div class="md:col-span-2">
                        <label class="flex items-center gap-3 cursor-pointer">
                            <input type="checkbox" name="is_open" value="1" <?= $vendor['is_open'] ? 'checked' : '' ?>
                                class="w-5 h-5 text-orange-600 border-gray-300 rounded focus:ring-orange-500">
                            <span class="text-sm font-medium text-gray-700">Store is currently open for orders</span>
                        </label>
                    </div>
                </div>
            </div>

            <!-- Owner Information -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                <h2 class="text-xl font-bold text-gray-900 mb-4">
                    <i class="fas fa-user text-orange-600 mr-2"></i>Owner Information
                </h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Owner Name</label>
                        <input type="text" name="owner_name" value="<?= htmlspecialchars($vendor['owner_name']) ?>"
                            class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Owner Phone</label>
                        <input type="text" name="owner_phone" value="<?= htmlspecialchars($vendor['owner_phone']) ?>"
                            class="w-full px-4 py-3 border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-transparent">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Owner Email</label>
                        <input type="email" value="<?= htmlspecialchars($vendor['owner_email']) ?>" disabled
                            class="w-full px-4 py-3 border border-gray-200 rounded-xl bg-gray-50 text-gray-500">
                        <p class="text-xs text-gray-500 mt-1">Email cannot be changed</p>
                    </div>
                </div>
            </div>

            <!-- Submit Button -->
            <div class="flex justify-end gap-3">
                <a href="dashboard.php"
                    class="px-6 py-3 text-sm font-bold text-gray-500 hover:text-gray-700 transition-all">Cancel</a>
                <button type="submit"
                    class="bg-brand-orange hover:bg-orange-600 text-white font-bold py-3 px-10 rounded-xl shadow-lg shadow-brand-orange/20 transition-all transform active:scale-95 flex items-center gap-2">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                    </svg>
                    Save Changes
                </button>
            </div>
        </form>
    </div>
</div>
</div>

<?php include 'includes/footer.php'; ?>