<?php
require 'config.php';

// If already logged in, skip straight to the right dashboard.
if (isset($_SESSION['user_id'])) {
    header('Location: ' . ($_SESSION['role'] === 'manager' ? 'manager_dashboard.php' : 'user_dashboard.php'));
    exit;
}

$error = '';
$justRegistered = isset($_GET['registered']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ?');
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    // password_verify() checks the submitted password against the bcrypt
    // hash stored in the database — the plain password is never stored.
    if ($user && password_verify($password, $user['password'])) {
        session_regenerate_id(true); // prevents session fixation on login
        $_SESSION['user_id']  = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role']     = $user['role'];

        header('Location: ' . ($user['role'] === 'manager' ? 'manager_dashboard.php' : 'user_dashboard.php'));
        exit;
    }

    $error = 'Invalid username or password.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <h1 class="logo">DevOps Task Manager (V1.00)</h1>

        <?php if ($justRegistered): ?>
            <p class="success">Registration successful — please log in.</p>
        <?php endif; ?>
        <?php if ($error): ?>
            <p class="error"><?= h($error) ?></p>
        <?php endif; ?>

        <form method="post" action="login.php">
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" required autofocus>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>
            </div>
            <button type="submit">Login</button>
        </form>

        <p class="footer-link">Don't have an account? <a href="register.php">Register here</a></p>
    </div>
</body>
</html>
