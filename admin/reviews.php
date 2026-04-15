<?php
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';
verifyAdmin();

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['delete_review'])) {
    $review_id = intval($_POST['review_id']);
    $stmt = $pdo->prepare("DELETE FROM reviews WHERE id = :id");
    $stmt->execute([':id' => $review_id]);
    header("Location: reviews.php");
    exit;
}

$sql = "SELECT r.*, u.name as user_name, v.store_name, p.name as product_name
        FROM reviews r 
        JOIN users u ON r.user_id = u.id 
        LEFT JOIN vendors v ON r.vendor_id = v.id 
        LEFT JOIN products p ON r.product_id = p.id 
        ORDER BY r.created_at DESC";

try {
    $stmt = $pdo->query($sql);
    $reviews = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Error fetching reviews: " . $e->getMessage());
}

include 'includes/header.php';
?>

<?php include 'includes/sidebar.php'; ?>

<div class="flex-1 flex flex-col overflow-hidden">
    <header class="flex justify-between items-center py-4 px-6 bg-white border-b-4 border-brand-orange">
        <h2 class="text-2xl font-semibold text-gray-800">Reviews & Moderation</h2>
    </header>

    <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-200">
        <div class="container mx-auto px-6 py-8">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                    <?php if (empty($reviews)): ?>
                        <div class="col-span-full py-20 text-center text-gray-400 font-black uppercase tracking-widest">No
                            customer feedback yet</div>
                    <?php else: ?>
                        <?php foreach ($reviews as $review): ?>
                            <div
                                class="bg-white rounded-2xl p-6 relative border border-gray-100 group shadow-sm hover:shadow-md transition">
                                <div class="flex items-center justify-between mb-4">
                                    <div class="flex items-center gap-2">
                                        <div class="flex text-amber-400 bg-amber-50 px-2 py-1 rounded-lg">
                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                <svg class="w-3.5 h-3.5 <?= $i <= $review['rating'] ? 'fill-current' : 'text-gray-200 fill-current' ?>"
                                                    viewBox="0 0 20 20">
                                                    <path
                                                        d="M10 15l-5.878 3.09 1.123-6.545L.489 6.91l6.572-.955L10 0l2.939 5.955 6.572.955-4.756 4.635 1.123 6.545z">
                                                    </path>
                                                </svg>
                                            <?php endfor; ?>
                                            <span
                                                class="ml-1.5 text-xs font-black text-amber-700"><?= $review['rating'] ?></span>
                                        </div>
                                    </div>
                                    <span class="text-[10px] font-black text-gray-400 uppercase tracking-tighter">
                                        <?= date('M d, Y', strtotime($review['created_at'])) ?>
                                    </span>
                                </div>

                                <blockquote class="text-gray-700 font-medium italic text-sm mb-6 leading-relaxed">
                                    "<?= htmlspecialchars($review['comment']) ?>"
                                </blockquote>

                                <div class="pt-4 border-t border-gray-50 flex flex-col gap-2">
                                    <div class="flex items-center gap-2">
                                        <div
                                            class="w-6 h-6 rounded-full bg-slate-100 flex items-center justify-center text-[10px] font-black text-slate-500">
                                            <?= strtoupper(substr($review['user_name'] ?? 'U', 0, 1)) ?>
                                        </div>
                                        <span
                                            class="text-xs font-black text-gray-900"><?= htmlspecialchars($review['user_name']) ?></span>
                                    </div>
                                    <div class="flex flex-wrap gap-2 mt-1">
                                        <?php if ($review['vendor_id']): ?>
                                            <span
                                                class="text-[9px] font-black uppercase tracking-widest bg-blue-50 text-blue-600 px-2 py-0.5 rounded"><?= htmlspecialchars($review['store_name']) ?></span>
                                        <?php endif; ?>
                                        <?php if ($review['product_id']): ?>
                                            <span
                                                class="text-[9px] font-black uppercase tracking-widest bg-emerald-50 text-emerald-600 px-2 py-0.5 rounded"><?= htmlspecialchars($review['product_name']) ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <form method="POST" class="absolute top-6 right-6 opacity-0 group-hover:opacity-100 transition"
                                    onsubmit="return confirm('Delete this review?');">
                                    <input type="hidden" name="delete_review" value="1">
                                    <input type="hidden" name="review_id" value="<?= $review['id'] ?>">
                                    <button type="submit"
                                        class="w-8 h-8 rounded-lg bg-rose-50 text-rose-500 flex items-center justify-center hover:bg-rose-600 hover:text-white transition">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16">
                                            </path>
                                        </svg>
                                    </button>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>
</div>

<?php include 'includes/footer.php'; ?>