<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/response.php';
require_once __DIR__ . '/../../middleware/auth.php';

setCorsHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    sendResponse(405, false, "Method not allowed. Use GET.");
}

// Check if user is logged in
$authUser = authenticate();

$pdo = getConnection();

// Get user details from database
$stmt = $pdo->prepare("
    SELECT id, name, email, role, created_at
    FROM users
    WHERE id = ?
");
$stmt->execute([$authUser['user_id']]);
$user = $stmt->fetch();

if (!$user) {
    sendResponse(404, false, "User not found.");
}

sendResponse(200, true, "Profile fetched.", $user);