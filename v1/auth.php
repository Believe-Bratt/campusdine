<?php
// api/v1/auth.php

$method = $_SERVER['REQUEST_METHOD'];
$action = isset($uri[ID_ACTION_IDX]) ? $uri[ID_ACTION_IDX] : null; // /auth/{action}

if ($method == 'POST' && $action == 'register') {
    registerUser($pdo);
} elseif ($method == 'POST' && $action == 'login') {
    loginUser($pdo);
} elseif ($method == 'GET' && $action == 'check') {
    checkAuth();
} elseif ($method == 'POST' && $action == 'reset-password') {
    resetPasswordStub();
} elseif ($method == 'POST' && $action == 'forgot-password') {
    forgotPasswordStub();
} else {
    jsonResponse(['message' => 'Invalid Request'], 400);
}

function registerUser($pdo)
{
    $data = getInput();

    if (!isset($data['name']) || !isset($data['email']) || !isset($data['phone']) || !isset($data['password'])) {
        jsonResponse(['message' => 'Incomplete data'], 400);
    }

    $name = sanitizeInput($data['name']);
    $email = sanitizeInput($data['email']);
    $phone = sanitizeInput($data['phone']);
    $password = password_hash($data['password'], PASSWORD_DEFAULT);
    $role = isset($data['role']) ? sanitizeInput($data['role']) : 'student';

    if (!in_array($role, ['student', 'vendor', 'delivery'])) {
        $role = 'student';
    }

    try {
        $stmt = $pdo->prepare("INSERT INTO users (name, email, phone, password, role) VALUES (:name, :email, :phone, :password, :role)");
        $stmt->bindParam(":name", $name);
        $stmt->bindParam(":email", $email);
        $stmt->bindParam(":phone", $phone);
        $stmt->bindParam(":password", $password);
        $stmt->bindParam(":role", $role);

        if ($stmt->execute()) {
            $userId = $pdo->lastInsertId();

            // If vendor, create vendor profile
            if ($role == 'vendor') {
                $stmtV = $pdo->prepare("INSERT INTO vendors (user_id, store_name, address) VALUES (:uid, :store, :addr)");
                $storeName = $name . "'s Store";
                $addr = "Update Address";
                $stmtV->execute([':uid' => $userId, ':store' => $storeName, ':addr' => $addr]);
            }

            jsonResponse(['message' => 'User registered successfully'], 201);
        } else {
            jsonResponse(['message' => 'Unable to register user'], 503);
        }
    } catch (PDOException $e) {
        if ($e->getCode() == 23000) {
            jsonResponse(['message' => 'Email or Phone already exists'], 409);
        }
        jsonResponse(['message' => 'Db Error: ' . $e->getMessage()], 500);
    }
}

function loginUser($pdo)
{
    $data = getInput();

    if (!isset($data['email']) || !isset($data['password'])) {
        jsonResponse(['message' => 'Incomplete data'], 400);
    }

    $email = sanitizeInput($data['email']);
    $password = $data['password'];

    try {
        $stmt = $pdo->prepare("SELECT id, name, email, password, role, status FROM users WHERE email = :email LIMIT 1");
        $stmt->bindParam(":email", $email);
        $stmt->execute();
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password'])) {
            if ($user['status'] !== 'active') {
                jsonResponse(['message' => 'Account is ' . $user['status']], 403);
            }

            $token_payload = [
                'id' => $user['id'],
                'role' => $user['role'],
                'name' => $user['name'],
                'iat' => time(),
                'exp' => time() + (60 * 60 * 24 * 7) // 7 days
            ];

            $jwt = generateJWT($token_payload);

            jsonResponse([
                'message' => 'Login successful',
                'token' => $jwt,
                'user' => [
                    'id' => $user['id'],
                    'name' => $user['name'],
                    'email' => $user['email'],
                    'role' => $user['role']
                ]
            ]);
        } else {
            jsonResponse(['message' => 'Invalid credentials'], 401);
        }
    } catch (PDOException $e) {
        jsonResponse(['message' => 'Error: ' . $e->getMessage()], 500);
    }
}

function checkAuth()
{
    $token = getBearerToken();
    if ($token && ($payload = validateJWT($token))) {
        jsonResponse(['message' => 'Authenticated', 'user' => $payload]);
    } else {
        jsonResponse(['message' => 'Unauthorized'], 401);
    }
}

function forgotPasswordStub()
{
    jsonResponse(['message' => 'Forgot password functionality requires Email configuration.'], 501);
}

function resetPasswordStub()
{
    jsonResponse(['message' => 'Reset password functionality requires Email configuration.'], 501);
}
?>