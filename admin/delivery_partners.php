<?php
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';
verifyAdmin();

$search = $_GET['search'] ?? '';

$sql = "SELECT u.*, 
        (SELECT COUNT(*) FROM deliveries d WHERE d.delivery_partner_id = u.id AND d.status = 'delivered') as total_deliveries,
        (SELECT AVG(rating) FROM reviews r WHERE r.delivery_partner_id = u.id) as avg_rating
        FROM users u 
        WHERE u.role = 'delivery'";

if ($search) {
    $sql .= " AND (u.name LIKE :search OR u.email LIKE :search OR u.phone LIKE :search)";
}

$sql .= " ORDER BY u.created_at DESC";

try {
    $stmt = $pdo->prepare($sql);
    if ($search) {
        $stmt->execute([':search' => "%$search%"]);
    } else {
        $stmt->execute();
    }
    $partners = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Error fetching delivery partners: " . $e->getMessage());
}

include 'includes/header.php';
include 'includes/sidebar.php';
?>

<!-- Main Content -->
<div class="flex-1 flex flex-col overflow-hidden">
    <header class="flex justify-between items-center py-4 px-6 bg-white border-b border-gray-100">
        <h2 class="text-2xl font-bold text-gray-800">Delivery Partner Management</h2>
    </header>

    <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-8">

        <div class="mb-6">
            <form method="GET" class="flex gap-4">
                <input type="text" name="search" placeholder="Search by name, email, or phone"
                    value="<?= htmlspecialchars($search) ?>"
                    class="bg-white border border-gray-200 rounded-xl px-4 py-2 w-full max-w-md focus:ring-2 focus:ring-brand-orange outline-none">
                <button type="submit" class="bg-brand-black text-white px-6 py-2 rounded-xl font-bold">Search</button>
            </form>
        </div>

        <div class="bg-white shadow-sm rounded-2xl border border-gray-100 overflow-hidden">
            <table class="w-full text-left">
                <thead>
                    <tr class="bg-gray-50 text-gray-500 text-sm uppercase tracking-wider">
                        <th class="py-4 px-6 font-bold">Partner Details</th>
                        <th class="py-4 px-6 font-bold">Performance</th>
                        <th class="py-4 px-6 text-center font-bold">Status</th>
                        <th class="py-4 px-6 text-center font-bold">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php foreach ($partners as $partner): ?>
                        <tr class="group hover:bg-gray-50 transition">
                            <td class="py-6 px-6">
                                <div class="flex items-center gap-4">
                                    <div
                                        class="w-12 h-12 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center font-black text-xl shadow-sm border border-indigo-100">
                                        <?= strtoupper(substr($partner['name'], 0, 1)) ?>
                                    </div>
                                    <div>
                                        <p class="font-black text-gray-900 leading-tight">
                                            <?= htmlspecialchars($partner['name']) ?>
                                        </p>
                                        <p class="text-[11px] text-gray-500 font-medium mt-1">
                                            <?= htmlspecialchars($partner['email']) ?>
                                        </p>
                                        <div
                                            class="text-[10px] text-indigo-600 font-black uppercase tracking-widest mt-0.5">
                                            <?= htmlspecialchars($partner['phone']) ?>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="py-6 px-6">
                                <div class="flex flex-col gap-2">
                                    <div class="flex items-center gap-2">
                                        <span
                                            class="text-xs font-black text-gray-400 uppercase tracking-tighter">Deliveries:</span>
                                        <span
                                            class="text-sm font-black text-gray-900"><?= number_format($partner['total_deliveries']) ?></span>
                                    </div>
                                    <div class="flex items-center gap-1.5">
                                        <div class="flex text-amber-400">
                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                <svg class="w-3 h-3 <?= $i <= round($partner['avg_rating'] ?? 0) ? 'fill-current' : 'text-gray-200 fill-current' ?>"
                                                    viewBox="0 0 20 20">
                                                    <path
                                                        d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z">
                                                    </path>
                                                </svg>
                                            <?php endfor; ?>
                                        </div>
                                        <span
                                            class="text-[10px] font-black text-gray-400 uppercase"><?= $partner['avg_rating'] ? number_format($partner['avg_rating'], 1) : 'No reviews' ?></span>
                                    </div>
                                </div>
                            </td>
                            <td class="py-6 px-6 text-center">
                                <span
                                    class="status-badge px-3 py-1 font-black uppercase tracking-tighter <?= $partner['status'] == 'active' ? 'bg-green-100 text-green-700' : 'bg-rose-100 text-rose-700' ?>">
                                    <?= $partner['status'] ?>
                                </span>
                            </td>
                            <td class="py-6 px-6 text-center">
                                <div class="flex justify-center gap-2">
                                    <?php if ($partner['status'] != 'active'): ?>
                                        <form action="user_actions.php" method="POST"
                                            onsubmit="return confirm('Activate this partner?');">
                                            <input type="hidden" name="action" value="activate">
                                            <input type="hidden" name="user_id" value="<?= $partner['id'] ?>">
                                            <button type="submit"
                                                class="bg-indigo-600 text-white px-4 py-2 rounded-xl text-xs font-black uppercase hover:bg-indigo-700 transition shadow-sm">Approve</button>
                                        </form>
                                    <?php else: ?>
                                        <form action="user_actions.php" method="POST"
                                            onsubmit="return confirm('Suspend this partner?');">
                                            <input type="hidden" name="action" value="suspend">
                                            <input type="hidden" name="user_id" value="<?= $partner['id'] ?>">
                                            <button type="submit"
                                                class="bg-white border border-rose-100 text-rose-600 px-4 py-2 rounded-xl text-xs font-black uppercase hover:bg-rose-50 transition">Suspend</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($partners)): ?>
                        <tr>
                            <td colspan="4" class="text-center py-20 text-gray-500">No delivery partners found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </main>
</div>

<?php include 'includes/footer.php'; ?>