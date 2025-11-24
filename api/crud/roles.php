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
    $stmt = $conn->query("SELECT * FROM role ORDER BY role_name");
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
} elseif ($method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $role_id = generateID($conn, 'role', 'role_id');
    $stmt = $conn->prepare("INSERT INTO role (role_id, role_name, role_description) VALUES (?, ?, ?)");
    $stmt->execute([$role_id, $data['role_name'], $data['role_description']]);
    echo json_encode(['success' => true, 'role_id' => $role_id]);
} elseif ($method === 'PUT') {
    $data = json_decode(file_get_contents('php://input'), true);
    $stmt = $conn->prepare("UPDATE role SET role_name=?, role_description=? WHERE role_id=?");
    $stmt->execute([$data['role_name'], $data['role_description'], $data['role_id']]);
    echo json_encode(['success' => true]);
} elseif ($method === 'DELETE') {
    $id = json_decode(file_get_contents('php://input'), true)['role_id'] ?? $_GET['id'];
    $conn->prepare("DELETE FROM role WHERE role_id = ?")->execute([$id]);
    echo json_encode(['success' => true]);
}
