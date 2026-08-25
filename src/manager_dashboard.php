<?php
require 'config.php';

// Guard: only logged-in managers may see this page.
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'manager') {
    header('Location: login.php');
    exit;
}

// --- Task Creator -----------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_task'])) {
    $title       = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $assignedTo  = (int) ($_POST['assigned_to'] ?? 0);
    $priority    = in_array($_POST['priority'] ?? '', ['low', 'medium', 'high'], true) ? $_POST['priority'] : 'medium';
    $dueDate     = trim($_POST['due_date'] ?? '');
    $dueDate     = $dueDate !== '' ? $dueDate : null;

    if ($title === '' || $assignedTo <= 0) {
        flash_set('error', 'Task title and an assignee are required.');
    } else {
        $stmt = $pdo->prepare(
            'INSERT INTO tasks (title, description, status, priority, due_date, user_id, created_by, created_at)
             VALUES (?, ?, "pending", ?, ?, ?, ?, NOW())'
        );
        $stmt->execute([$title, $description, $priority, $dueDate, $assignedTo, $_SESSION['user_id']]);
        flash_set('success', 'Task created and assigned.');
    }
    header('Location: manager_dashboard.php');
    exit;
}

// --- Task Monitor: toggle status ---------------------------------------------
if (isset($_GET['toggle_task'])) {
    $taskId = (int) $_GET['toggle_task'];
    $stmt = $pdo->prepare('SELECT status FROM tasks WHERE id = ?');
    $stmt->execute([$taskId]);
    $task = $stmt->fetch();

    if ($task) {
        $newStatus = $task['status'] === 'completed' ? 'pending' : 'completed';
        $stmt = $pdo->prepare('UPDATE tasks SET status = ? WHERE id = ?');
        $stmt->execute([$newStatus, $taskId]);
        flash_set('success', 'Task status updated.');
    }
    $redirectFilter = isset($_GET['filter']) ? '?filter=' . urlencode($_GET['filter']) : '';
    header('Location: manager_dashboard.php' . $redirectFilter);
    exit;
}

// --- Task Monitor: delete a task ----------------------------------------------
if (isset($_GET['delete_task'])) {
    $taskId = (int) $_GET['delete_task'];
    $stmt = $pdo->prepare('DELETE FROM tasks WHERE id = ?');
    $stmt->execute([$taskId]);
    flash_set('success', 'Task deleted.');
    header('Location: manager_dashboard.php');
    exit;
}

// --- Manage Users: delete a non-manager account -------------------------------
if (isset($_GET['delete_user'])) {
    $userId = (int) $_GET['delete_user'];
    // Scoped to role = 'user' so a manager account can never be removed this way.
    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'user'");
    $stmt->execute([$userId]);
    flash_set('success', 'User removed.');
    header('Location: manager_dashboard.php');
    exit;
}

// --- Data for the page ----------------------------------------------------------
$assignableUsers = $pdo->query("SELECT id, username FROM users WHERE role = 'user' ORDER BY username")->fetchAll();

$filter = $_GET['filter'] ?? 'all';
$filter = in_array($filter, ['all', 'pending', 'completed'], true) ? $filter : 'all';

$sql = 'SELECT t.*, u.username FROM tasks t JOIN users u ON t.user_id = u.id';
$params = [];
if ($filter !== 'all') {
    $sql .= ' WHERE t.status = ?';
    $params[] = $filter;
}
$sql .= ' ORDER BY t.due_date IS NULL, t.due_date ASC, t.created_at DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$allTasks = $stmt->fetchAll();

$stats = $pdo->query(
    "SELECT COUNT(*) AS total,
            SUM(status = 'pending') AS pending,
            SUM(status = 'completed') AS completed,
            SUM(status = 'pending' AND due_date IS NOT NULL AND due_date < CURDATE()) AS overdue
     FROM tasks"
)->fetch();

$pageTitle = 'Manager Dashboard';
require 'includes/header.php';
?>

<div class="stats-grid">
    <div class="stat-card"><div class="num"><?= (int) $stats['total'] ?></div><div class="label">Total Tasks</div></div>
    <div class="stat-card"><div class="num"><?= (int) $stats['pending'] ?></div><div class="label">Pending</div></div>
    <div class="stat-card"><div class="num"><?= (int) $stats['completed'] ?></div><div class="label">Completed</div></div>
    <div class="stat-card"><div class="num" style="color:var(--danger);"><?= (int) $stats['overdue'] ?></div><div class="label">Overdue</div></div>
