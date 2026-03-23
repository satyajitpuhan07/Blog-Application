<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/response.php';
require_once __DIR__ . '/../../helpers/jwt.php';

setCorsHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendResponse(405, false, "Method not allowed. Use POST.");
}

// Get data from request body
$body     = getJsonBody();
$email    = trim($body['email']    ?? '');
$password = trim($body['password'] ?? '');

// Validation
if (empty($email) || empty($password)) {
    sendResponse(400, false, "Email and password are required.");
}

$pdo = getConnection();

// Find user by email
$stmt = $pdo->prepare("
    SELECT id, name, email, password, role
    FROM users
    WHERE email = ?
");
$stmt->execute([$email]);
$user = $stmt->fetch();

// Check user exists and password is correct
if (!$user || !password_verify($password, $user['password'])) {
    sendResponse(401, false, "Invalid email or password.");
}

// Generate JWT token
$token = JWT::generate([
    'user_id' => $user['id'],
    'name'    => $user['name'],
    'email'   => $user['email'],
    'role'    => $user['role'],
]);

sendResponse(200, true, "Login successful.", [
    "token" => $token,
    "user"  => [
        "user_id" => $user['id'],
        "name"    => $user['name'],
        "email"   => $user['email'],
        "role"    => $user['role'],
    ]
]);