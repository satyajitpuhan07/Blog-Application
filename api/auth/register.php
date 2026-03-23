<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/response.php';

setCorsHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendResponse(405, false, "Method not allowed. Use POST.");
}

// Get data from request body
$body     = getJsonBody();
$name     = trim($body['name']     ?? '');
$email    = trim($body['email']    ?? '');
$password = trim($body['password'] ?? '');

// Validation
if (empty($name) || empty($email) || empty($password)) {
    sendResponse(400, false, "Name, email and password are required.");
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    sendResponse(400, false, "Invalid email format.");
}

if (strlen($password) < 6) {
    sendResponse(400, false, "Password must be at least 6 characters.");
}

$pdo = getConnection();

// Check if email already exists
$stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
$stmt->execute([$email]);
if ($stmt->fetch()) {
    sendResponse(409, false, "Email is already registered.");
}

// Hash password and save user
$hash = password_hash($password, PASSWORD_BCRYPT);
$stmt = $pdo->prepare("
    INSERT INTO users (name, email, password, role)
    VALUES (?, ?, ?, 'user')
");
$stmt->execute([$name, $email, $hash]);

sendResponse(201, true, "Registration successful.", [
    "user_id" => (int) $pdo->lastInsertId(),
    "name"    => $name,
    "email"   => $email,
    "role"    => "user"
]);