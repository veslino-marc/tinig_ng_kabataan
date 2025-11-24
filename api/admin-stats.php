<?php
// admin-stats.php
require '../config.php';
session_start();
if ($_SESSION['role'] !== 'Admin') die(json_encode(['error' => 'Unauthorized']));

$users = $conn->query("SELECT COUNT(*) FROM user")->fetchColumn();
$residents = $conn->query("SELECT COUNT(*) FROM resident_information")->fetchColumn();
$concerns = $conn->query("SELECT COUNT(*) FROM concern")->fetchColumn();
$events = $conn->query("SELECT COUNT(*) FROM event")->fetchColumn();

echo json_encode(compact('users', 'residents', 'concerns', 'events'));
