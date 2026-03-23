<?php
/**
 * GET /api/blog/index.php
 * Public: list all published posts
 * with tag filter, search and pagination.
 *
 * Query params:
 * ?page=1
 * ?tag_id=2
 * ?search=keyword
 */

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/response.php';

setCorsHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    sendResponse(405, false, "Method not allowed. Use GET.");
}

$pdo    = getConnection();
$page   = max(1, (int)($_GET['page']   ?? 1));
$limit  = POSTS_PER_PAGE;
$offset = ($page - 1) * $limit;
$tag_id = !empty($_GET['tag_id']) ? (int)$_GET['tag_id'] : null;
$search = !empty($_GET['search']) ? trim($_GET['search']) : null;

// Build WHERE conditions
$where  = ["p.status = 'published'"];
$params = [];

if ($tag_id) {
    $where[]  = "p.tag_id = ?";
    $params[] = $tag_id;
}

if ($search) {
    $where[]  = "(p.title LIKE ? OR p.body LIKE ?)";
    $searchWild = '%' . $search . '%';
    $params[] = $searchWild;
    $params[] = $searchWild;
}

$whereSQL = "WHERE " . implode(' AND ', $where);

// Total count for pagination
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM posts p $whereSQL");
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();

// Fetch posts
$stmt = $pdo->prepare("
    SELECT
        p.id,
        p.title,
        p.slug,
        LEFT(p.body, 150) AS excerpt,
        p.created_at,
        u.name AS author_name,
        t.id   AS tag_id,
        t.name AS tag_name,
        (
            SELECT COUNT(*)
            FROM comments c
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
$posts = $stmt->fetchAll();

// Fetch all tags for filter UI
$tagsStmt = $pdo->query("
    SELECT t.id, t.name, COUNT(p.id) AS post_count
    FROM tags t
    LEFT JOIN posts p ON t.id = p.tag_id
    AND p.status = 'published'
    GROUP BY t.id
    HAVING post_count > 0
    ORDER BY t.name ASC
");

sendResponse(200, true, "Blog posts fetched.", [
    "posts"         => $posts,
    "tags"          => $tagsStmt->fetchAll(),
    "total"         => $total,
    "page"          => $page,
    "total_pages"   => (int)ceil($total / $limit),
    "per_page"      => $limit,
    "active_tag"    => $tag_id,
    "active_search" => $search,
]);
