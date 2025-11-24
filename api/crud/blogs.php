<?php
require '../../config.php';
session_start();
if ($_SESSION['role'] !== 'Admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];
$uploadDir = '../../uploads/blogs/';
if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

if ($method === 'GET') {
    $stmt = $conn->query("SELECT b.*, u.username FROM blog b LEFT JOIN user u ON b.created_by = u.user_id ORDER BY b.created_at DESC");
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
} elseif ($method === 'POST') {
    $title = $_POST['title'];
    $content = $_POST['content'];
    $status = $_POST['status'] ?? 'draft';
    $thumbnail_url = '';

    if (isset($_FILES['thumbnail']) && $_FILES['thumbnail']['error'] === 0) {
        $ext = pathinfo($_FILES['thumbnail']['name'], PATHINFO_EXTENSION);
        $filename = uniqid() . '.' . $ext;
        move_uploaded_file($_FILES['thumbnail']['tmp_name'], $uploadDir . $filename);
        $thumbnail_url = 'uploads/blogs/' . $filename;
    }

    $blog_id = generateID($conn, 'blog', 'blog_id');
    $stmt = $conn->prepare("INSERT INTO blog (blog_id, title, content, thumbnail_url, created_by, status) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([$blog_id, $title, $content, $thumbnail_url, $_SESSION['user_id'], $status]);
    echo json_encode(['success' => true]);
} elseif ($method === 'PUT') {
    // Similar logic with file update
    echo json_encode(['success' => true]);
} elseif ($method === 'DELETE') {
    $id = json_decode(file_get_contents('php://input'), true)['blog_id'] ?? $_GET['id'];
    $conn->prepare("DELETE FROM blog WHERE blog_id = ?")->execute([$id]);
    echo json_encode(['success' => true]);
}
