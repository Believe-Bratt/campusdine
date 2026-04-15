<?php
// Increase PHP upload limits
ini_set('upload_max_filesize', '100M');
ini_set('post_max_size', '100M');
ini_set('max_execution_time', '300');
ini_set('max_input_time', '300');
ini_set('memory_limit', '512M');

session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';
verifyAdmin();

// Create table if not exists
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS app_downloads (
        id INT AUTO_INCREMENT PRIMARY KEY,
        version VARCHAR(20) NOT NULL DEFAULT '1.0.0',
        apk_file VARCHAR(255) DEFAULT NULL,
        preview_image VARCHAR(255) DEFAULT NULL,
        app_name VARCHAR(100) NOT NULL DEFAULT 'CampusDine',
        tagline VARCHAR(255) NOT NULL DEFAULT 'Your Campus Food Delivery Platform',
        description TEXT,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
} catch (PDOException $e) {
    // Table might already exist
}

// Fetch current settings
try {
    $stmt = $pdo->query("SELECT * FROM app_downloads WHERE is_active = 1 LIMIT 1");
    $settings = $stmt->fetch();
    if (!$settings) {
        // Insert default settings
        $pdo->exec("INSERT INTO app_downloads (version, app_name, tagline, description, is_active) VALUES ('1.0.0', 'CampusDine', 'Your Campus Food Delivery Platform', 'The ultimate dining companion for the modern student. Fast, reliable, and beautifully simple.', 1)");
        $stmt = $pdo->query("SELECT * FROM app_downloads WHERE is_active = 1 LIMIT 1");
        $settings = $stmt->fetch();
    }
} catch (PDOException $e) {
    $settings = null;
}

