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

<div class="container mx-auto px-6 py-8">
    <div class="flex flex-col md:flex-row justify-between md:items-center gap-6 mb-8">
        <div>
            <h1 class="text-3xl font-bold text-gray-900 tracking-tight">Customer Feedback</h1>
            <p class="text-gray-600 mt-1">Understand your customers better through their honest reviews.</p>
        </div>
        <div class="flex gap-2">
            <select id="ratingFilter" onchange="filterReviews()" class="px-4 py-2 bg-white border border-gray-200 rounded-xl text-sm font-medium text-gray-700 focus:outline-none focus:ring-2 focus:ring-orange-500">
                <option value="all">All Ratings</option>
                <option value="5">5 Stars</option>
                <option value="4">4 Stars</option>
                <option value="3">3 Stars</option>
                <option value="2">2 Stars</option>
                <option value="1">1 Star</option>
            </select>
            <select id="sortOrder" onchange="sortReviews()" class="px-4 py-2 bg-white border border-gray-200 rounded-xl text-sm font-medium text-gray-700 focus:outline-none focus:ring-2 focus:ring-orange-500">
                <option value="newest">Newest First</option>
                <option value="oldest">Oldest First</option>
                <option value="highest">Highest Rating</option>
                <option value="lowest">Lowest Rating</option>
            </select>
        </div>
    </div>
        <?php
        try {
            $stmt_avg = $pdo->prepare("SELECT AVG(rating), COUNT(*) FROM reviews WHERE vendor_id = ?");
            $stmt_avg->execute([$vendor_id]);
            $stats = $stmt_avg->fetch(PDO::FETCH_NUM);
            $avg_rating = round($stats[0], 1) ?: 0;
            $total_reviews = $stats[1];
        } catch (PDOException $e) {
            $avg_rating = 0;
            $total_reviews = 0;
        }
        ?>
        <div class="flex items-center gap-4 bg-white px-8 py-4 rounded-[2rem] shadow-sm border border-gray-100">
            <div class="text-center">
                <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1">Avg Rating</p>
                <div class="flex items-center gap-2">
                    <span class="text-3xl font-black text-gray-900"><?php echo $avg_rating; ?></span>
                    <i class="fas fa-star text-yellow-400"></i>
                </div>
            </div>
            <div class="w-px h-10 bg-gray-100 mx-2"></div>
            <div class="text-center">
                <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1">Total reviews</p>
                <p class="text-3xl font-black text-gray-900"><?php echo $total_reviews; ?></p>
            </div>
            <?php if ($total_reviews > 0): ?>
                <div class="w-px h-10 bg-gray-100 mx-2"></div>
                <div class="flex gap-1">
                    <?php
                    try {
                        $stmt_dist = $pdo->prepare("SELECT rating, COUNT(*) as count FROM reviews WHERE vendor_id = ? GROUP BY rating ORDER BY rating DESC");
                        $stmt_dist->execute([$vendor_id]);
                        $distribution = $stmt_dist->fetchAll(PDO::FETCH_KEY_PAIR);
                        for ($i = 5; $i >= 1; $i--):
                            $count = $distribution[$i] ?? 0;
                            $percentage = $total_reviews > 0 ? round(($count / $total_reviews) * 100) : 0;
                    ?>
                        <div class="flex flex-col items-center" title="<?php echo $count; ?> review<?php echo $count != 1 ? 's' : ''; ?>">
                            <span class="text-xs font-bold text-gray-600"><?php echo $i; ?></span>
                            <div class="w-6 h-2 bg-gray-100 rounded-full overflow-hidden">
                                <div class="h-full bg-yellow-400 rounded-full" style="width: <?php echo $percentage; ?>%"></div>
                            </div>
                        </div>
                    <?php endfor; } catch (PDOException $e) {} ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-8">
            <?php
            try {
                $stmt = $pdo->prepare("SELECT r.*, u.name as customer_name, u.image as customer_image FROM reviews r JOIN users u ON r.user_id = u.id WHERE r.vendor_id = ? ORDER BY r.created_at DESC");
                $stmt->execute([$vendor_id]);
                $reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);
            } catch (PDOException $e) {
                $reviews = [];
            }

            foreach ($reviews as $rev):
                ?>
                <div data-rating="<?php echo $rev['rating']; ?>" data-date="<?php echo $rev['created_at']; ?>"
                    class="review-card bg-white rounded-[2.5rem] p-10 shadow-sm border border-gray-100 hover:shadow-2xl transition-all duration-500 group relative overflow-hidden">
                    <!-- Quote Icon Decoration -->
                    <div
                        class="absolute -right-2 -top-2 text-gray-50 text-8xl opacity-50 group-hover:text-orange-50 group-hover:scale-110 transition-all duration-700 pointer-events-none">
                        <i class="fas fa-quote-right"></i>
                    </div>

                    <div class="relative z-10">
                        <div class="flex items-center gap-4 mb-8">
                            <div
                                class="w-16 h-16 rounded-[1.25rem] bg-gray-50 flex items-center justify-center overflow-hidden border-2 border-white shadow-sm group-hover:border-orange-100 transition-colors">
                                <?php if (!empty($rev['customer_image'])): ?>
                                    <img src="../<?php echo htmlspecialchars($rev['customer_image']); ?>" class="w-full h-full object-cover">
                                <?php else: ?>
                                    <div
                                        class="w-full h-full bg-gradient-to-br from-gray-100 to-gray-200 flex items-center justify-center text-gray-400 text-xl font-black italic">
                                        <?php echo strtoupper(substr($rev['customer_name'], 0, 1)); ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div>
                                <h5
                                    class="text-lg font-black text-gray-800 tracking-tight group-hover:text-orange-600 transition-colors">
                                    <?php echo htmlspecialchars($rev['customer_name']); ?>
                                </h5>
                                <?php if (!empty($rev['order_id'])): ?>
                                    <p class="text-xs text-gray-400 mt-1">Order #<?php echo htmlspecialchars($rev['order_id']); ?></p>
                                <?php endif; ?>
                                <div class="flex gap-1 mt-1">
                                    <?php for ($i = 0; $i < 5; $i++): ?>
                                        <i
                                            class="fas fa-star text-sm <?php echo $i < $rev['rating'] ? 'text-yellow-400' : 'text-gray-100'; ?>"></i>
                                    <?php endfor; ?>
                                </div>
                            </div>
                        </div>

                        <div class="mb-8">
                            <p class="text-gray-600 text-lg font-medium leading-relaxed italic">
                                "<?php echo htmlspecialchars($rev['comment']); ?>"
                            </p>
                        </div>

                        <div class="flex items-center justify-between pt-6 border-t border-gray-50">
                            <span
                                class="text-[10px] font-black text-gray-400 uppercase tracking-widest flex items-center gap-2">
                                <i class="fas fa-calendar-alt text-gray-200"></i>
                                <?php echo date('M d, Y', strtotime($rev['created_at'])); ?>
                            </span>
                            <div class="flex gap-2">
                                <a href="mailto:?subject=Re: Your Review&body=Hi <?php echo urlencode($rev['customer_name']); ?>,%0D%0A%0D%0AThank you for your feedback!"
                                    class="w-8 h-8 rounded-lg bg-gray-50 text-gray-400 hover:bg-orange-50 hover:text-orange-600 transition-all flex items-center justify-center text-xs"
                                    title="Reply to customer">
                                    <i class="fas fa-reply"></i>
                                </a>
                                <button
                                    class="w-8 h-8 rounded-lg bg-gray-50 text-gray-400 hover:bg-red-50 hover:text-red-500 transition-all flex items-center justify-center text-xs"
                                    title="Report review">
                                    <i class="fas fa-flag"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>

            <?php if (empty($reviews)): ?>
                <div
                    class="col-span-full text-center py-32 bg-white rounded-[3.5rem] border-2 border-dashed border-gray-100 flex flex-col items-center">
                    <div
                        class="w-24 h-24 rounded-full bg-gray-50 text-gray-300 flex items-center justify-center text-4xl mb-8">
                        <i class="fas fa-star-half-alt"></i>
                    </div>
                    <h3 class="text-3xl font-black text-gray-800 mb-3 tracking-tight">No feedback yet</h3>
                    <p class="text-gray-400 font-medium max-w-sm">Reviews from your customers will appear here. Keep up the
                        great work to earn those stars!</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function filterReviews() {
    const filter = document.getElementById('ratingFilter').value;
    const cards = document.querySelectorAll('.review-card');
    
    cards.forEach(card => {
        const rating = card.dataset.rating;
        if (filter === 'all' || rating === filter) {
            card.style.display = 'block';
        } else {
            card.style.display = 'none';
        }
    });
}

function sortReviews() {
    const sortOrder = document.getElementById('sortOrder').value;
    const container = document.querySelector('.grid');
    const cards = Array.from(container.querySelectorAll('.review-card'));
    
    cards.sort((a, b) => {
        const ratingA = parseInt(a.dataset.rating);
        const ratingB = parseInt(b.dataset.rating);
        const dateA = new Date(a.dataset.date);
        const dateB = new Date(b.dataset.date);
        
        switch(sortOrder) {
            case 'newest':
                return dateB - dateA;
            case 'oldest':
                return dateA - dateB;
            case 'highest':
                return ratingB - ratingA;
            case 'lowest':
                return ratingA - ratingB;
            default:
                return 0;
        }
    });
    
    cards.forEach(card => container.appendChild(card));
}
</script>

<?php include 'includes/footer.php'; ?>