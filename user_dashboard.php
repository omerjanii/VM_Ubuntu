<?php
require 'config.php';

// Guard: only logged-in regular users may see this page.
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header('Location: login.php');
    exit;
}

$userId = $_SESSION['user_id'];

// Toggle status — scoped to this user's own tasks only (WHERE user_id = ?),
// so one user can never modify another user's task by guessing an id.
if (isset($_GET['toggle_task'])) {
    $taskId = (int) $_GET['toggle_task'];
    $stmt = $pdo->prepare('SELECT status FROM tasks WHERE id = ? AND user_id = ?');
    $stmt->execute([$taskId, $userId]);
    $task = $stmt->fetch();

    if ($task) {
        $newStatus = $task['status'] === 'completed' ? 'pending' : 'completed';
        $stmt = $pdo->prepare('UPDATE tasks SET status = ? WHERE id = ? AND user_id = ?');
        $stmt->execute([$newStatus, $taskId, $userId]);
    }
    header('Location: user_dashboard.php');
    exit;
}

// Add a remark to one of this user's own tasks.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_remark'])) {
    $taskId = (int) $_POST['task_id'];
    $remark = trim($_POST['remark'] ?? '');
    $stmt = $pdo->prepare('UPDATE tasks SET remarks = ? WHERE id = ? AND user_id = ?');
    $stmt->execute([$remark, $taskId, $userId]);
    header('Location: user_dashboard.php');
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM tasks WHERE user_id = ? ORDER BY created_at DESC');
$stmt->execute([$userId]);
$tasks = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Dashboard</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container wide">
        <div class="topbar">
            <h1 class="logo" style="margin:0;">User Dashboard</h1>
            <div>Welcome, <?= h($_SESSION['username']) ?>! <a href="logout.php">Logout</a></div>
        </div>

        <h2>Your Tasks</h2>
        <?php if (!$tasks): ?>
            <p>No tasks assigned to you yet.</p>
        <?php endif; ?>

        <?php foreach ($tasks as $task): ?>
            <div class="task-card">
                <h3><?= h($task['title']) ?></h3>
                <p><?= h($task['description']) ?></p>
                <p class="status-<?= $task['status'] ?>">Status: <?= h($task['status']) ?></p>
                <?php if ($task['remarks']): ?>
                    <p>Remarks: <?= h($task['remarks']) ?></p>
                <?php endif; ?>

                <a href="user_dashboard.php?toggle_task=<?= (int) $task['id'] ?>">
                    <?= $task['status'] === 'completed' ? 'Revert to Pending' : 'Mark as Completed' ?>
                </a>

                <form method="post" action="user_dashboard.php" style="margin-top:10px;">
                    <input type="hidden" name="task_id" value="<?= (int) $task['id'] ?>">
                    <div class="form-group">
                        <label>Add Remarks</label>
                        <textarea name="remark" rows="2"><?= h($task['remarks'] ?? '') ?></textarea>
                    </div>
                    <button type="submit" name="add_remark">Submit Remarks</button>
                </form>
            </div>
        <?php endforeach; ?>
    </div>
</body>
</html>
