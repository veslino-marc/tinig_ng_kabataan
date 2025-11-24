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
    $stmt = $conn->query("SELECT o.*, u.username, r.role_name FROM barangay_official o 
                         LEFT JOIN user u ON o.user_id = u.user_id 
                         LEFT JOIN role r ON u.role_id = r.role_id");
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
} elseif ($method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $official_id = generateID($conn, 'barangay_official', 'official_id');
    $stmt = $conn->prepare("INSERT INTO barangay_official (official_id, user_id, position, term_start, term_end, status) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([$official_id, $data['user_id'], $data['position'], $data['term_start'], $data['term_end'], $data['status']]);
    echo json_encode(['success' => true]);
} elseif ($method === 'PUT') {
    $data = json_decode(file_get_contents('php://input'), true);
    $stmt = $conn->prepare("UPDATE barangay_official SET user_id=?, position=?, term_start=?, term_end=?, status=? WHERE official_id=?");
    $stmt->execute([$data['user_id'], $data['position'], $data['term_start'], $data['term_end'], $data['status'], $data['official_id']]);
    echo json_encode(['success' => true]);
} elseif ($method === 'DELETE') {
    $id = json_decode(file_get_contents('php://input'), true)['official_id'] ?? $_GET['id'];
    $conn->prepare("DELETE FROM barangay_official WHERE official_id = ?")->execute([$id]);
    echo json_encode(['success' => true]);
}
