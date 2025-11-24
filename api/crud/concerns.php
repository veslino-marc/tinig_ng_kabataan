<?php
require '../../config.php';
session_start();

$method = $_SERVER['REQUEST_METHOD'];

// Allow users to create their own concerns
if ($method === 'POST' && !isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Login required']);
    exit;
}
if (in_array($method, ['GET', 'PUT', 'DELETE']) && ($_SESSION['role'] ?? '') !== 'Admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

if ($method === 'GET') {
    $stmt = $conn->query("SELECT c.*, u.username, o.position FROM concern c 
                         LEFT JOIN user u ON c.user_id = u.user_id 
                         LEFT JOIN barangay_official o ON c.assigned_official_id = o.official_id 
                         ORDER BY c.submitted_at DESC");
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
} elseif ($method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $concern_id = generateID($conn, 'concern', 'concern_id');
    $user_id = $_SESSION['user_id'];

    $stmt = $conn->prepare("INSERT INTO concern (concern_id, user_id, assigned_official_id, title, description, status) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([$concern_id, $user_id, $data['assigned_official_id'] ?? null, $data['title'], $data['description'], 'pending']);
    echo json_encode(['success' => true, 'concern_id' => $concern_id]);
} elseif ($method === 'PUT') {
    $data = json_decode(file_get_contents('php://input'), true);
    $stmt = $conn->prepare("UPDATE concern SET assigned_official_id=?, title=?, description=?, status=?, resolved_at=? WHERE concern_id=?");
    $resolved_at = ($data['status'] === 'resolved') ? date('Y-m-d H:i:s') : null;
    $stmt->execute([$data['assigned_official_id'], $data['title'], $data['description'], $data['status'], $resolved_at, $data['concern_id']]);
    echo json_encode(['success' => true]);
} elseif ($method === 'DELETE') {
    $id = json_decode(file_get_contents('php://input'), true)['concern_id'] ?? $_GET['id'];
    $conn->prepare("DELETE FROM concern WHERE concern_id = ?")->execute([$id]);
    echo json_encode(['success' => true]);
}
