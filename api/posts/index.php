<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/response.php';
require_once __DIR__ . '/../../middleware/auth.php';

setCorsHeaders();

$method = $_SERVER['REQUEST_METHOD'];
if ($method === 'POST' && !empty($_GET['id'])) {
    $method = 'PUT';
}
$pdo    = getConnection();

// ─── GET ──────────────────────────────────────────────────
if ($method === 'GET') {

    if (!empty($_GET['id'])) {
        $stmt = $pdo->prepare("
            SELECT p.*, u.name AS author_name, t.name AS tag_name
            FROM posts p
            LEFT JOIN users u ON p.author_id = u.id
            LEFT JOIN tags  t ON p.tag_id    = t.id
            WHERE p.id = ? AND p.status = 'published'
        ");
        $stmt->execute([(int)$_GET['id']]);
        $post = $stmt->fetch();
        if (!$post) sendResponse(404, false, "Post not found.");
        sendResponse(200, true, "Post fetched.", $post);
    }

    if (!empty($_GET['slug'])) {
        $stmt = $pdo->prepare("
            SELECT p.*, u.name AS author_name, t.name AS tag_name
            FROM posts p
            LEFT JOIN users u ON p.author_id = u.id
            LEFT JOIN tags  t ON p.tag_id    = t.id
            WHERE p.slug = ? AND p.status = 'published'
        ");
        $stmt->execute([trim($_GET['slug'])]);
        $post = $stmt->fetch();
        if (!$post) sendResponse(404, false, "Post not found.");
        sendResponse(200, true, "Post fetched.", $post);
    }

    $page   = max(1, (int)($_GET['page'] ?? 1));
    $limit  = POSTS_PER_PAGE;
    $offset = ($page - 1) * $limit;
    $tag_id = !empty($_GET['tag_id']) ? (int)$_GET['tag_id'] : null;
    $search = !empty($_GET['search']) ? '%' . trim($_GET['search']) . '%' : null;

    $where  = ["p.status = 'published'"];
    $params = [];

    if ($tag_id) { $where[] = "p.tag_id = ?"; $params[] = $tag_id; }
    if ($search) { $where[] = "(p.title LIKE ? OR p.body LIKE ?)"; $params[] = $search; $params[] = $search; }

    $whereSQL = implode(' AND ', $where);

    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM posts p WHERE $whereSQL");
    $countStmt->execute($params);
    $total = (int)$countStmt->fetchColumn();

    $stmt = $pdo->prepare("
        SELECT p.id, p.title, p.slug, p.image,
               LEFT(p.body, 150) AS excerpt,
               p.status, p.created_at,
               u.name AS author_name, t.name AS tag_name
        FROM posts p
        LEFT JOIN users u ON p.author_id = u.id
        LEFT JOIN tags  t ON p.tag_id    = t.id
        WHERE $whereSQL
        ORDER BY p.created_at DESC
        LIMIT ? OFFSET ?
    ");
    $stmt->execute(array_merge($params, [$limit, $offset]));

    sendResponse(200, true, "Posts fetched.", [
        "posts"       => $stmt->fetchAll(),
        "total"       => $total,
        "page"        => $page,
        "total_pages" => (int)ceil($total / $limit),
    ]);
}

// ─── POST (Create with image upload) ─────────────────────
if ($method === 'POST') {
    $authUser = requireAdmin();

    // Read from $_POST because we are using multipart/form-data
    $title  = trim($_POST['title']  ?? '');
    $text   = trim($_POST['body']   ?? '');
    $tag_id = !empty($_POST['tag_id']) ? (int)$_POST['tag_id'] : null;
    $status = in_array($_POST['status'] ?? '', ['draft', 'published'])
              ? $_POST['status'] : 'draft';

    if (empty($title) || empty($text)) {
        sendResponse(400, false, "Title and body are required.");
    }

    // Handle image upload
    $imagePath = null;
    if (!empty($_FILES['image']['name'])) {
        $allowed   = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $ext       = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));

        if (!in_array($ext, $allowed)) {
            sendResponse(400, false, "Only jpg, jpeg, png, gif, webp allowed.");
        }

        if ($_FILES['image']['size'] > 5 * 1024 * 1024) {
            sendResponse(400, false, "Image must be less than 5MB.");
        }

        $filename  = uniqid('post_') . '.' . $ext;
        $uploadDir = __DIR__ . '/../../uploads/posts/';
        $uploadPath = $uploadDir . $filename;

        if (!move_uploaded_file($_FILES['image']['tmp_name'], $uploadPath)) {
            sendResponse(500, false, "Failed to upload image.");
        }

        $imagePath = 'uploads/posts/' . $filename;
    }

    // Generate slug
    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title), '-'));
    $base = $slug; $i = 1;
    while (true) {
        $check = $pdo->prepare("SELECT id FROM posts WHERE slug = ?");
        $check->execute([$slug]);
        if (!$check->fetch()) break;
        $slug = "$base-$i"; $i++;
    }

    $stmt = $pdo->prepare("
        INSERT INTO posts (title, slug, image, body, tag_id, author_id, status)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([$title, $slug, $imagePath, $text, $tag_id, $authUser['user_id'], $status]);

    sendResponse(201, true, "Post created.", [
        "post_id" => (int)$pdo->lastInsertId(),
        "slug"    => $slug,
        "status"  => $status,
        "image"   => $imagePath,
    ]);
}

