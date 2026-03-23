<?php
/**
 * Admin Posts API
 *
 * GET    /api/admin/posts.php              → List all posts
 * DELETE /api/admin/posts.php?id=1         → Soft delete
 * PUT    /api/admin/posts.php?id=1&restore=1 → Restore deleted post
 */

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/response.php';
require_once __DIR__ . '/../../middleware/auth.php';

setCorsHeaders();

$method = $_SERVER['REQUEST_METHOD'];
$pdo    = getConnection();

requireAdmin();

// ─── GET ──────────────────────────────────────────────────
if ($method === 'GET') {
    $page   = max(1, (int)($_GET['page']   ?? 1));
    $limit  = ADMIN_POSTS_PAGE;
    $offset = ($page - 1) * $limit;

    $allowedStatuses = ['draft', 'published', 'deleted'];
    $status = in_array($_GET['status'] ?? '', $allowedStatuses)
        ? $_GET['status']
        : null;

    $search = !empty($_GET['search'])
        ? '%' . trim($_GET['search']) . '%'
        : null;

    $where  = [];
    $params = [];

    if ($status) {
        $where[]  = "p.status = ?";
        $params[] = $status;
    } else {
        $where[] = "p.status != 'deleted'";
    }

    if ($search) {
        $where[]  = "p.title LIKE ?";
        $params[] = $search;
    }

    $whereSQL = $where ? "WHERE " . implode(' AND ', $where) : '';

    // Total count
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM posts p $whereSQL");
    $countStmt->execute($params);
    $total = (int)$countStmt->fetchColumn();

    // Fetch posts
    $stmt = $pdo->prepare("
        SELECT p.id, p.title, p.slug, p.status,
               p.created_at, p.updated_at,
               u.name AS author_name,
               t.name AS tag_name,
               (
                   SELECT COUNT(*) FROM comments c
                   WHERE c.post_id = p.id
                   AND c.status = 'approved'
               ) AS comment_count
        FROM posts p
        LEFT JOIN users u ON p.author_id = u.id
        LEFT JOIN tags  t ON p.tag_id    = t.id
        $whereSQL
        ORDER BY p.created_at DESC
        LIMIT ? OFFSET ?
    ");
    $stmt->execute(array_merge($params, [$limit, $offset]));

    sendResponse(200, true, "Admin posts fetched.", [
        "posts"       => $stmt->fetchAll(),
        "total"       => $total,
        "page"        => $page,
        "total_pages" => (int)ceil($total / $limit),
        "per_page"    => $limit,
    ]);
}

// ─── DELETE (Soft Delete) ─────────────────────────────────
if ($method === 'DELETE') {
    $id = (int)($_GET['id'] ?? 0);
    if (!$id) sendResponse(400, false, "Post ID required.");

    $stmt = $pdo->prepare("
        UPDATE posts SET status = 'deleted'
        WHERE id = ? AND status != 'deleted'
    ");
    $stmt->execute([$id]);

    if ($stmt->rowCount() === 0) {
        sendResponse(404, false, "Post not found or already deleted.");
    }

    sendResponse(200, true, "Post deleted successfully.");
}

// ─── PUT (Restore) ────────────────────────────────────────
if ($method === 'PUT') {
    $id      = (int)($_GET['id']      ?? 0);
    $restore = (int)($_GET['restore'] ?? 0);

    if (!$id) sendResponse(400, false, "Post ID required.");

    if ($restore) {
        $stmt = $pdo->prepare("
            UPDATE posts SET status = 'draft'
            WHERE id = ? AND status = 'deleted'
        ");
        $stmt->execute([$id]);

        if ($stmt->rowCount() === 0) {
            sendResponse(404, false, "Post not found or not deleted.");
        }

        sendResponse(200, true, "Post restored to draft.");
    }

    sendResponse(400, false, "Use ?restore=1 to restore a post.");
}

sendResponse(405, false, "Method not allowed.");
