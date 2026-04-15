<?php
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';

// Redirect if already logged in
if (isset($_SESSION['vendor_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $store_name = trim($_POST['store_name'] ?? '');
    $store_description = trim($_POST['store_description'] ?? '');
    $store_address = trim($_POST['store_address'] ?? '');
    
    // Validation
    if (empty($name) || empty($email) || empty($phone) || empty($password) || empty($store_name) || empty($store_address)) {
        $error = 'Please fill in all required fields';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match';
    } else {
        try {
            // Check if email already exists
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = :email");
            $stmt->execute([':email' => $email]);
            if ($stmt->fetch()) {
                $error = 'An account with this email already exists';
            } else {
                // Check if phone already exists
                $stmt = $pdo->prepare("SELECT id FROM users WHERE phone = :phone");
                $stmt->execute([':phone' => $phone]);
                if ($stmt->fetch()) {
                    $error = 'An account with this phone number already exists';
                } else {
                    // Create user account
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("
                        INSERT INTO users (name, email, phone, password, role, status, created_at) 
                        VALUES (:name, :email, :phone, :password, 'vendor', 'active', NOW())
                    ");
                    $stmt->execute([
                        ':name' => $name,
                        ':email' => $email,
                        ':phone' => $phone,
                        ':password' => $hashed_password
                    ]);
                    $user_id = $pdo->lastInsertId();
                    
                    // Create vendor profile
                    $stmt = $pdo->prepare("
                        INSERT INTO vendors (user_id, store_name, description, address, status, created_at) 
                        VALUES (:user_id, :store_name, :description, :address, 'pending', NOW())
                    ");
                    $stmt->execute([
                        ':user_id' => $user_id,
                        ':store_name' => $store_name,
                        ':description' => $store_description,
                        ':address' => $store_address
                    ]);
                    
                    $success = 'Registration successful! Your vendor account is pending approval. You will be notified once approved.';
                }
            }
        } catch (PDOException $e) {
            $error = 'An error occurred during registration. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vendor Registration - CampusDine</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .gradient-bg {
            background: linear-gradient(135deg, #f97316 0%, #ea580c 100%);
        }
        .card-shadow {
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.1);
        }
    </style>
</head>
<body class="min-h-screen gradient-bg py-8 px-4">
    <div class="w-full max-w-2xl mx-auto">
        <!-- Logo -->
        <div class="text-center mb-8">
            <div class="inline-flex items-center justify-center w-16 h-16 bg-white rounded-2xl shadow-lg mb-4">
                <i class="fas fa-utensils text-3xl text-orange-500"></i>
            </div>
            <h1 class="text-3xl font-bold text-white">CampusDine</h1>
            <p class="text-orange-100 mt-2">Become a Vendor Partner</p>
        </div>
        
        <!-- Registration Card -->
        <div class="bg-white rounded-2xl card-shadow p-8">
            <h2 class="text-2xl font-bold text-gray-800 text-center mb-2">Create Vendor Account</h2>
            <p class="text-gray-500 text-center mb-6">Start selling on CampusDine today</p>
            
            <?php if ($error): ?>
                <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-6 flex items-center gap-3">
                    <i class="fas fa-exclamation-circle"></i>
                    <span><?= htmlspecialchars($error) ?></span>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg mb-6 flex items-center gap-3">
                    <i class="fas fa-check-circle"></i>
                    <span><?= htmlspecialchars($success) ?></span>
                </div>
                <div class="text-center">
                    <a href="login.php" class="inline-block bg-gradient-to-r from-orange-500 to-orange-600 text-white px-6 py-3 rounded-lg font-semibold hover:from-orange-600 hover:to-orange-700 transition">
                        Go to Login
                    </a>
                </div>
            <?php else: ?>
                <form method="POST" action="">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Full Name *</label>
                            <input type="text" name="name" value="<?= htmlspecialchars($name ?? '') ?>" 
                                   class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:outline-none focus:border-orange-500 transition"
                                   placeholder="John Doe" required>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Email Address *</label>
                            <input type="email" name="email" value="<?= htmlspecialchars($email ?? '') ?>" 
                                   class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:outline-none focus:border-orange-500 transition"
                                   placeholder="vendor@example.com" required>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Phone Number *</label>
                            <input type="tel" name="phone" value="<?= htmlspecialchars($phone ?? '') ?>" 
                                   class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:outline-none focus:border-orange-500 transition"
                                   placeholder="+233 XX XXX XXXX" required>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Store Name *</label>
                            <input type="text" name="store_name" value="<?= htmlspecialchars($store_name ?? '') ?>" 
                                   class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:outline-none focus:border-orange-500 transition"
                                   placeholder="My Restaurant" required>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Password *</label>
                            <input type="password" name="password" 
                                   class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:outline-none focus:border-orange-500 transition"
                                   placeholder="••••••••" required>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Confirm Password *</label>
                            <input type="password" name="confirm_password" 
                                   class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:outline-none focus:border-orange-500 transition"
                                   placeholder="••••••••" required>
                        </div>
                    </div>
                    
                    <div class="mb-6">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Store Address *</label>
                        <textarea name="store_address" rows="2" 
                                  class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:outline-none focus:border-orange-500 transition"
                                  placeholder="Enter your store address" required><?= htmlspecialchars($store_address ?? '') ?></textarea>
                    </div>
                    
                    <div class="mb-6">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Store Description</label>
                        <textarea name="store_description" rows="3" 
                                  class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:outline-none focus:border-orange-500 transition"
                                  placeholder="Tell customers about your store..."><?= htmlspecialchars($store_description ?? '') ?></textarea>
                    </div>
                    
                    <div class="mb-6">
                        <label class="flex items-start gap-3 cursor-pointer">
                            <input type="checkbox" name="terms" class="w-5 h-5 text-orange-500 border-gray-300 rounded focus:ring-orange-500 mt-0.5" required>
                            <span class="text-sm text-gray-600">
                                I agree to the <a href="../terms.php" class="text-orange-500 hover:text-orange-600">Terms of Service</a> 
                                and <a href="../privacy.php" class="text-orange-500 hover:text-orange-600">Privacy Policy</a>
                            </span>
                        </label>
                    </div>
                    
                    <button type="submit" class="w-full bg-gradient-to-r from-orange-500 to-orange-600 text-white py-3 rounded-lg font-semibold hover:from-orange-600 hover:to-orange-700 transition transform hover:-translate-y-0.5">
                        Create Account
                    </button>
                </form>
                
                <div class="mt-6 text-center">
                    <p class="text-gray-500">Already have a vendor account?</p>
                    <a href="login.php" class="text-orange-500 hover:text-orange-600 font-semibold mt-1 inline-block">Sign In</a>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Footer -->
        <div class="text-center mt-6">
            <p class="text-orange-100 text-sm">© 2024 CampusDine. All rights reserved.</p>
        </div>
    </div>
</body>
</html>
