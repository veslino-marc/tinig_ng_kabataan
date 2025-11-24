<?php
require '../../config.php';
error_reporting(E_ALL);
ini_set('display_errors', 0);        // ← HIDE ALL NOTICES/WARNINGS
@session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Admin') {
    http_response_code(403);
    exit(json_encode(['error' => 'Unauthorized']));
}

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];

try {
    if ($method === 'GET') {
        $stmt = $conn->query("SELECT u.user_id, u.username, u.email, u.phone, u.status, u.created_at, COALESCE(r.role_name, 'No Role') as role_name 
                              FROM user u 
                              LEFT JOIN role r ON u.role_id = r.role_id 
                              ORDER BY u.user_id");
        $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($result);
    } elseif ($method === 'POST') {
        $data = json_decode(file_get_contents('php://input'), true) ?? [];
        $user_id = generateID($conn, 'user', 'user_id');
        $hash = password_hash($data['password'] ?? '123456', PASSWORD_DEFAULT);

        $stmt = $conn->prepare("INSERT INTO user (user_id, role_id, username, password_hash, email, phone, status) 
                                VALUES (?, ?, ?, ?, ?, ?, 'active')");
        $stmt->execute([
            $user_id,
            $data['role_id'] ?? 2,
            $data['username'],
            $hash,
            $data['email'] ?? '',
            $data['phone'] ?? ''
        ]);
        echo json_encode(['success' => true, 'user_id' => $user_id]);
    } elseif ($method === 'PUT') {
        $data = json_decode(file_get_contents('php://input'), true) ?? [];
        $sql = "UPDATE user SET username=?, email=?, phone=?, role_id=?, status=?";
        $params = [$data['username'], $data['email'] ?? '', $data['phone'] ?? '', $data['role_id'], $data['status']];

        if (!empty($data['password'])) {
            $sql .= ", password_hash=?";
            $params[] = password_hash($data['password'], PASSWORD_DEFAULT);
        }
        $sql .= " WHERE user_id=?";
        $params[] = $data['user_id'];

        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        echo json_encode(['success' => true]);
    } elseif ($method === 'DELETE') {
        $input = json_decode(file_get_contents('php://input'), true) ?? [];
        $id = $input['user_id'] ?? null;
        if ($id && $id != 1000001) {  // prevent deleting main admin
            $conn->prepare("DELETE FROM user WHERE user_id = ?")->execute([$id]);
        }
        echo json_encode(['success' => true]);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error']);
}
