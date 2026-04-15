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

// Handle product actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $product_id = intval($_POST['product_id'] ?? 0);

    if ($action === 'toggle_availability' && $product_id) {
        try {
            $stmt = $pdo->prepare("UPDATE products SET is_available = NOT is_available WHERE id = ? AND vendor_id = ?");
            $stmt->execute([$product_id, $vendor_id]);
            $success = "Product availability updated!";
        } catch (PDOException $e) {
            $error = "Error updating product: " . $e->getMessage();
        }
    } elseif ($action === 'delete' && $product_id) {
        try {
            // Get product image to delete
            $stmt = $pdo->prepare("SELECT image FROM products WHERE id = ? AND vendor_id = ?");
            $stmt->execute([$product_id, $vendor_id]);
            $product = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($product && $product['image'] && file_exists('../' . $product['image'])) {
                unlink('../' . $product['image']);
            }

            $stmt = $pdo->prepare("DELETE FROM products WHERE id = ? AND vendor_id = ?");
            $stmt->execute([$product_id, $vendor_id]);
            $success = "Product deleted successfully!";
        } catch (PDOException $e) {
            $error = "Error deleting product: " . $e->getMessage();
        }
    }
}

// Get products
try {
    $stmt = $pdo->prepare("SELECT p.*, c.name as category_name 
                           FROM products p 
                           LEFT JOIN categories c ON p.category_id = c.id 
                           WHERE p.vendor_id = ? 
                           ORDER BY p.created_at DESC");
    $stmt->execute([$vendor_id]);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get categories for add form
    $stmt = $pdo->prepare("SELECT * FROM categories WHERE vendor_id = ? ORDER BY name");
    $stmt->execute([$vendor_id]);
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $error = "Error loading products: " . $e->getMessage();
    $products = [];
    $categories = [];
}

include 'includes/header.php';
include 'includes/sidebar.php';
?>

<div class="container mx-auto px-6 py-8">
    <div class="flex flex-col md:flex-row justify-between md:items-center gap-6 mb-8">
        <div>
            <h1 class="text-3xl font-bold text-gray-900 tracking-tight">Product Menu</h1>
            <p class="text-gray-600 mt-1">Manage your store's offerings and availability.</p>
        </div>
        <a href="product_add.php"
            class="inline-flex items-center gap-2 bg-orange-600 hover:bg-orange-700 text-white font-bold py-3 px-6 rounded-2xl shadow-lg shadow-orange-200 transition-all transform active:scale-95">
            <i class="fas fa-plus"></i>
            Add New Product
        </a>
    </div>
    <?php if ($error): ?>
        <div class="mb-6 p-4 bg-rose-50 text-rose-700 text-sm rounded-xl border border-rose-100 flex items-center gap-2">
            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd"
                    d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z"
                    clip-rule="evenodd"></path>
            </svg>
            <?= $error ?>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="mb-6 p-4 bg-green-50 text-green-700 text-sm rounded-xl border border-green-100 flex items-center gap-2">
            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd"
                    d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                    clip-rule="evenodd"></path>
            </svg>
            <?= $success ?>
        </div>
    <?php endif; ?>

    <!-- Products Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        <?php if (empty($products)): ?>
            <div class="col-span-full bg-white rounded-2xl shadow-sm border border-gray-100 p-12 text-center">
                <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-utensils text-2xl text-gray-400"></i>
                </div>
                <h3 class="text-lg font-semibold text-gray-900 mb-2">No products yet</h3>
                <p class="text-gray-600 mb-4">Start by adding your first product to the menu.</p>
                <a href="product_add.php"
                    class="inline-flex items-center gap-2 bg-brand-orange text-white px-6 py-3 rounded-xl font-semibold hover:bg-orange-600 transition">
                    <i class="fas fa-plus"></i>
                    Add Your First Product
                </a>
            </div>
        <?php else: ?>
            <?php foreach ($products as $product): ?>
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                    <div class="relative">
                        <?php if ($product['image']): ?>
                            <img src="../<?= htmlspecialchars($product['image']) ?>" alt="<?= htmlspecialchars($product['name']) ?>"
                                class="w-full h-48 object-cover">
                        <?php else: ?>
                            <div class="w-full h-48 bg-gray-100 flex items-center justify-center">
                                <i class="fas fa-utensils text-4xl text-gray-400"></i>
                            </div>
                        <?php endif; ?>
                        <div class="absolute top-3 right-3">
                            <span
                                class="px-3 py-1 rounded-full text-xs font-semibold <?= $product['is_available'] ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' ?>">
                                <?= $product['is_available'] ? 'Available' : 'Unavailable' ?>
                            </span>
                        </div>
                    </div>
                    <div class="p-5">
                        <div class="flex items-start justify-between mb-2">
                            <h3 class="text-lg font-bold text-gray-900"><?= htmlspecialchars($product['name']) ?></h3>
                            <span class="text-lg font-bold text-orange-600">₵<?= number_format($product['price'], 2) ?></span>
                        </div>
                        <?php if ($product['category_name']): ?>
                            <p class="text-sm text-gray-500 mb-2">
                                <i class="fas fa-tag mr-1"></i>
                                <?= htmlspecialchars($product['category_name']) ?>
                            </p>
                        <?php endif; ?>
                        <?php if ($product['description']): ?>
                            <p class="text-sm text-gray-600 mb-4 line-clamp-2"><?= htmlspecialchars($product['description']) ?></p>
                        <?php endif; ?>
                        <div class="flex items-center gap-2">
                            <form method="POST" class="flex-1">
                                <input type="hidden" name="action" value="toggle_availability">
                                <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                                <button type="submit"
                                    class="w-full px-4 py-2 rounded-lg text-sm font-semibold <?= $product['is_available'] ? 'bg-yellow-100 text-yellow-700 hover:bg-yellow-200' : 'bg-green-100 text-green-700 hover:bg-green-200' ?> transition">
                                    <?= $product['is_available'] ? 'Mark Unavailable' : 'Mark Available' ?>
                                </button>
                            </form>
                            <a href="product_edit.php?id=<?= $product['id'] ?>"
                                class="px-4 py-2 rounded-lg text-sm font-semibold bg-blue-100 text-blue-700 hover:bg-blue-200 transition">
                                <i class="fas fa-edit"></i>
                            </a>
                            <form method="POST" onsubmit="return confirm('Delete this product?');">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                                <button type="submit"
                                    class="px-4 py-2 rounded-lg text-sm font-semibold bg-red-100 text-red-700 hover:bg-red-200 transition">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>
</div>

<?php include 'includes/footer.php'; ?>