</div>

<div class="section-title"><h2>Create Task</h2></div>
<div class="task-card">
    <form method="post" action="manager_dashboard.php">
        <div class="form-grid">
            <div class="form-group">
                <label for="title">Task Title</label>
                <input type="text" id="title" name="title" required>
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
            <div class="form-group">
                <label for="priority">Priority</label>
                <select id="priority" name="priority">
                    <option value="low">Low</option>
                    <option value="medium" selected>Medium</option>
                    <option value="high">High</option>
                </select>
            </div>
            <div class="form-group">
                <label for="due_date">Due Date (optional)</label>
                <input type="date" id="due_date" name="due_date">
            </div>
        </div>
        <div class="form-group">
            <label for="description">Description</label>
            <textarea id="description" name="description" rows="2"></textarea>
        </div>
        <button type="submit" name="create_task" class="btn btn-primary">Create Task</button>
    </form>
</div>

<div class="section-title">
    <h2>All Tasks</h2>
    <div class="filter-bar">
        <a href="?filter=all" class="<?= $filter === 'all' ? 'active' : '' ?>">All</a>
        <a href="?filter=pending" class="<?= $filter === 'pending' ? 'active' : '' ?>">Pending</a>
        <a href="?filter=completed" class="<?= $filter === 'completed' ? 'active' : '' ?>">Completed</a>
    </div>
</div>

<?php if (!$allTasks): ?>
    <div class="empty-state">No tasks match this filter.</div>
<?php endif; ?>

<?php foreach ($allTasks as $task): ?>
    <?php $isOverdue = $task['status'] === 'pending' && $task['due_date'] && $task['due_date'] < date('Y-m-d'); ?>
    <div class="task-card">
        <div class="task-card-header">
            <div>
                <h3 style="margin:0 0 4px;"><?= h($task['title']) ?></h3>
                <div class="task-meta">
                    Assigned to <strong><?= h($task['username']) ?></strong>
                    <?php if ($task['due_date']): ?>
                        &middot; Due
                        <span class="<?= $isOverdue ? 'overdue' : '' ?>">
                            <?= h($task['due_date']) ?><?= $isOverdue ? ' (overdue)' : '' ?>
                        </span>
                    <?php endif; ?>
                </div>
            </div>
            <div>
                <span class="badge badge-<?= h($task['status']) ?>"><?= h($task['status']) ?></span>
                <span class="badge badge-<?= h($task['priority']) ?>"><?= h($task['priority']) ?></span>
            </div>
        </div>

        <?php if ($task['description']): ?><p><?= nl2br(h($task['description'])) ?></p><?php endif; ?>
        <?php if ($task['remarks']): ?><p><em>Remarks: <?= h($task['remarks']) ?></em></p><?php endif; ?>

        <div class="task-actions">
            <a class="btn btn-outline btn-sm"
               href="manager_dashboard.php?toggle_task=<?= (int) $task['id'] ?>&filter=<?= h($filter) ?>">
                <?= $task['status'] === 'completed' ? 'Revert to Pending' : 'Mark Completed' ?>
            </a>
            <a class="btn btn-outline btn-sm" href="edit_task.php?id=<?= (int) $task['id'] ?>">Edit</a>
            <a class="btn btn-danger btn-sm" href="manager_dashboard.php?delete_task=<?= (int) $task['id'] ?>"
               onclick="return confirm('Delete this task permanently?');">Delete</a>
        </div>
    </div>
<?php endforeach; ?>

<div class="section-title"><h2>Manage Users</h2></div>
<?php if (!$assignableUsers): ?>
    <div class="empty-state">No user accounts yet.</div>
<?php endif; ?>
<?php foreach ($assignableUsers as $u): ?>
    <div class="user-row">
        <span><?= h($u['username']) ?></span>
        <a class="btn btn-danger btn-sm" href="manager_dashboard.php?delete_user=<?= (int) $u['id'] ?>"
           onclick="return confirm('Delete this user permanently?');">Delete User</a>
    </div>
<?php endforeach; ?>

<?php require 'includes/footer.php'; ?>
