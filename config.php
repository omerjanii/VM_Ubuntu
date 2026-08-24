<?php
// Shared by every page: starts the session and opens the database connection.
// Every other .php file in this app starts with: require 'config.php';

session_start();

// Reads from environment variables first (so Docker/Kubernetes can inject
// different values without editing this file), falling back to sensible
// local defaults for running the app directly with XAMPP/MAMP/native LAMP.
$host = getenv('DB_HOST') ?: 'localhost';
$db   = getenv('DB_NAME') ?: 'task_manager';
$user = getenv('DB_USER') ?: 'taskuser';
$pass = getenv('DB_PASS') ?: 'ChangeThisPassword!';

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$db;charset=utf8mb4",
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false, // use real prepared statements
        ]
    );
} catch (PDOException $e) {
    // In production you'd log this rather than display it; kept simple here
    // to match the scope of the original project.
    die('Database connection failed: ' . $e->getMessage());
}

/**
 * Escapes text for safe HTML output. Call this on anything a user typed
 * before printing it back to the page, to prevent stored XSS.
 */
function h(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}
