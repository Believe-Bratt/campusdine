<?php
require_once 'config/db.php';

// Handle APK download request
if (isset($_GET['download']) && $_GET['download'] === 'apk') {
    try {
        $stmt = $pdo->query("SELECT apk_file FROM app_downloads WHERE is_active = 1 LIMIT 1");
        $appSettings = $stmt->fetch();

        if ($appSettings && !empty($appSettings['apk_file'])) {
            $apkFile = $appSettings['apk_file'];

            // Check if file is compressed (.gz)
            if (substr($apkFile, -3) === '.gz') {
                $compressedFile = $apkFile;
                $originalFile = substr($apkFile, 0, -3); // Remove .gz extension

                if (file_exists($compressedFile)) {
                    // Serve compressed file directly with gzip encoding
                    // Browser will handle decompression automatically
                    header('Content-Type: application/vnd.android.package-archive');
                    header('Content-Disposition: attachment; filename="' . basename($originalFile) . '"');
                    header('Content-Encoding: gzip');
                    header('Content-Length: ' . filesize($compressedFile));
                    header('Cache-Control: no-cache, must-revalidate');
                    header('Expires: 0');

                    readfile($compressedFile);
                    exit;
                }
            } else {
                // File is not compressed, serve directly
                if (file_exists($apkFile)) {
                    header('Content-Type: application/vnd.android.package-archive');
                    header('Content-Disposition: attachment; filename="' . basename($apkFile) . '"');
                    header('Content-Length: ' . filesize($apkFile));
                    header('Cache-Control: no-cache, must-revalidate');
                    header('Expires: 0');

                    readfile($apkFile);
                    exit;
                }
            }
        }

        // If we get here, file not found
        header('HTTP/1.0 404 Not Found');
        echo 'APK file not found.';
        exit;
    } catch (PDOException $e) {
        header('HTTP/1.0 500 Internal Server Error');
        echo 'Database error.';
        exit;
    }
}

// Fetch app download settings for display
$appSettings = null;
try {
    $stmt = $pdo->query("SELECT * FROM app_downloads WHERE is_active = 1 LIMIT 1");
    $appSettings = $stmt->fetch();
} catch (PDOException $e) {
    // Use defaults if table doesn't exist
}

$appName = $appSettings['app_name'] ?? 'CampusDine';
$tagline = $appSettings['tagline'] ?? 'Your Campus Food Delivery Platform';
$description = $appSettings['description'] ?? 'The ultimate dining companion for the modern student. Fast, reliable, and beautifully simple.';
$version = $appSettings['version'] ?? '1.0.0';
$apkFile = $appSettings['apk_file'] ?? null;
$previewImage = $appSettings['preview_image'] ?? null;

