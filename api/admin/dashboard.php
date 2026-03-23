<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/response.php';
require_once __DIR__ . '/../../middleware/auth.php';

setCorsHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    sendResponse(405, false, "Method not allowed. Use GET.");
}

requireAdmin();

$pdo = getConnection();

// Count all stats
$stats = [
    'total_posts'      => (int)$pdo->query("SELECT COUNT(*) FROM posts WHERE status != 'deleted'")->fetchColumn(),
    'published_posts'  => (int)$pdo->query("SELECT COUNT(*) FROM posts WHERE status = 'published'")->fetchColumn(),
    'draft_posts'      => (int)$pdo->query("SELECT COUNT(*) FROM posts WHERE status = 'draft'")->fetchColumn(),
    'total_users'      => (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn(),
    'total_tags'       => (int)$pdo->query("SELECT COUNT(*) FROM tags")->fetchColumn(),
    'pending_comments' => (int)$pdo->query("SELECT COUNT(*) FROM comments WHERE status = 'pending'")->fetchColumn(),
    'total_comments'   => (int)$pdo->query("SELECT COUNT(*) FROM comments WHERE status = 'approved'")->fetchColumn(),
];

// Get 5 most recent posts
$stmt = $pdo->query("
    SELECT p.id, p.title, p.slug, p.status, p.created_at,
           u.name AS author_name
    FROM posts p
    LEFT JOIN users u ON p.author_id = u.id
    WHERE p.status != 'deleted'
    ORDER BY p.created_at DESC
    LIMIT 5
");
$stats['recent_posts'] = $stmt->fetchAll();

sendResponse(200, true, "Dashboard stats fetched.", $stats);