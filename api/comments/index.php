<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/response.php';
require_once __DIR__ . '/../../middleware/auth.php';

setCorsHeaders();

$method = $_SERVER['REQUEST_METHOD'];
$pdo    = getConnection();

// ─── GET ──────────────────────────────────────────────────────────────────────
if ($method === 'GET') {

    // Public: get approved comments for a specific post
    if (!empty($_GET['post_id'])) {
        $stmt = $pdo->prepare("
            SELECT id, name, message, created_at
            FROM comments
            WHERE post_id = ? AND status = 'approved'
            ORDER BY created_at ASC
        ");
        $stmt->execute([(int)$_GET['post_id']]);
        sendResponse(200, true, "Comments fetched.", $stmt->fetchAll());
    }

    // Admin: list all comments by status
    requireAdmin();

    $status = in_array($_GET['status'] ?? '', ['pending', 'approved', 'deleted'])
        ? $_GET['status']
        : 'pending';

    $stmt = $pdo->prepare("
        SELECT c.*, p.title AS post_title
        FROM comments c
        LEFT JOIN posts p ON c.post_id = p.id
        WHERE c.status = ?
        ORDER BY c.created_at DESC
    ");
    $stmt->execute([$status]);
    sendResponse(200, true, "Comments fetched.", $stmt->fetchAll());
}

// ─── POST (Submit Comment) ────────────────────────────────────────────────────
if ($method === 'POST') {
    $body    = getJsonBody();
    $post_id = (int)($body['post_id'] ?? 0);
    $name    = htmlspecialchars(trim($body['name']    ?? ''), ENT_QUOTES, 'UTF-8');
    $email   = trim($body['email']   ?? '');
    $message = htmlspecialchars(trim($body['message'] ?? ''), ENT_QUOTES, 'UTF-8');

    if (!$post_id || empty($name) || empty($email) || empty($message)) {
        sendResponse(400, false, "post_id, name, email and message are required.");
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        sendResponse(400, false, "Invalid email format.");
    }

    // Check post exists and is published
    $check = $pdo->prepare("SELECT id FROM posts WHERE id = ? AND status = 'published'");
    $check->execute([$post_id]);
    if (!$check->fetch()) {
        sendResponse(404, false, "Post not found.");
    }

    $stmt = $pdo->prepare("
        INSERT INTO comments (post_id, name, email, message, status)
        VALUES (?, ?, ?, ?, 'pending')
    ");
    $stmt->execute([$post_id, $name, $email, $message]);

    sendResponse(201, true, "Comment submitted and is awaiting approval.", [
        "comment_id" => (int)$pdo->lastInsertId()
    ]);
}

// ─── PUT (Approve Comment) ────────────────────────────────────────────────────
if ($method === 'PUT') {
    requireAdmin();

    $id = (int)($_GET['id'] ?? 0);
    if (!$id) sendResponse(400, false, "Comment ID is required.");

    $stmt = $pdo->prepare("UPDATE comments SET status = 'approved' WHERE id = ?");
    $stmt->execute([$id]);

    if ($stmt->rowCount() === 0) {
        sendResponse(404, false, "Comment not found.");
    }

    sendResponse(200, true, "Comment approved.");
}

// ─── DELETE ───────────────────────────────────────────────────────────────────
if ($method === 'DELETE') {
    requireAdmin();

    $id = (int)($_GET['id'] ?? 0);
    if (!$id) sendResponse(400, false, "Comment ID is required.");

    $stmt = $pdo->prepare("DELETE FROM comments WHERE id = ?");
    $stmt->execute([$id]);

    if ($stmt->rowCount() === 0) {
        sendResponse(404, false, "Comment not found.");
    }

    sendResponse(200, true, "Comment deleted.");
}

sendResponse(405, false, "Method not allowed.");