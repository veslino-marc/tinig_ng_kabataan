<?php
require '../../config.php';
session_start();
if ($_SESSION['role'] !== 'Admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $stmt = $conn->query("SELECT t.*, a.username as assigner, b.username as assignee FROM task t 
                         LEFT JOIN user a ON t.assigned_by = a.user_id 
                         LEFT JOIN barangay_official o ON t.assigned_to = o.official_id
                         LEFT JOIN user b ON o.user_id = b.user_id");
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
} elseif ($method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $task_id = generateID($conn, 'task', 'task_id');
    $stmt = $conn->prepare("INSERT INTO task (task_id, assigned_by, assigned_to, title, description, status, deadline) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$task_id, $_SESSION['user_id'], $data['assigned_to'], $data['title'], $data['description'], $data['status'], $data['deadline']]);
    echo json_encode(['success' => true]);
} elseif ($method === 'PUT') {
    $data = json_decode(file_get_contents('php://input'), true);
    $stmt = $conn->prepare("UPDATE task SET assigned_to=?, title=?, description=?, status=?, deadline=? WHERE task_id=?");
    $stmt->execute([$data['assigned_to'], $data['title'], $data['description'], $data['status'], $data['deadline'], $data['task_id']]);
    echo json_encode(['success' => true]);
} elseif ($method === 'DELETE') {
    $id = json_decode(file_get_contents('php://input'), true)['task_id'] ?? $_GET['id'];
    $conn->prepare("DELETE FROM task WHERE task_id = ?")->execute([$id]);
    echo json_encode(['success' => true]);
}
