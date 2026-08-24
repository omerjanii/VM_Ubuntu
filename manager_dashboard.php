<?php
require 'config.php';

// Guard: only logged-in managers may see this page.
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'manager') {
    header('Location: login.php');
    exit;
}

$message = '';

// --- Part 1: Task Creator -------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_task'])) {
    $title       = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $assignedTo  = (int) ($_POST['assigned_to'] ?? 0);

    if ($title === '' || $assignedTo <= 0) {
        $message = 'Task title and an assignee are required.';
    } else {
        $stmt = $pdo->prepare(
            'INSERT INTO tasks (title, description, status, user_id, created_by, created_at)
             VALUES (?, ?, "pending", ?, ?, NOW())'
        );
        $stmt->execute([$title, $description, $assignedTo, $_SESSION['user_id']]);
        $message = 'Task created.';
    }
}

// --- Part 2: Task Monitor — toggle any task's status ----------------------
if (isset($_GET['toggle_task'])) {
    $taskId = (int) $_GET['toggle_task'];
    $stmt = $pdo->prepare('SELECT status FROM tasks WHERE id = ?');
    $stmt->execute([$taskId]);
    $task = $stmt->fetch();

    if ($task) {
        $newStatus = $task['status'] === 'completed' ? 'pending' : 'completed';
        $stmt = $pdo->prepare('UPDATE tasks SET status = ? WHERE id = ?');
        $stmt->execute([$newStatus, $taskId]);
    }
    header('Location: manager_dashboard.php');
    exit;
}

// --- Part 3: Manage Users — delete a non-manager account -------------------
if (isset($_GET['delete_user'])) {
    $userId = (int) $_GET['delete_user'];
    // A manager can't delete their own account or another manager's by
    // walking this URL, since only non-manager accounts are eligible.
    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'user'");
    $stmt->execute([$userId]);
    header('Location: manager_dashboard.php');
    exit;
}

// Data for the page
$assignableUsers = $pdo->query("SELECT id, username FROM users WHERE role = 'user' ORDER BY username")->fetchAll();
$manageableUsers = $pdo->query("SELECT id, username FROM users WHERE role = 'user' ORDER BY username")->fetchAll();
$allTasks = $pdo->query(
    'SELECT t.*, u.username FROM tasks t
     JOIN users u ON t.user_id = u.id
     ORDER BY t.created_at DESC'
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manager Dashboard</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container wide">
        <div class="topbar">
            <h1 class="logo" style="margin:0;">Manager Dashboard</h1>
            <div>Welcome, <?= h($_SESSION['username']) ?>! <a href="logout.php">Logout</a></div>
        </div>

        <?php if ($message): ?>
            <p class="success"><?= h($message) ?></p>
        <?php endif; ?>

        <!-- Part 1: Task Creator -->
        <div class="section-title">Create Task for User</div>
        <form method="post" action="manager_dashboard.php">
            <div class="form-group">
                <label for="title">Task Title</label>
                <input type="text" id="title" name="title" required>
            </div>
            <div class="form-group">
                <label for="description">Task Description</label>
                <textarea id="description" name="description" rows="3"></textarea>
            </div>
            <div class="form-group">
                <label for="assigned_to">Assign to User</label>
                <select id="assigned_to" name="assigned_to" required>
                    <option value="">-- Select a user --</option>
                    <?php foreach ($assignableUsers as $u): ?>
                        <option value="<?= (int) $u['id'] ?>"><?= h($u['username']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" name="create_task">Create Task</button>
        </form>

        <!-- Part 2: Task Monitor -->
        <div class="section-title">All Users' Tasks</div>
        <?php if (!$allTasks): ?>
            <p>No tasks created yet.</p>
        <?php endif; ?>
        <?php foreach ($allTasks as $task): ?>
            <div class="task-card">
                <h3><?= h($task['title']) ?></h3>
                <p><?= h($task['description']) ?></p>
                <p class="status-<?= $task['status'] ?>">Status: <?= h($task['status']) ?></p>
                <p>Assigned to: <?= h($task['username']) ?></p>
                <?php if ($task['remarks']): ?>
                    <p>Remarks: <?= h($task['remarks']) ?></p>
                <?php endif; ?>
                <a href="manager_dashboard.php?toggle_task=<?= (int) $task['id'] ?>">
                    <?= $task['status'] === 'completed' ? 'Revert to Pending' : 'Mark as Completed' ?>
                </a>
            </div>
        <?php endforeach; ?>

        <!-- Part 3: Manage Users -->
        <div class="section-title">Manage Users</div>
        <?php if (!$manageableUsers): ?>
            <p>No user accounts yet.</p>
        <?php endif; ?>
        <?php foreach ($manageableUsers as $u): ?>
            <div class="user-row">
                <span><?= h($u['username']) ?></span>
                <a class="delete-link" href="manager_dashboard.php?delete_user=<?= (int) $u['id'] ?>"
                   onclick="return confirm('Delete this user permanently?');">Delete User</a>
            </div>
        <?php endforeach; ?>
    </div>
</body>
</html>
