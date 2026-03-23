<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/response.php';
require_once __DIR__ . '/../../middleware/auth.php';

setCorsHeaders();

$method = $_SERVER['REQUEST_METHOD'];
$pdo    = getConnection();

// ─── GET ──────────────────────────────────────────────────────────────────────
if ($method === 'GET') {
    $stmt = $pdo->query("
        SELECT t.id, t.name, COUNT(p.id) AS post_count
        FROM tags t
        LEFT JOIN posts p ON t.id = p.tag_id AND p.status = 'published'
        GROUP BY t.id
        ORDER BY t.name ASC
    ");
    sendResponse(200, true, "Tags fetched.", $stmt->fetchAll());
}

// ─── POST (Create) ────────────────────────────────────────────────────────────
if ($method === 'POST') {
    requireAdmin();

    $body = getJsonBody();
    $name = trim($body['name'] ?? '');

    if (empty($name)) {
        sendResponse(400, false, "Tag name is required.");
    }

    // Check if tag already exists
    $check = $pdo->prepare("SELECT id FROM tags WHERE name = ?");
    $check->execute([$name]);
    if ($check->fetch()) {
        sendResponse(409, false, "Tag already exists.");
    }

    $stmt = $pdo->prepare("INSERT INTO tags (name) VALUES (?)");
    $stmt->execute([$name]);

    sendResponse(201, true, "Tag created.", [
        "tag_id" => (int)$pdo->lastInsertId(),
        "name"   => $name,
    ]);
}

// ─── DELETE ───────────────────────────────────────────────────────────────────
if ($method === 'DELETE') {
    requireAdmin();

    $id = (int)($_GET['id'] ?? 0);
    if (!$id) sendResponse(400, false, "Tag ID is required.");

    $stmt = $pdo->prepare("DELETE FROM tags WHERE id = ?");
    $stmt->execute([$id]);

    if ($stmt->rowCount() === 0) {
        sendResponse(404, false, "Tag not found.");
    }

    sendResponse(200, true, "Tag deleted.");
}

sendResponse(405, false, "Method not allowed.");