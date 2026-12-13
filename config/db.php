<?php
$host = '127.0.0.1';
$dbname = 'pk_jewellers';
$username = 'root';
$password = ''; // Agar local MySQL me password set hai toh yahan daalein

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false
    ]);
} catch (PDOException $e) {
    die("Database Connection Failed: " . $e->getMessage());
}
