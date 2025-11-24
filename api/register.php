<?php
require '../config.php';
header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true);

$required = ['username', 'password', 'email', 'first_name', 'last_name', 'birth_date', 'role'];
foreach ($required as $field) {
    if (empty($input[$field])) {
        echo json_encode(['success' => false, 'message' => "Missing $field"]);
        exit;
    }
}

// Check duplicate
$stmt = $conn->prepare("SELECT user_id FROM user WHERE username = ? OR email = ?");
$stmt->execute([$input['username'], $input['email']]);
if ($stmt->rowCount() > 0) {
    echo json_encode(['success' => false, 'message' => 'Username or email already taken']);
    exit;
}

// Role
$roleMap = ['Citizen' => 'A person who lives in the community', 'SK Kagawad' => 'An elected youth council member', 'Chairman' => 'The leader responsible for overseeing barangay operations'];
$roleName = $input['role'];
$description = $roleMap[$roleName] ?? 'User';

// Get or create role
$stmt = $conn->prepare("SELECT role_id FROM role WHERE role_name = ?");
$stmt->execute([$roleName]);
if ($stmt->rowCount() == 0) {
    $role_id = generateID($conn, 'role', 'role_id');
    $conn->prepare("INSERT INTO role (role_id, role_name, role_description) VALUES (?, ?, ?)")->execute([$role_id, $roleName, $description]);
} else {
    $role_id = $stmt->fetchColumn();
}

// Create user
$user_id = generateID($conn, 'user', 'user_id');
$hash = password_hash($input['password'], PASSWORD_DEFAULT);

$stmt = $conn->prepare("INSERT INTO user (user_id, role_id, username, password_hash, email, phone, status) VALUES (?, ?, ?, ?, ?, ?, 'active')");
$stmt->execute([$user_id, $role_id, $input['username'], $hash, $input['email'], $input['contact_number']]);

// Age
$age = date_diff(date_create($input['birth_date']), date_create('today'))->y;

// Resident info
$res_id = $user_id; // reuse as resident_id or generate new
$stmt = $conn->prepare("INSERT INTO resident_information (resident_id, user_id, first_name, last_name, middle_name, gender, birth_date, age, civil_status, address, purok, email, contact_number) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
$stmt->execute([
    $res_id,
    $user_id,
    $input['first_name'],
    $input['last_name'],
    $input['middle_name'] ?? null,
    $input['gender'],
    $input['birth_date'],
    $age,
    $input['civil_status'],
    $input['address'],
    $input['purok'] ?? null,
    $input['email'],
    $input['contact_number']
]);

echo json_encode(['success' => true, 'message' => 'Registration successful!']);
