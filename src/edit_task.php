<?php
require 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'manager') {
    header('Location: login.php');
    exit;
}

$taskId = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM tasks WHERE id = ?');
$stmt->execute([$taskId]);
$task = $stmt->fetch();

if (!$task) {
    flash_set('error', 'Task not found.');
    header('Location: manager_dashboard.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title       = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $priority    = in_array($_POST['priority'] ?? '', ['low', 'medium', 'high'], true) ? $_POST['priority'] : 'medium';
    $dueDate     = trim($_POST['due_date'] ?? '');
    $dueDate     = $dueDate !== '' ? $dueDate : null;

    if ($title === '') {
        flash_set('error', 'Task title is required.');
    } else {
        $stmt = $pdo->prepare('UPDATE tasks SET title = ?, description = ?, priority = ?, due_date = ? WHERE id = ?');
        $stmt->execute([$title, $description, $priority, $dueDate, $taskId]);
        flash_set('success', 'Task updated.');
        header('Location: manager_dashboard.php');
        exit;
    }
}

$pageTitle = 'Edit Task';
require 'includes/header.php';
?>

<div class="section-title"><h2>Edit Task</h2></div>

<div class="task-card">
    <form method="post" action="edit_task.php?id=<?= (int) $task['id'] ?>">
        <input type="hidden" name="id" value="<?= (int) $task['id'] ?>">

        <div class="form-group">
            <label for="title">Task Title</label>
            <input type="text" id="title" name="title" required value="<?= h($task['title']) ?>">
        </div>

        <div class="form-grid">
            <div class="form-group">
                <label for="priority">Priority</label>
                <select id="priority" name="priority">
                    <?php foreach (['low', 'medium', 'high'] as $p): ?>
                        <option value="<?= $p ?>" <?= $task['priority'] === $p ? 'selected' : '' ?>><?= ucfirst($p) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="due_date">Due Date</label>
                <input type="date" id="due_date" name="due_date" value="<?= h($task['due_date'] ?? '') ?>">
            </div>
        </div>

        <div class="form-group">
            <label for="description">Description</label>
            <textarea id="description" name="description" rows="3"><?= h($task['description'] ?? '') ?></textarea>
        </div>

        <button type="submit" class="btn btn-primary">Save Changes</button>
        <a href="manager_dashboard.php" class="btn btn-secondary">Cancel</a>
    </form>
</div>

<?php require 'includes/footer.php'; ?>
