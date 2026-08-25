<?php
// Included by every page a logged-in user sees. Expects config.php to have
// already been required (for the session and the h()/flash_get() helpers)
// and $pageTitle to be set before this file is included.
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($pageTitle ?? 'Task Manager') ?></title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<?php if (isset($_SESSION['user_id'])): ?>
    <nav class="navbar">
        <div class="brand">DevOps Task Manager</div>
        <div class="nav-right">
            <span class="role-badge"><?= h($_SESSION['role']) ?></span>
            <span><?= h($_SESSION['username']) ?></span>
            <a href="logout.php">Logout</a>
        </div>
    </nav>
<?php endif; ?>
<div class="page">
    <?php $flash = flash_get(); ?>
    <?php if ($flash): ?>
        <div class="alert alert-<?= h($flash['type']) ?>"><?= h($flash['message']) ?></div>
    <?php endif; ?>
