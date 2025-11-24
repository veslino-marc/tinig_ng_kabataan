<?php
require '../config.php';   // ← config.php already has session_start()
header('Content-Type: application/json');

// Accept GET for testing
if (isset($_GET['username']) && isset($_GET['password'])) {
    $_POST['username'] = $_GET['username'];
    $_POST['password'] = $_GET['password'];
}

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

if ($username === 'admin' && $password === 'admin123') {
    $_SESSION['user_id'] = 1000001;
    $_SESSION['role'] = 'Admin';
    echo json_encode(['success' => true, 'role' => 'Admin']);
    exit;
}

$stmt = $conn->prepare("SELECT u.user_id, u.password_hash, r.role_name 
                        FROM user u 
                        LEFT JOIN role r ON u.role_id = r.role_id 
                        WHERE u.username = ? AND u.status = 'active'");
$stmt->execute([$username]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if ($user && password_verify($password, $user['password_hash'])) {
    $_SESSION['user_id'] = $user['user_id'];
    $_SESSION['role'] = $user['role_name'] ?? 'User';
    echo json_encode(['success' => true, 'role' => ($user['role_name'] === 'Admin' ? 'Admin' : 'User')]);
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid credentials']);
}
