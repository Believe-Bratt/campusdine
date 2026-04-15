<?php
header('Content-Type: application/json');
require_once 'config/db.php';
require_once 'includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['available' => false, 'message' => 'Invalid request method.']);
    exit;
}

$type = $_POST['type'] ?? '';
$value = trim($_POST['value'] ?? $_POST['email'] ?? $_POST['phone'] ?? '');

if (empty($type) || empty($value)) {
    echo json_encode(['available' => false, 'message' => 'Missing required parameters.']);
    exit;
}

try {
    if ($type === 'email') {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$value]);
        $exists = $stmt->fetch();
        echo json_encode(['available' => !$exists]);
    } elseif ($type === 'phone') {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE phone = ? LIMIT 1");
        $stmt->execute([$value]);
        $exists = $stmt->fetch();
        echo json_encode(['available' => !$exists]);
    } else {
        echo json_encode(['available' => false, 'message' => 'Invalid check type.']);
    }
} catch (PDOException $e) {
    echo json_encode(['available' => false, 'message' => 'Database error.']);
}
