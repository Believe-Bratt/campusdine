<?php
// api/v1/categories.php

$method = $_SERVER['REQUEST_METHOD'];
$category_id = isset($uri[ID_ACTION_IDX]) && is_numeric($uri[ID_ACTION_IDX]) ? intval($uri[ID_ACTION_IDX]) : null;

if ($method == 'GET') {
    if ($category_id) {
        getCategoryDetails($pdo, $category_id);
    } else {
        $vendor_id = isset($_GET['vendor_id']) ? intval($_GET['vendor_id']) : null;
        getAllCategories($pdo, $vendor_id);
    }
} else {
    jsonResponse(['message' => 'Invalid Request Method'], 405);
}

function getAllCategories($pdo, $vendor_id = null)
{
    try {
        $sql = "SELECT c.*, v.store_name FROM categories c JOIN vendors v ON c.vendor_id = v.id WHERE c.status = 1";
        $params = [];

        if ($vendor_id) {
            $sql .= " AND c.vendor_id = :vid";
            $params[':vid'] = $vendor_id;
        }

        $sql .= " ORDER BY c.name ASC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Construct full image URLs
        foreach ($categories as &$item) {
            $item['image_url'] = getImageUrl($item['image']);
        }

        jsonResponse($categories);
    } catch (PDOException $e) {
        jsonResponse(['message' => 'Error: ' . $e->getMessage()], 500);
    }
}

function getCategoryDetails($pdo, $id)
{
    try {
        $stmt = $pdo->prepare("SELECT c.*, v.store_name FROM categories c JOIN vendors v ON c.vendor_id = v.id WHERE c.id = :id");
        $stmt->execute([':id' => $id]);
        $category = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($category) {
            $category['image_url'] = getImageUrl($category['image']);
            jsonResponse($category);
        } else {
            jsonResponse(['message' => 'Category not found'], 404);
        }
    } catch (PDOException $e) {
        jsonResponse(['message' => 'Error: ' . $e->getMessage()], 500);
    }
}
?>