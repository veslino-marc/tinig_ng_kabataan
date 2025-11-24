<?php
// user-stats.php
require '../config.php';
session_start();
if (!isset($_SESSION['user_id'])) die(json_encode(['error' => 'Unauthorized']));

$user_id = $_SESSION['user_id'];
$my_concerns = $conn->prepare("SELECT COUNT(*) FROM concern WHERE user_id = ?");
$my_concerns->execute([$user_id]);
$upcoming = $conn->query("SELECT COUNT(*) FROM event WHERE date_start > NOW()")->fetchColumn();

echo json_encode(['my_concerns' => $my_concerns->fetchColumn(), 'upcoming_events' => $upcoming]);
