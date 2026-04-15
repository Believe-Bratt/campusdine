<?php
// api/v1/index.php

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET,POST,PUT,DELETE,OPTIONS");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once '../config/db.php';
require_once '../includes/functions.php';
require_once '../includes/jwt_utils.php';

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$uri = explode('/', trim($uri, '/'));

// Dynamically find the index of 'v1' to handle different base paths
$v1_idx = array_search('v1', $uri);
if ($v1_idx === false) {
    jsonResponse(['message' => 'API version not found in path'], 404);
}

define('RESOURCE_IDX', $v1_idx + 1);
define('ID_ACTION_IDX', $v1_idx + 2);
define('SUB_RESOURCE_IDX', $v1_idx + 3);

$resource = $uri[RESOURCE_IDX] ?? null;

// Basic Router
switch ($resource) {
    case 'auth':
        require 'auth.php';
        break;
    case 'users':
        require 'users.php';
        break;
    case 'vendors':
        require 'vendors.php';
        break;
    case 'products':
        require 'products.php';
        break;
    case 'orders':
        require 'orders.php';
        break;
    case 'deliveries':
        require 'deliveries.php';
        break;
    case 'notifications':
        require 'notifications.php';
        break;
    case 'newsletters':
        require 'newsletters.php';
        break;
    case 'cart':
        require 'cart.php';
        break;
    case 'categories':
        require 'categories.php';
        break;
    case 'reviews':
        require 'reviews.php';
        break;
    default:
        jsonResponse(['message' => 'API endpoint not found'], 404);
        break;
}
?>