$error = null;
$success = null;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $version = sanitizeInput($_POST['version'] ?? '1.0.0');
    $app_name = sanitizeInput($_POST['app_name'] ?? 'CampusDine');
    $tagline = sanitizeInput($_POST['tagline'] ?? 'Your Campus Food Delivery Platform');
    $description = sanitizeInput($_POST['description'] ?? '');
    $apk_file = $settings['apk_file'] ?? null;
    $preview_image = $settings['preview_image'] ?? null;

    // Handle APK Upload
    if (isset($_FILES['apk_file']) && $_FILES['apk_file']['error'] == 0) {
        $allowed = ['apk'];
        $filename = $_FILES['apk_file']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        if (in_array($ext, $allowed)) {
            $newName = 'campusdine_' . $version . '_' . uniqid() . '.' . $ext;
            $uploadPath = '../assets/apk/';
            if (!is_dir($uploadPath)) {
                mkdir($uploadPath, 0777, true);
            }

            if (move_uploaded_file($_FILES['apk_file']['tmp_name'], $uploadPath . $newName)) {
                // Compress APK file using gzip
                $compressedFile = $uploadPath . $newName . '.gz';
                $originalFile = $uploadPath . $newName;

                // Read the original file
                $fileContent = file_get_contents($originalFile);

                // Compress the content
                $compressedContent = gzencode($fileContent, 9); // Maximum compression level

                if ($compressedContent !== false) {
                    // Save compressed file
                    file_put_contents($compressedFile, $compressedContent);

                    // Get file sizes for logging
                    $originalSize = filesize($originalFile);
                    $compressedSize = filesize($compressedFile);
                    $compressionRatio = round((1 - $compressedSize / $originalSize) * 100, 2);

                    // Delete old APK if exists
                    if ($apk_file && file_exists('../' . $apk_file)) {
                        unlink('../' . $apk_file);
                        // Also delete compressed version if exists
                        if (file_exists('../' . $apk_file . '.gz')) {
                            unlink('../' . $apk_file . '.gz');
                        }
                    }

                    // Delete the original uncompressed file to save disk space
                    if (file_exists($originalFile)) {
                        unlink($originalFile);
                    }

                    // Store the compressed file path
                    $apk_file = 'assets/apk/' . $newName . '.gz';

                    // Log compression details
                    error_log("APK compressed: " . basename($originalFile) .
                        " | Original: " . round($originalSize / 1024 / 1024, 2) . " MB" .
                        " | Compressed: " . round($compressedSize / 1024 / 1024, 2) . " MB" .
                        " | Ratio: " . $compressionRatio . "%");
                } else {
                    // If compression fails, use original file
                    $apk_file = 'assets/apk/' . $newName;
                    error_log("APK compression failed, using original file");
                }
            } else {
                $error = "Failed to upload APK file.";
            }
        } else {
            $error = "Invalid file type. Only APK files are allowed.";
        }
    }

    // Handle Preview Image Upload
    if (isset($_FILES['preview_image']) && $_FILES['preview_image']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $filename = $_FILES['preview_image']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        if (in_array($ext, $allowed)) {
            $newName = 'app_preview_' . uniqid() . '.' . $ext;
            $uploadPath = '../assets/img/app/';
            if (!is_dir($uploadPath)) {
                mkdir($uploadPath, 0777, true);
            }

            if (move_uploaded_file($_FILES['preview_image']['tmp_name'], $uploadPath . $newName)) {
                // Delete old image if exists
                if ($preview_image && file_exists('../' . $preview_image)) {
                    unlink('../' . $preview_image);
                }
                $preview_image = 'assets/img/app/' . $newName;
            } else {
                $error = "Failed to upload preview image.";
            }
        } else {
            $error = "Invalid file type. Only JPG, PNG, GIF, and WebP allowed.";
        }
    }

    if (!$error) {
        try {
            $stmt = $pdo->prepare("UPDATE app_downloads SET version = ?, app_name = ?, tagline = ?, description = ?, apk_file = ?, preview_image = ?, updated_at = NOW() WHERE is_active = 1");
            $stmt->execute([$version, $app_name, $tagline, $description, $apk_file, $preview_image]);
            logActivity($pdo, $_SESSION['admin_id'], 'Update App Download Settings', "Updated app download settings");
            $success = "App download settings updated successfully.";

            // Refresh settings
            $stmt = $pdo->query("SELECT * FROM app_downloads WHERE is_active = 1 LIMIT 1");
            $settings = $stmt->fetch();
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
}

include 'includes/header.php';
?>

<style>
    .settings-card {
        background: white;
        border-radius: 20px;
        border: 1px solid #f1f5f9;
        overflow: hidden;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
    }

    .form-label {
        display: block;
        font-weight: 800;
        color: #1e293b;
        margin-bottom: 8px;
        font-size: 12px;
        text-transform: uppercase;
        letter-spacing: 0.2px;
    }

    .form-input {
        width: 100%;
        padding: 12px 16px;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        font-size: 14px;
        font-weight: 500;
        transition: all 0.2s;
        background: #fff;
    }

    .form-input:focus {
        outline: none;
        border-color: #4f46e5;
        shadow: 0 0 0 4px rgba(79, 70, 229, 0.1);
    }

    .file-upload {
        border: 2px dashed #e2e8f0;
        border-radius: 20px;
        padding: 40px;
        text-align: center;
        transition: all 0.2s;
        cursor: pointer;
        background: #f8fafc;
    }

    .file-upload:hover {
        border-color: #4f46e5;
        background: #f5f3ff;
    }

    .file-upload-icon {
        width: 40px;
        height: 40px;
        margin: 0 auto 16px;
        color: #94a3b8;
    }

    .file-upload-text {
        font-size: 13px;
        font-weight: 800;
        color: #475569;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .apk-info {
        background: #f8fafc;
        border-radius: 16px;
        padding: 20px;
        margin-top: 16px;
        border: 1px solid #f1f5f9;
    }

    .apk-info p {
        font-size: 12px;
        font-weight: 600;
        color: #64748b;
        margin: 6px 0;
    }

    .apk-info a {
        color: #4f46e5;
        font-weight: 800;
        text-transform: uppercase;
        font-size: 11px;
    }

    .preview-box {
        border: 1px solid #f1f5f9;
        border-radius: 20px;
        padding: 24px;
        background: #fff;
    }

    .preview-img {
        max-width: 100%;
        height: auto;
        border-radius: 12px;
        shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
    }
</style>

<?php include 'includes/sidebar.php'; ?>

<div class="flex-1 flex flex-col overflow-hidden">
    <header class="flex justify-between items-center py-4 px-6 bg-white border-b border-gray-200">
        <div class="flex items-center gap-3">
            <div class="p-2 bg-brand-orange bg-opacity-10 rounded-lg">
                <svg class="w-6 h-6 text-brand-orange" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
                </svg>
            </div>
            <h2 class="text-2xl font-bold text-gray-800">App Download Settings</h2>
        </div>
    </header>

    <main class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-50 p-8">
        <?php if ($success): ?>
            <div class="success-msg">
                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd"
                        d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                        clip-rule="evenodd"></path>
                </svg>
                <?= $success ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="error-msg">
                <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd"
                        d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z"
                        clip-rule="evenodd"></path>
                </svg>
                <?= $error ?>
            </div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                <!-- App Information -->
                <div class="settings-card p-8">
                    <h3 class="text-lg font-bold text-gray-800 mb-6">App Information</h3>

                    <div class="form-group">
                        <label class="form-label">App Name</label>
                        <input type="text" name="app_name"
                            value="<?= htmlspecialchars($settings['app_name'] ?? 'CampusDine') ?>" class="form-input"
                            required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Version</label>
                        <input type="text" name="version"
                            value="<?= htmlspecialchars($settings['version'] ?? '1.0.0') ?>" class="form-input" required
                            placeholder="e.g., 1.0.0">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Tagline</label>
                        <input type="text" name="tagline"
                            value="<?= htmlspecialchars($settings['tagline'] ?? 'Your Campus Food Delivery Platform') ?>"
                            class="form-input" required>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-input form-textarea"
                            placeholder="Brief description of the app..."><?= htmlspecialchars($settings['description'] ?? '') ?></textarea>
                    </div>
                </div>

                <!-- File Uploads -->
                <div class="settings-card p-8">
                    <h3 class="text-lg font-bold text-gray-800 mb-6">App Files</h3>

                    <div class="form-group">
                        <label class="form-label">APK File</label>
                        <label class="file-upload" id="apk-upload">
                            <input type="file" name="apk_file" accept=".apk"
                                onchange="updateFileName('apk-upload', this.files[0]?.name)">
                            <svg class="file-upload-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12">
                                </path>
                            </svg>
                            <p class="file-upload-text">Click to upload APK file</p>
                            <p class="file-upload-hint">Max file size: 100MB</p>
                        </label>
                        <?php if (!empty($settings['apk_file'])): ?>
                            <div class="apk-info">
                                <p><strong>Current APK:</strong> <a href="../<?= htmlspecialchars($settings['apk_file']) ?>"
                                        target="_blank"><?= basename($settings['apk_file']) ?></a></p>
                                <?php
                                $compressedSize = filesize('../' . $settings['apk_file']);
                                $compressedSizeMB = round($compressedSize / 1024 / 1024, 2);

                                // Check if file is compressed (.gz)
                                if (substr($settings['apk_file'], -3) === '.gz') {
                                    // Try to get original size by decompressing
                                    $compressedContent = file_get_contents('../' . $settings['apk_file']);
                                    $decompressedContent = gzdecode($compressedContent);
                                    if ($decompressedContent !== false) {
                                        $originalSize = strlen($decompressedContent);
                                        $originalSizeMB = round($originalSize / 1024 / 1024, 2);
                                        $compressionRatio = round((1 - $compressedSize / $originalSize) * 100, 2);
                                        ?>
                                        <p><strong>Compressed Size:</strong> <?= $compressedSizeMB ?> MB</p>
                                        <p><strong>Original Size:</strong> <?= $originalSizeMB ?> MB</p>
                                        <p><strong>Compression Ratio:</strong> <?= $compressionRatio ?>%</p>
                                        <?php
                                    } else {
                                        ?>
                                        <p><strong>File Size:</strong> <?= $compressedSizeMB ?> MB (Compressed)</p>
                                        <?php
                                    }
                                } else {
                                    ?>
                                    <p><strong>File Size:</strong> <?= $compressedSizeMB ?> MB</p>
                                    <?php
                                }
                                ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Preview Image</label>
                        <label class="file-upload" id="preview-upload">
                            <input type="file" name="preview_image" accept=".jpg,.jpeg,.png,.gif,.webp"
                                onchange="updateFileName('preview-upload', this.files[0]?.name)">
                            <svg class="file-upload-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z">
                                </path>
                            </svg>
                            <p class="file-upload-text">Click to upload preview image</p>
                            <p class="file-upload-hint">JPG, PNG, GIF, WebP • Recommended: 1000x1000px</p>
                        </label>
                        <?php if (!empty($settings['preview_image'])): ?>
                            <div class="preview-box mt-4">
                                <p class="text-sm text-gray-500 mb-2">Current Preview:</p>
                                <img src="../<?= htmlspecialchars($settings['preview_image']) ?>" alt="App Preview"
                                    class="preview-img">
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="mt-8 flex justify-end">
                <button type="submit" class="btn-primary flex items-center gap-2">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                    </svg>
                    Save Changes
                </button>
            </div>
        </form>
    </main>
</div>

<script>
    function updateFileName(id, filename) {
        const label = document.getElementById(id);
        const text = label.querySelector('.file-upload-text');
        if (filename) {
            text.textContent = filename;
            text.style.color = '#f97316';
            text.style.fontWeight = '600';
        }
    }
</script>

<?php include 'includes/footer.php'; ?>