<?php
$host = 'localhost';
$dbname = 'tinig_ng_kabataan';
$username = 'root';
$password = '';

try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    http_response_code(500);
    exit('Database connection failed');
}

session_start();

function generateID($conn, $table, $column)
{
    do {
        $id = rand(1000000, 9999999);
        $stmt = $conn->prepare("SELECT $column FROM $table WHERE $column = ?");
        $stmt->execute([$id]);
    } while ($stmt->rowCount() > 0);
    return $id;
}
