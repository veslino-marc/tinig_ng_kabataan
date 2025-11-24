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
    $stmt = $conn->query("SELECT r.*, u.username FROM resident_information r LEFT JOIN user u ON r.user_id = u.user_id ORDER BY r.created_at DESC");
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
} elseif ($method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $age = date_diff(date_create($data['birth_date']), date_create())->y;
    $resident_id = generateID($conn, 'resident_information', 'resident_id');

    $stmt = $conn->prepare("INSERT INTO resident_information 
        (resident_id, user_id, first_name, last_name, middle_name, gender, birth_date, age, civil_status, address, purok, email, contact_number)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([
        $resident_id,
        $data['user_id'],
        $data['first_name'],
        $data['last_name'],
        $data['middle_name'],
        $data['gender'],
        $data['birth_date'],
        $age,
        $data['civil_status'],
        $data['address'],
        $data['purok'],
        $data['email'],
        $data['contact_number']
    ]);
    echo json_encode(['success' => true]);
} elseif ($method === 'PUT') {
    $data = json_decode(file_get_contents('php://input'), true);
    $age = date_diff(date_create($data['birth_date']), date_create())->y;

    $stmt = $conn->prepare("UPDATE resident_information SET 
        user_id=?, first_name=?, last_name=?, middle_name=?, gender=?, birth_date=?, age=?, civil_status=?, address=?, purok=?, email=?, contact_number=?
        WHERE resident_id=?");
    $stmt->execute([
        $data['user_id'],
        $data['first_name'],
        $data['last_name'],
        $data['middle_name'],
        $data['gender'],
        $data['birth_date'],
        $age,
        $data['civil_status'],
        $data['address'],
        $data['purok'],
        $data['email'],
        $data['contact_number'],
        $data['resident_id']
    ]);
    echo json_encode(['success' => true]);
} elseif ($method === 'DELETE') {
    $id = json_decode(file_get_contents('php://input'), true)['resident_id'] ?? $_GET['id'];
    $conn->prepare("DELETE FROM resident_information WHERE resident_id = ?")->execute([$id]);
    echo json_encode(['success' => true]);
}
