<?php
// ============================================
// EATO - Database Connection
// File: includes/db.php
// ============================================

$host     = "localhost";
$dbname   = "eato_db";
$username = "root";
$password = "";

// PDO Connection
try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Database Connection Failed: " . $e->getMessage());
}

// MySQLi Connection (for compatibility)
$conn = mysqli_connect($host, $username, $password, $dbname);
if (!$conn) {
    die("MySQLi Connection Failed: " . mysqli_connect_error());
}
mysqli_set_charset($conn, "utf8");

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
