<?php


$method = $_SERVER['REQUEST_METHOD'];

// Newsletters are public for the app
if ($method == 'GET') {
    getNewsletters($pdo);
} else {
    jsonResponse(['message' => 'Invalid Request Method'], 405);
}

function getNewsletters($pdo)
{
    try {
        $stmt = $pdo->prepare("SELECT id, title, content, image, created_at FROM newsletters WHERE status = 'active' ORDER BY created_at DESC");
        $stmt->execute();
        $newsletters = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Construct full image URLs
        foreach ($newsletters as &$item) {
            $item['image'] = getImageUrl($item['image']);
        }

        jsonResponse($newsletters);
    } catch (PDOException $e) {
        jsonResponse(['message' => 'Error: ' . $e->getMessage()], 500);
    }
}
?>