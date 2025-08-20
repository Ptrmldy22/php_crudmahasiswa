<?php
$host = 'localhost';
$user = 'root'; // Change to your MySQL username
$pass = '';     // Change to your MySQL password
$db   = 'elearning_web';

// Pastikan koneksi berhasil
$conn = new mysqli('localhost', 'root', '', 'elearning_web');
if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");
?>