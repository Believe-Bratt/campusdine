<?php
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';
verifyAdmin();

$newsletter = null;
if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $stmt = $pdo->prepare("SELECT * FROM newsletters WHERE id = ?");
    $stmt->execute([$id]);
    $newsletter = $stmt->fetch();
}

$error = null;
$success = null;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = sanitizeInput($_POST['title']);
    $content = $_POST['content']; // Expecting HTML/formatted text
    $status = $_POST['status'];
    $image_path = $newsletter['image'] ?? null;

    // Handle Image Upload
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $filename = $_FILES['image']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        if (in_array($ext, $allowed)) {
            $newName = uniqid('news_') . '.' . $ext;
            $uploadPath = '../assets/img/newsletters/';
            if (!is_dir($uploadPath)) {
                mkdir($uploadPath, 0777, true);
            }

            if (move_uploaded_file($_FILES['image']['tmp_name'], $uploadPath . $newName)) {
                // Delete old image if updating
                if ($image_path && file_exists('../' . $image_path)) {
                    unlink('../' . $image_path);
                }
                $image_path = 'assets/img/newsletters/' . $newName;
            } else {
                $error = "Failed to upload image.";
            }
        } else {
            $error = "Invalid file type. Only JPG, PNG, and GIF allowed.";
        }
    }

    if (!$error) {
        try {
            if ($newsletter) {
                $stmt = $pdo->prepare("UPDATE newsletters SET title = ?, content = ?, image = ?, status = ? WHERE id = ?");
                $stmt->execute([$title, $content, $image_path, $status, $newsletter['id']]);
                logActivity($pdo, $_SESSION['admin_id'], 'Update Newsletter', "Updated newsletter ID: " . $newsletter['id']);
                $_SESSION['success'] = "Newsletter updated successfully.";
            } else {
                $stmt = $pdo->prepare("INSERT INTO newsletters (title, content, image, status) VALUES (?, ?, ?, ?)");
                $stmt->execute([$title, $content, $image_path, $status]);
                $new_id = $pdo->lastInsertId();
                logActivity($pdo, $_SESSION['admin_id'], 'Create Newsletter', "Created newsletter ID: $new_id");
                $_SESSION['success'] = "Newsletter created successfully.";
            }
            header("Location: newsletters.php");
            exit;
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
}

include 'includes/header.php';
include 'includes/sidebar.php';
?>

<div class="flex-1 flex flex-col overflow-hidden bg-gray-50">
    <header class="flex justify-between items-center py-4 px-6 bg-white border-b border-gray-200">
        <div class="flex items-center gap-3">
            <a href="newsletters.php" class="p-2 text-gray-400 hover:text-brand-orange transition-all">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                </svg>
            </a>
            <h2 class="text-2xl font-bold text-gray-800 tracking-tight">
                <?= $newsletter ? 'Edit Newsletter' : 'Create Newsletter' ?>
            </h2>
        </div>
    </header>

    <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50">
        <div class="container mx-auto px-6 py-8">
            <div class="max-w-4xl mx-auto">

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

                <form method="POST" enctype="multipart/form-data"
                    class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
                    <div class="p-8 space-y-6">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                            <div class="space-y-6">
                                <div>
                                    <label
                                        class="block text-gray-600 text-xs font-bold uppercase tracking-widest mb-2 ml-1">Newsletter
                                        Title</label>
                                    <input type="text" name="title"
                                        value="<?= $newsletter ? htmlspecialchars($newsletter['title']) : '' ?>"
                                        required
                                        class="w-full bg-gray-50 border border-gray-200 text-gray-700 py-3 px-4 rounded-xl leading-tight focus:outline-none focus:bg-white focus:ring-2 focus:ring-brand-orange-light transition-all placeholder-gray-400 font-medium"
                                        placeholder="Enter headline...">
                                </div>

                                <div>
                                    <label
                                        class="block text-gray-600 text-xs font-bold uppercase tracking-widest mb-2 ml-1">Display
                                        Status</label>
                                    <div class="relative">
                                        <select name="status"
                                            class="appearance-none w-full bg-gray-50 border border-gray-200 text-gray-700 py-3 px-4 pr-8 rounded-xl leading-tight focus:outline-none focus:bg-white focus:ring-2 focus:ring-brand-orange-light transition-all cursor-pointer font-medium">
                                            <option value="active" <?= $newsletter && $newsletter['status'] == 'active' ? 'selected' : '' ?>>Active (Visible on App)</option>
                                            <option value="inactive" <?= $newsletter && $newsletter['status'] == 'inactive' ? 'selected' : '' ?>>Inactive (Draft)</option>
                                        </select>
                                        <div
                                            class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-2 text-gray-400">
                                            <svg class="fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg"
                                                viewBox="0 0 20 20">
                                                <path
                                                    d="M9.293 12.95l.707.707L15.657 8l-1.414-1.414L10 10.828 7.343 8.172 5.929 9.586l3.364 3.364z" />
                                            </svg>
                                        </div>
                                    </div>
                                </div>

                                <div>
                                    <label
                                        class="block text-gray-600 text-xs font-bold uppercase tracking-widest mb-2 ml-1">Cover
                                        Image</label>
                                    <div class="mt-2 flex items-center gap-4">
                                        <?php if ($newsletter && $newsletter['image']): ?>
                                            <img src="../<?= htmlspecialchars($newsletter['image']) ?>" alt="Current"
                                                class="w-20 h-20 object-cover rounded-xl shadow-sm border border-gray-100">
                                        <?php endif; ?>
                                        <div class="flex-1">
                                            <input type="file" name="image" <?= $newsletter ? '' : 'required' ?>
                                            class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4
                                            file:rounded-full file:border-0 file:text-xs file:font-bold
                                            file:bg-brand-orange/10 file:text-brand-orange hover:file:bg-brand-orange/20
                                            transition-all cursor-pointer">
                                            <p class="text-[10px] text-gray-400 mt-2 italic">Recommended size:
                                                1200x600px (JPG, PNG, GIF)</p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div>
                                <label
                                    class="block text-gray-600 text-xs font-bold uppercase tracking-widest mb-2 ml-1">Newsletter
                                    Content</label>
                                <textarea name="content" rows="12" required
                                    class="w-full bg-gray-50 border border-gray-200 text-gray-700 py-4 px-4 rounded-xl leading-relaxed focus:outline-none focus:bg-white focus:ring-2 focus:ring-brand-orange-light transition-all placeholder-gray-400 font-medium"
                                    placeholder="Write your story here..."><?= $newsletter ? htmlspecialchars($newsletter['content']) : '' ?></textarea>
                            </div>
                        </div>
                    </div>

                    <div class="p-8 bg-gray-50/50 border-t border-gray-100 flex justify-end gap-3">
                        <a href="newsletters.php"
                            class="px-6 py-3 text-sm font-bold text-gray-500 hover:text-gray-700 transition-all">Cancel</a>
                        <button type="submit"
                            class="bg-brand-orange hover:bg-orange-600 text-white font-bold py-3 px-10 rounded-xl shadow-lg shadow-brand-orange/20 transition-all transform active:scale-95 flex items-center gap-2">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M5 13l4 4L19 7"></path>
                            </svg>
                            <?= $newsletter ? 'Save Changes' : 'Publish Newsletter' ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </main>
</div>

<?php include 'includes/footer.php'; ?>