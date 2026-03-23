<?php
require_once __DIR__ . '/../helpers/jwt.php';
require_once __DIR__ . '/../helpers/response.php';

// Use this on routes any logged-in user can access
function authenticate(): array {
    $headers     = getallheaders();
    $authHeader  = $headers['Authorization'] ?? $headers['authorization'] ?? '';

    if (empty($authHeader)) {
        sendResponse(401, false, "Authorization header missing.");
    }

    if (!preg_match('/^Bearer\s+(.+)$/i', $authHeader, $matches)) {
        sendResponse(401, false, "Invalid format. Use: Bearer <token>");
    }

    $result = JWT::verify($matches[1]);

    if (!$result['valid']) {
        sendResponse(401, false, $result['message']);
    }

    return $result['payload'];
}

// Use this on routes only admin can access
function requireAdmin(): array {
    $user = authenticate();

    if ($user['role'] !== 'admin') {
        sendResponse(403, false, "Access denied. Admins only.");
    }

    return $user;
}
