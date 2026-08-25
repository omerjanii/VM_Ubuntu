<?php
// Shared by every page: starts the session and opens the database connection.
// Every other .php file in this app starts with: require 'config.php';

session_start();

// Reads from environment variables first (so Docker/Kubernetes can inject
// different values without editing this file), falling back to sensible
// local defaults for running the app directly with XAMPP/MAMP/native LAMP.
$host = getenv('DB_HOST') ?: 'localhost';
$db   = getenv('DB_NAME') ?: 'task_manager';
$user = getenv('DB_USER') ?: 'syedomer';
$pass = getenv('DB_PASS') ?: 'Winserver2@@3';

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
function h(?string $text): string
{
    return htmlspecialchars($text ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Flash messages: a one-time message stored in the session, shown on the
 * very next page load and then discarded. This lets every page redirect
 * after a POST (the "Post/Redirect/Get" pattern) instead of re-showing a
 * "form resubmission" warning if the user refreshes the page — while still
 * being able to say "Task created." on the page they land on.
 */
function flash_set(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function flash_get(): ?array
{
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}
