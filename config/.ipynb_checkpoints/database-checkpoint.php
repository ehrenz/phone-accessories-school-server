<?php

// Initialize database connection

$host = '127.0.0.1';
$db_name = 'phone_accessories';
$username = 'root';
$password = '';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db_name;charset=$charset";

try {
    // Initialize PDO connection
    $pdo = new PDO($dsn, $username, $password);

    // Throw Exception when SQL error occurs for debugging
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Set default return type to Associative Array
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // If connection failed, stop and throw error
    die("Failed to connect to database: " . $e->getMessage());
}

