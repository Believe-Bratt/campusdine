<?php
// api/v1/vendors.php

$method = $_SERVER['REQUEST_METHOD'];
// uri[0-4] are /api/v1/vendors
// uri[5] could be id
// uri[6] could be 'menu'

$vendor_id = isset($uri[ID_ACTION_IDX]) && is_numeric($uri[ID_ACTION_IDX]) ? intval($uri[ID_ACTION_IDX]) : null;
$sub_resource = isset($uri[SUB_RESOURCE_IDX]) ? $uri[SUB_RESOURCE_IDX] : null;

if ($method == 'GET') {
    if ($vendor_id) {
        if ($sub_resource == 'menu') {
            getVendorMenu($pdo, $vendor_id);
        } else {
            getVendorDetails($pdo, $vendor_id);
        }
    } elseif (isset($uri[ID_ACTION_IDX]) && $uri[ID_ACTION_IDX] == 'nearby') {
        getNearbyVendors($pdo);
    } else {
        getAllVendors($pdo);
    }
} elseif ($method == 'POST' && isset($uri[ID_ACTION_IDX]) && $uri[ID_ACTION_IDX] == 'register') {
    // Vendor registration logic if handled via API
    registerVendor($pdo);
} else {
    jsonResponse(['message' => 'Invalid Request Method'], 405);
}

function getAllVendors($pdo)
{
    try {
        $stmt = $pdo->prepare("SELECT v.*, u.image as owner_image FROM vendors v JOIN users u ON v.user_id = u.id WHERE v.status = 'approved' AND v.is_open = 1");
        $stmt->execute();
        $vendors = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($vendors as &$v) {
            $v['owner_image_url'] = getImageUrl($v['owner_image']);
        }

        jsonResponse($vendors);
    } catch (PDOException $e) {
        jsonResponse(['message' => 'Error: ' . $e->getMessage()], 500);
    }
}

function getVendorDetails($pdo, $id)
{
    try {
        $stmt = $pdo->prepare("SELECT * FROM vendors WHERE id = :id AND status = 'approved'");
        $stmt->execute([':id' => $id]);
        $vendor = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($vendor) {
            jsonResponse($vendor);
        } else {
            jsonResponse(['message' => 'Vendor not found'], 404);
        }
    } catch (PDOException $e) {
        jsonResponse(['message' => 'Error: ' . $e->getMessage()], 500);
    }
}

function getVendorMenu($pdo, $id)
{
    try {
        // First check if vendor exists
        $stmt = $pdo->prepare("SELECT id FROM vendors WHERE id = :id AND status = 'approved'");
        $stmt->execute([':id' => $id]);
        if (!$stmt->fetch()) {
            jsonResponse(['message' => 'Vendor not found'], 404);
        }

        // Get Categories with Products
        $stmt = $pdo->prepare("SELECT * FROM categories WHERE vendor_id = :id AND status = 1");
        $stmt->execute([':id' => $id]);
        $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Get Products
        $stmt = $pdo->prepare("SELECT * FROM products WHERE vendor_id = :id AND is_available = 1");
        $stmt->execute([':id' => $id]);
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Organize products by category
        foreach ($categories as &$category) {
            $category['products'] = array_filter($products, function ($p) use ($category) {
                return $p['category_id'] == $category['id'];
            });
            // Reset keys
            $category['products'] = array_values($category['products']);
        }

        // Products without category
        $uncategorized = array_filter($products, function ($p) {
            return is_null($p['category_id']);
        });

        if (!empty($uncategorized)) {
            $categories[] = [
                'id' => 0,
                'name' => 'Uncategorized',
                'products' => array_values($uncategorized)
            ];
        }

        jsonResponse($categories);

    } catch (PDOException $e) {
        jsonResponse(['message' => 'Error: ' . $e->getMessage()], 500);
    }
}

function getNearbyVendors($pdo)
{
    // Placeholder for geolocation logic
    // Expect lat/lng in query params
    getAllVendors($pdo);
}

function registerVendor($pdo)
{
    // Logic to register a vendor via API
    jsonResponse(['message' => 'Vendor registration via API not implemented yet'], 501);
}
?>