<?php
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';
verifyAdmin();

// Handle Delete
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    try {
        $stmt = $pdo->prepare("SELECT image FROM newsletters WHERE id = ?");
        $stmt->execute([$id]);
        $newsletter = $stmt->fetch();
        if ($newsletter && $newsletter['image']) {
            $imagePath = '../' . $newsletter['image'];
            if (file_exists($imagePath)) {
                unlink($imagePath);
            }
        }
        $stmt = $pdo->prepare("DELETE FROM newsletters WHERE id = ?");
        $stmt->execute([$id]);
        logActivity($pdo, $_SESSION['admin_id'], 'Delete Newsletter', "Deleted newsletter ID: $id");
        $_SESSION['success'] = "Newsletter deleted successfully.";
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error: " . $e->getMessage();
    }
    header("Location: newsletters.php");
    exit;
}

// Handle Status Change
if (isset($_GET['toggle_status'])) {
    $id = intval($_GET['toggle_status']);
    try {
        $stmt = $pdo->prepare("UPDATE newsletters SET status = IF(status='active', 'inactive', 'active') WHERE id = ?");
        $stmt->execute([$id]);
        logActivity($pdo, $_SESSION['admin_id'], 'Toggle Newsletter Status', "Toggled status for newsletter ID: $id");
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error: " . $e->getMessage();
    }
    header("Location: newsletters.php");
    exit;
}

// Fetch Newsletters and Stats
try {
    $newsletters = $pdo->query("SELECT * FROM newsletters ORDER BY created_at DESC")->fetchAll();
    $stats = [
        'total' => $pdo->query("SELECT COUNT(*) FROM newsletters")->fetchColumn(),
        'active' => $pdo->query("SELECT COUNT(*) FROM newsletters WHERE status = 'active'")->fetchColumn(),
        'inactive' => $pdo->query("SELECT COUNT(*) FROM newsletters WHERE status = 'inactive'")->fetchColumn()
    ];
} catch (PDOException $e) {
    $newsletters = [];
    $stats = ['total' => 0, 'active' => 0, 'inactive' => 0];
}

include 'includes/header.php';
?>

<style>
    .stats-card { background: white; border-radius: 12px; padding: 16px; text-align: center; }
    .stats-value { font-size: 24px; font-weight: 700; color: #1f2937; }
    .stats-label { font-size: 12px; color: #6b7280; margin-top: 4px; }
    .newsletters-card { background: white; border-radius: 16px; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05); overflow: hidden; }
    .table-container { overflow-x: auto; }
    .data-table { width: 100%; border-collapse: collapse; }
    .data-table th { text-align: left; padding: 16px; font-size: 12px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; color: #6b7280; border-bottom: 2px solid #f3f4f6; background: #f9fafb; }
    .data-table td { padding: 16px; border-bottom: 1px solid #f3f4f6; }
    .data-table tr:hover td { background: #f9fafb; }
    .status-badge { display: inline-flex; align-items: center; padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; }
    .status-active { background: #dcfce7; color: #166534; }
    .status-inactive { background: #f3f4f6; color: #6b7280; }
    .action-btn { padding: 8px; border-radius: 8px; color: #6b7280; transition: all 0.2s; }
    .action-btn:hover { background: #f3f4f6; color: #f97316; }
    .action-btn-delete:hover { background: #fee2e2; color: #991b1b; }
    .btn-primary { background: linear-gradient(135deg, #f97316 0%, #ea580c 100%); color: white; padding: 12px 24px; border-radius: 10px; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; }
    .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 10px 20px rgba(249, 115, 22, 0.3); }
    .success-msg { background: #dcfce7; color: #166534; padding: 16px; border-radius: 12px; margin-bottom: 24px; display: flex; align-items: center; gap: 12px; }
    .error-msg { background: #fee2e2; color: #991b1b; padding: 16px; border-radius: 12px; margin-bottom: 24px; display: flex; align-items: center; gap: 12px; }
    .empty-state { text-align: center; padding: 60px 20px; }
    .thumb-img { width: 48px; height: 48px; object-fit: cover; border-radius: 8px; }
    .thumb-placeholder { width: 48px; height: 48px; background: #f3f4f6; border-radius: 8px; display: flex; align-items: center; justify-content: center; }
</style>

<?php include 'includes/sidebar.php'; ?>

<div class="flex-1 flex flex-col overflow-hidden">
    <header class="flex justify-between items-center py-4 px-6 bg-white border-b border-gray-200">
        <div class="flex items-center gap-3">
            <div class="p-2 bg-brand-orange bg-opacity-10 rounded-lg">
                <svg class="w-6 h-6 text-brand-orange" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"></path>
                </svg>
            </div>
            <h2 class="text-2xl font-bold text-gray-800">Newsletter Management</h2>
        </div>
        <a href="newsletter_add.php" class="btn-primary">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
            Create Newsletter
        </a>
    </header>

    <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-8">
        <?php if (isset($_SESSION['success'])): ?>
            <div class="success-msg">
                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>
                <?= $_SESSION['success']; unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="error-msg">
                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"></path></svg>
                <?= $_SESSION['error']; unset($_SESSION['error']); ?>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-3 gap-4 mb-8">
            <div class="stats-card"><div class="stats-value"><?= number_format($stats['total']) ?></div><div class="stats-label">Total Newsletters</div></div>
            <div class="stats-card"><div class="stats-value"><?= number_format($stats['active']) ?></div><div class="stats-label">Active</div></div>
            <div class="stats-card"><div class="stats-value"><?= number_format($stats['inactive']) ?></div><div class="stats-label">Inactive</div></div>
        </div>

        <div class="newsletters-card">
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Image</th>
                            <th>Newsletter Title</th>
                            <th>Status</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($newsletters)): ?>
                            <tr><td colspan="5"><div class="empty-state"><svg class="w-12 h-12 text-gray-300 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"></path></svg><p class="text-gray-500">No newsletters found</p></div></td></tr>
                        <?php else: ?>
                            <?php foreach ($newsletters as $item): ?>
                                <tr>
                                    <td>
                                        <?php if ($item['image']): ?>
                                            <img src="../<?= htmlspecialchars($item['image']) ?>" class="thumb-img" alt="Newsletter">
                                        <?php else: ?>
                                            <div class="thumb-placeholder"><svg class="w-6 h-6 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg></div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="font-medium text-gray-900"><?= htmlspecialchars($item['title']) ?></div>
                                        <div class="text-sm text-gray-500 max-w-xs truncate"><?= htmlspecialchars(strip_tags(substr($item['content'] ?? '', 0, 100))) ?>...</div>
                                    </td>
                                    <td><a href="?toggle_status=<?= $item['id'] ?>" class="status-badge <?= $item['status'] == 'active' ? 'status-active' : 'status-inactive' ?>"><?= ucfirst($item['status']) ?></a></td>
                                    <td>
                                        <div class="text-sm text-gray-900"><?= date('M d, Y', strtotime($item['created_at'])) ?></div>
                                        <div class="text-xs text-gray-500"><?= date('h:i A', strtotime($item['created_at'])) ?></div>
                                    </td>
                                    <td>
                                        <div class="flex gap-2">
                                            <a href="newsletter_add.php?id=<?= $item['id'] ?>" class="action-btn" title="Edit"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg></a>
                                            <a href="?delete=<?= $item['id'] ?>" onclick="return confirm('Delete this newsletter?')" class="action-btn action-btn-delete" title="Delete"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg></a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>

<?php include 'includes/footer.php'; ?>