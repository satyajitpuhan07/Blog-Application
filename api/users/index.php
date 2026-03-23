<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/response.php';
require_once __DIR__ . '/../../middleware/auth.php';

setCorsHeaders();

$method   = $_SERVER['REQUEST_METHOD'];
$pdo      = getConnection();
$authUser = requireAdmin(); // All routes here require admin

// ─── GET ──────────────────────────────────────────────────────────────────────
if ($method === 'GET') {

    // Single user by ID
    if (!empty($_GET['id'])) {
        $stmt = $pdo->prepare("
            SELECT u.id, u.name, u.email, u.role, u.created_at,
                   COUNT(p.id) AS post_count
            FROM users u
            LEFT JOIN posts p ON u.id = p.author_id AND p.status != 'deleted'
            WHERE u.id = ?
            GROUP BY u.id
        ");
        $stmt->execute([(int)$_GET['id']]);
        $user = $stmt->fetch();
        if (!$user) sendResponse(404, false, "User not found.");
        sendResponse(200, true, "User fetched.", $user);
    }

    // List all users with optional search
    $search = !empty($_GET['search'])
              ? '%' . trim($_GET['search']) . '%'
              : null;

    $where  = '';
    $params = [];

    if ($search) {
        $where    = "WHERE u.name LIKE ? OR u.email LIKE ?";
        $params[] = $search;
        $params[] = $search;
    }

    $stmt = $pdo->prepare("
        SELECT u.id, u.name, u.email, u.role, u.created_at,
               COUNT(p.id) AS post_count
        FROM users u
        LEFT JOIN posts p ON u.id = p.author_id AND p.status != 'deleted'
        $where
        GROUP BY u.id
        ORDER BY u.created_at DESC
    ");
    $stmt->execute($params);

    sendResponse(200, true, "Users fetched.", $stmt->fetchAll());
}

// ─── PUT (Change Role) ────────────────────────────────────────────────────────
if ($method === 'PUT') {
    $id = (int)($_GET['id'] ?? 0);
    if (!$id) sendResponse(400, false, "User ID is required.");

    // Prevent admin from changing their own role
    if ($id === (int)$authUser['user_id']) {
        sendResponse(403, false, "You cannot change your own role.");
    }

    $body = getJsonBody();
    $role = $body['role'] ?? '';

    if (!in_array($role, ['admin', 'user'])) {
        sendResponse(400, false, "Role must be 'admin' or 'user'.");
    }

    $stmt = $pdo->prepare("UPDATE users SET role = ? WHERE id = ?");
    $stmt->execute([$role, $id]);

    if ($stmt->rowCount() === 0) sendResponse(404, false, "User not found.");

    sendResponse(200, true, "User role updated to '$role'.");
}

// ─── DELETE ───────────────────────────────────────────────────────────────────
if ($method === 'DELETE') {
    $id = (int)($_GET['id'] ?? 0);
    if (!$id) sendResponse(400, false, "User ID is required.");

    // Prevent admin from deleting themselves
    if ($id === (int)$authUser['user_id']) {
        sendResponse(403, false, "You cannot delete your own account.");
    }

    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
    $stmt->execute([$id]);

    if ($stmt->rowCount() === 0) sendResponse(404, false, "User not found.");

    sendResponse(200, true, "User deleted.");
}

sendResponse(405, false, "Method not allowed.");