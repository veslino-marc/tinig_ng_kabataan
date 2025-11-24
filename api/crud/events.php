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
    $stmt = $conn->query("SELECT e.*, u.username FROM event e LEFT JOIN user u ON e.created_by = u.user_id ORDER BY e.date_start DESC");
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
} elseif ($method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $event_id = generateID($conn, 'event', 'event_id');
    $stmt = $conn->prepare("INSERT INTO event (event_id, title, description, date_start, date_end, location, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$event_id, $data['title'], $data['description'], $data['date_start'], $data['date_end'], $data['location'], $_SESSION['user_id']]);
    echo json_encode(['success' => true]);
} elseif ($method === 'PUT') {
    $data = json_decode(file_get_contents('php://input'), true);
    $stmt = $conn->prepare("UPDATE event SET title=?, description=?, date_start=?, date_end=?, location=? WHERE event_id=?");
    $stmt->execute([$data['title'], $data['description'], $data['date_start'], $data['date_end'], $data['location'], $data['event_id']]);
    echo json_encode(['success' => true]);
} elseif ($method === 'DELETE') {
    $id = json_decode(file_get_contents('php://input'), true)['event_id'] ?? $_GET['id'];
    $conn->prepare("DELETE FROM event WHERE event_id = ?")->execute([$id]);
    echo json_encode(['success' => true]);
}