// Check if files exist
$apkExists = $apkFile && file_exists($apkFile);
$previewExists = $previewImage && file_exists($previewImage);
?>
<?php
require_once 'includes/functions.php';
enforceMaintenanceMode();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Get the App | <?= htmlspecialchars($appName) ?></title>
    <link rel="icon" type="image/png" href="assets/img/logo.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Outfit', sans-serif;
        }

        .orange-gradient {
            background: linear-gradient(135deg, #f97316 0%, #ea580c 100%);
        }

        .glass-card {
            background: rgba(255, 255, 255, 0.8);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        .premium-shadow {
            box-shadow: 0 30px 60px -12px rgba(0, 0, 0, 0.15), 0 18px 36px -18px rgba(0, 0, 0, 0.2);
        }

        .bg-mesh {
            background-color: #ffffff;
            background-image:
                radial-gradient(at 0% 0%, hsla(28, 100%, 74%, 0.15) 0, transparent 50%),
                radial-gradient(at 50% 0%, hsla(22, 100%, 77%, 0.1) 0, transparent 50%),
                radial-gradient(at 100% 0%, hsla(11, 100%, 70%, 0.15) 0, transparent 50%);
        }

        .floating {
            animation: floating 3s ease-in-out infinite;
        }

        @keyframes floating {
            0% {
                transform: translateY(0px);
            }

            50% {
                transform: translateY(-20px);
            }

            100% {
                transform: translateY(0px);
            }
        }

        .download-btn {
            transition: all 0.3s ease;
        }

        .download-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 20px 40px rgba(249, 115, 22, 0.3);
        }

        .version-badge {
            background: linear-gradient(135deg, #f97316 0%, #ea580c 100%);
            color: white;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .preview-container {
            position: relative;
            border-radius: 2rem;
            overflow: hidden;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
        }

        .preview-image {
            width: 100%;
            height: auto;
            display: block;
        }

        .download-floating-btn {
            position: absolute;
            bottom: 20px;
            left: 50%;
            transform: translateX(-50%);
            z-index: 10;
        }

        .no-preview-placeholder {
            background: linear-gradient(135deg, #f3f4f6 0%, #e5e7eb 100%);
            border: 2px dashed #d1d5db;
            border-radius: 2rem;
            padding: 60px 40px;
            text-align: center;
        }
    </style>
</head>

<body class="bg-mesh text-gray-900 min-h-screen flex flex-col">

    <!-- Navigation -->
    <nav class="fixed top-0 left-0 w-full z-50 bg-white/70 backdrop-blur-xl border-b border-gray-100">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-20">
                <a href="index.php" class="flex items-center gap-2">
                    <img src="assets/img/logo.png" alt="<?= htmlspecialchars($appName) ?>" class="h-10 w-auto">
                    <span class="text-2xl font-bold text-orange-600"><?= htmlspecialchars($appName) ?></span>
                </a>
                <div class="hidden md:flex items-center space-x-8">
                    <a href="index.php" class="font-medium text-gray-600 hover:text-orange-600 transition">Home</a>
                    <a href="about.php" class="font-medium text-gray-600 hover:text-orange-600 transition">About Us</a>
                    <a href="download.php" class="font-medium text-orange-600 border-b-2 border-orange-600">Download</a>
                    <a href="contact.php" class="font-medium text-gray-600 hover:text-orange-600 transition">Contact</a>
                    <a href="login.php" class="font-bold text-gray-800 hover:text-orange-600 transition">Login</a>
                    <a href="signup.php"
                        class="orange-gradient text-white px-6 py-3 rounded-full font-bold shadow-lg hover:shadow-orange-200 transition-all transform hover:-translate-y-0.5">Register</a>
                </div>
                <!-- Mobile button -->
                <button class="md:hidden text-gray-600">
                    <i class="fas fa-bars text-xl"></i>
                </button>
            </div>
        </div>
    </nav>

    <main class="flex-grow flex items-center justify-center py-20 overflow-hidden">
        <div class="max-w-6xl w-full mx-auto px-4">
            <div class="grid lg:grid-cols-2 gap-16 items-center">

                <!-- Content Layer -->
                <div class="z-10 text-center lg:text-left order-2 lg:order-1">
                    <div
                        class="inline-flex items-center py-2 px-4 rounded-full bg-orange-100 text-orange-600 font-black text-xs uppercase tracking-widest mb-6">
                        <i class="fas fa-mobile-alt mr-2"></i> Download Now
                    </div>
                    <h1 class="text-5xl lg:text-7xl font-black mb-6 leading-[0.95] tracking-tighter">
                        Your Campus. <br> <span class="text-orange-600 italic">One App.</span>
                    </h1>
                    <p class="text-xl text-gray-500 mb-6 max-w-xl leading-relaxed">
                        <?= htmlspecialchars($description) ?>
                    </p>
                    <div class="mb-8 flex items-center gap-4 justify-center lg:justify-start">
                        <span class="version-badge">
                            <i class="fas fa-tag mr-1"></i> v<?= htmlspecialchars($version) ?>
                        </span>
                        <?php if ($apkExists): ?>
                            <span class="text-sm text-green-600 font-semibold">
                                <i class="fas fa-check-circle mr-1"></i> Available for Android
                            </span>
                        <?php endif; ?>
                    </div>

                    <!-- Download Button - Prominent -->
                    <?php if ($apkExists): ?>
                        <a href="download.php?download=apk"
                            class="download-btn inline-flex items-center gap-4 bg-gradient-to-r from-orange-500 to-orange-600 text-white px-10 py-5 rounded-2xl font-bold text-lg shadow-xl hover:shadow-2xl transition-all group mb-6">
                            <i class="fas fa-download text-2xl group-hover:animate-bounce"></i>
                            <div class="text-left">
                                <p class="text-xs font-semibold opacity-80">Download</p>
                                <p class="text-xl font-bold leading-none"><?= htmlspecialchars($appName) ?> APK</p>
                            </div>
                        </a>
                        <p class="text-sm text-gray-500 mb-8">
                            <i class="fas fa-shield-alt text-green-500 mr-1"></i>
                            Safe & Secure • Direct Download
                        </p>
                    <?php else: ?>
                        <div class="mb-8">
                            <div
                                class="inline-flex items-center gap-4 bg-gray-100 text-gray-500 px-8 py-4 rounded-2xl font-semibold">
                                <i class="fas fa-clock text-xl"></i>
                                <div class="text-left">
                                    <p class="text-xs">Coming Soon</p>
                                    <p class="text-lg font-bold">App Under Development</p>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Store Buttons -->
                    <div class="flex flex-col sm:flex-row gap-4 justify-center lg:justify-start">
                        <a href="#"
                            class="flex items-center gap-3 bg-black text-white px-6 py-3 rounded-xl hover:bg-gray-800 transition opacity-50 cursor-not-allowed">
                            <i class="fab fa-apple text-2xl"></i>
                            <div class="text-left">
                                <p class="text-[10px] font-semibold opacity-70">Coming Soon</p>
                                <p class="text-sm font-bold">App Store</p>
                            </div>
                        </a>

                        <a href="#"
                            class="flex items-center gap-3 bg-white border border-gray-200 text-gray-700 px-6 py-3 rounded-xl hover:bg-gray-50 transition opacity-50 cursor-not-allowed">
                            <i class="fab fa-google-play text-xl text-orange-600"></i>
                            <div class="text-left">
                                <p class="text-[10px] font-semibold opacity-70">Coming Soon</p>
                                <p class="text-sm font-bold">Google Play</p>
                            </div>
                        </a>
                    </div>
                </div>

                <!-- Visual Layer - Preview Image -->
                <div class="relative order-1 lg:order-2">
                    <div class="relative z-10 floating">
                        <?php if ($previewExists): ?>
                            <div class="preview-container">
                                <img src="<?= htmlspecialchars($previewImage) ?>"
                                    alt="<?= htmlspecialchars($appName) ?> App Preview" class="preview-image"
                                    style="max-height: 500px; object-fit: contain; width: 100%;">
                            </div>
                        <?php else: ?>
                            <div class="no-preview-placeholder">
                                <i class="fas fa-mobile-alt text-6xl text-gray-300 mb-4"></i>
                                <p class="text-gray-400 font-semibold">App Preview</p>
                                <p class="text-gray-400 text-sm">Upload preview image from admin panel</p>
                            </div>
                        <?php endif; ?>

                        <!-- Floating Glass QR -->
                        <?php if ($apkExists): ?>
                            <div
                                class="absolute -bottom-8 -right-8 glass-card p-6 rounded-2xl premium-shadow hidden md:block">
                                <div class="bg-white p-2 rounded-xl mb-3">
                                    <img src="https://api.qrserver.com/v1/create-qr-code/?size=120x120&data=<?= urlencode('https://' . ($_SERVER['HTTP_HOST'] ?? 'campusdine.com') . '/download.php?download=apk') ?>"
                                        alt="QR Code" class="w-24 h-24">
                                </div>
                                <p class="text-center font-bold text-[10px] uppercase tracking-widest text-gray-500">Scan to
                                    Download</p>
                            </div>
                        <?php endif; ?>
                    </div>
                    <!-- Background blobs -->
                    <div
                        class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[400px] h-[400px] bg-orange-200 rounded-full blur-[100px] opacity-40 -z-10 animate-pulse">
                    </div>
                    <div
                        class="absolute -top-16 -left-16 w-[250px] h-[250px] bg-blue-100 rounded-full blur-[80px] opacity-30 -z-10">
                    </div>
                </div>

            </div>
        </div>
    </main>

    <?php include 'includes/footer.php'; ?>

</body>

</html>