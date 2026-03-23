<?php
/**
 * GET /api/blog/post.php?slug=my-post-slug
 * Public: fetch a single published post by slug.
 * Also returns approved comments + 3 related posts.
 */

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/response.php';

setCorsHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    sendResponse(405, false, "Method not allowed. Use GET.");
}

$slug = trim($_GET['slug'] ?? '');
if (empty($slug)) {
    sendResponse(400, false, "Post slug is required.");
}

$pdo = getConnection();

// Fetch the post
$stmt = $pdo->prepare("
    SELECT p.*, u.name AS author_name,
           t.id AS tag_id, t.name AS tag_name
    FROM posts p
    LEFT JOIN users u ON p.author_id = u.id
    LEFT JOIN tags  t ON p.tag_id    = t.id
    WHERE p.slug = ? AND p.status = 'published'
");
$stmt->execute([$slug]);
$post = $stmt->fetch();

if (!$post) {
    sendResponse(404, false, "Post not found.");
}

// Fetch approved comments for this post
$commentsStmt = $pdo->prepare("
    SELECT id, name, message, created_at
    FROM comments
    WHERE post_id = ? AND status = 'approved'
    ORDER BY created_at ASC
");
$commentsStmt->execute([$post['id']]);
$post['comments'] = $commentsStmt->fetchAll();

// Related posts: same tag, max 3
$relatedStmt = $pdo->prepare("
    SELECT p.id, p.title, p.slug,
           LEFT(p.body, 100) AS excerpt,
           p.created_at, u.name AS author_name
    FROM posts p
    LEFT JOIN users u ON p.author_id = u.id
    WHERE p.tag_id = ? AND p.id != ? AND p.status = 'published'
    ORDER BY p.created_at DESC
    LIMIT 3
");
$relatedStmt->execute([$post['tag_id'], $post['id']]);
$post['related_posts'] = $relatedStmt->fetchAll();

sendResponse(200, true, "Post fetched.", $post);