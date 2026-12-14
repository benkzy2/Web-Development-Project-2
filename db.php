<?php
// db.php - Database connection for BorneoKraf

$host = '127.0.0.1';
$dbname = 'borneokraf';
$username = 'root';
$password = ''; // Default XAMPP MySQL password is blank

$dsn = "mysql:host=$host;dbname=$dbname;charset=utf8mb4";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $username, $password, $options);
} catch (PDOException $e) {
    // Avoid exposing raw database details on screen
    exit('Database connection failed. Please try again later.');
}