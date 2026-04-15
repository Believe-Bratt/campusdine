<?php
// api/v1/products.php

$method = $_SERVER['REQUEST_METHOD'];
$product_id = isset($uri[ID_ACTION_IDX]) && is_numeric($uri[ID_ACTION_IDX]) ? intval($uri[ID_ACTION_IDX]) : null;

if ($method == 'GET') {
    if ($product_id) {
        getProduct($pdo, $product_id);
    } else {
        getAllProducts($pdo);
    }
} else {
    // POST, PUT, DELETE would require Auth and Vendor Role check
    // Simulating check for now
    $token = getBearerToken();
    $user = validateJWT($token);

    if (!$user || $user['role'] !== 'vendor') {
        jsonResponse(['message' => 'Unauthorized. Vendor access required.'], 403);
    }

    if ($method == 'POST') {
        createProduct($pdo, $user['id']);
    } elseif ($method == 'PUT' && $product_id) {
        updateProduct($pdo, $product_id, $user['id']);
    } elseif ($method == 'DELETE' && $product_id) {
        deleteProduct($pdo, $product_id, $user['id']);
    } else {
        jsonResponse(['message' => 'Invalid Request'], 400);
    }
}

function getAllProducts($pdo)
{
    // Filter by vendor_id if provided (like categories)
    $vendor_id = isset($_GET['vendor_id']) ? intval($_GET['vendor_id']) : null;
    
    try {
        $sql = "SELECT p.*, v.store_name FROM products p JOIN vendors v ON p.vendor_id = v.id WHERE p.is_available = 1";
        $params = [];

        if ($vendor_id) {
            $sql .= " AND p.vendor_id = :vid";
            $params[':vid'] = $vendor_id;
        }

        $sql .= " ORDER BY p.created_at DESC LIMIT 50";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($products as &$p) {
            $p['image_url'] = getImageUrl($p['image']);
        }

        jsonResponse($products);
    } catch (PDOException $e) {
        jsonResponse(['message' => 'Error: ' . $e->getMessage()], 500);
    }
}

function getProduct($pdo, $id)
{
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = :id");
    $stmt->execute([':id' => $id]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($product) {
        $product['image_url'] = getImageUrl($product['image']);
        jsonResponse($product);
    } else {
        jsonResponse(['message' => 'Product not found'], 404);
    }
}

function createProduct($pdo, $user_id)
{
    // Check if user owns a vendor profile
    $stmt = $pdo->prepare("SELECT id FROM vendors WHERE user_id = :uid");
    $stmt->execute([':uid' => $user_id]);
    $vendor = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$vendor) {
        jsonResponse(['message' => 'Vendor profile not found for this user.'], 403);
    }
    $vendor_id = $vendor['id'];

    $data = $_POST; // Use $_POST for form-data

    // Validation
    if (empty($data['name']) || empty($data['price'])) {
        jsonResponse(['message' => 'Name and Price are required'], 400);
    }

    $name = sanitizeInput($data['name']);
    $price = floatval($data['price']);
    $description = isset($data['description']) ? sanitizeInput($data['description']) : null;
    $category_id = isset($data['category_id']) && is_numeric($data['category_id']) ? intval($data['category_id']) : null;
    $is_available = isset($data['is_available']) ? intval($data['is_available']) : 1;

    $imagePath = null;
    // Handle Image Upload
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $fileTmpPath = $_FILES['image']['tmp_name'];
        $fileName = $_FILES['image']['name'];
        $fileSize = $_FILES['image']['size'];
        $fileType = $_FILES['image']['type'];
        $fileNameCmps = explode(".", $fileName);
        $fileExtension = strtolower(end($fileNameCmps));

        $allowedfileExtensions = array('jpg', 'gif', 'png', 'jpeg');
        if (in_array($fileExtension, $allowedfileExtensions)) {
            // Directory relative to this script (v1/) -> ../uploads/products/
            $uploadFileDir = '../uploads/products/';
            if (!is_dir($uploadFileDir)) {
                mkdir($uploadFileDir, 0755, true);
            }

            $newFileName = md5(time() . $fileName) . '.' . $fileExtension;
            $dest_path = $uploadFileDir . $newFileName;

            if (move_uploaded_file($fileTmpPath, $dest_path)) {
                // Store path relative to project root (remove ../)
                $imagePath = 'uploads/products/' . $newFileName;
            } else {
                jsonResponse(['message' => 'Error moving uploaded file'], 500);
            }
        } else {
            jsonResponse(['message' => 'Upload failed. Allowed file types: ' . implode(',', $allowedfileExtensions)], 400);
        }
    }

    try {
        $stmt = $pdo->prepare("INSERT INTO products (vendor_id, category_id, name, description, price, image, is_available) VALUES (:vid, :cid, :name, :desc, :price, :img, :avail)");
        $stmt->execute([
            ':vid' => $vendor_id,
            ':cid' => $category_id,
            ':name' => $name,
            ':desc' => $description,
            ':price' => $price,
            ':img' => $imagePath,
            ':avail' => $is_available
        ]);

        $productId = $pdo->lastInsertId();
        jsonResponse(['message' => 'Product created successfully', 'id' => $productId, 'image_url' => getImageUrl($imagePath)], 201);
    } catch (PDOException $e) {
        jsonResponse(['message' => 'Database Error: ' . $e->getMessage()], 500);
    }
}

function updateProduct($pdo, $id, $user_id)
{
    jsonResponse(['message' => 'Update Product Not Implemented'], 501);
}

function deleteProduct($pdo, $id, $user_id)
{
    jsonResponse(['message' => 'Delete Product Not Implemented'], 501);
}
?>