// ─── PUT (Update) ─────────────────────────────────────────
if ($method === 'PUT') {
    $authUser = requireAdmin();

    $id = (int)($_GET['id'] ?? 0);
    if (!$id) sendResponse(400, false, "Post ID is required.");

    $stmt = $pdo->prepare("SELECT * FROM posts WHERE id = ? AND status != 'deleted'");
    $stmt->execute([$id]);
    $existing = $stmt->fetch();
    if (!$existing) sendResponse(404, false, "Post not found.");

    $title  = trim($_POST['title']  ?? $existing['title']);
    $text   = trim($_POST['body']   ?? $existing['body']);
    $tag_id = array_key_exists('tag_id', $_POST)
              ? ($_POST['tag_id'] ? (int)$_POST['tag_id'] : null)
              : $existing['tag_id'];
    $status = in_array($_POST['status'] ?? '', ['draft', 'published'])
              ? $_POST['status'] : $existing['status'];

// Handle new image upload
    $imagePath = $existing['image'];

    // Handle image removal
    if (!empty($_POST['remove_image'])) {
        if ($existing['image']) {
            $oldPath = __DIR__ . '/../../../' . $existing['image'];
            if (file_exists($oldPath)) unlink($oldPath);
        }
        $imagePath = null;
    }

    if (!empty($_FILES['image']['name'])) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $ext     = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));

        if (!in_array($ext, $allowed)) {
            sendResponse(400, false, "Only jpg, jpeg, png, gif, webp allowed.");
        }

        if ($_FILES['image']['size'] > 5 * 1024 * 1024) {
            sendResponse(400, false, "Image must be less than 5MB.");
        }

        // Delete old image if exists
        if ($existing['image']) {
            $oldPath = __DIR__ . '/../../../' . $existing['image'];
            if (file_exists($oldPath)) unlink($oldPath);
        }

        $filename   = uniqid('post_') . '.' . $ext;
        $uploadDir = __DIR__ . '/../../uploads/posts/';
        $uploadPath = $uploadDir . $filename;

        if (!move_uploaded_file($_FILES['image']['tmp_name'], $uploadPath)) {
            sendResponse(500, false, "Failed to upload image.");
        }

        $imagePath = 'uploads/posts/' . $filename;
    }

    // Regenerate slug if title changed
    $slug = $existing['slug'];
    if ($title !== $existing['title']) {
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title), '-'));
        $base = $slug; $i = 1;
        while (true) {
            $check = $pdo->prepare("SELECT id FROM posts WHERE slug = ? AND id != ?");
            $check->execute([$slug, $id]);
            if (!$check->fetch()) break;
            $slug = "$base-$i"; $i++;
        }
    }

    $stmt = $pdo->prepare("
        UPDATE posts SET title=?, slug=?, image=?, body=?, tag_id=?, status=?
        WHERE id=?
    ");
    $stmt->execute([$title, $slug, $imagePath, $text, $tag_id, $status, $id]);

    sendResponse(200, true, "Post updated.", [
        "post_id" => $id,
        "slug"    => $slug,
        "image"   => $imagePath,
    ]);
}

// ─── DELETE ───────────────────────────────────────────────
if ($method === 'DELETE') {
    requireAdmin();
    $id = (int)($_GET['id'] ?? 0);
    if (!$id) sendResponse(400, false, "Post ID is required.");

    $stmt = $pdo->prepare("UPDATE posts SET status = 'deleted' WHERE id = ?");
    $stmt->execute([$id]);

    if ($stmt->rowCount() === 0) sendResponse(404, false, "Post not found.");
    sendResponse(200, true, "Post deleted.");
}

sendResponse(405, false, "Method not allowed.");