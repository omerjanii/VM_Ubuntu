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
        flash_set('success', 'Task status updated.');
    }
    $redirectFilter = isset($_GET['filter']) ? '?filter=' . urlencode($_GET['filter']) : '';
    header('Location: user_dashboard.php' . $redirectFilter);
    exit;
}

// Add a remark to one of this user's own tasks.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_remark'])) {
    $taskId = (int) $_POST['task_id'];
    $remark = trim($_POST['remark'] ?? '');
    $stmt = $pdo->prepare('UPDATE tasks SET remarks = ? WHERE id = ? AND user_id = ?');
    $stmt->execute([$remark, $taskId, $userId]);
    flash_set('success', 'Remark saved.');
    header('Location: user_dashboard.php');
    exit;
}

$filter = $_GET['filter'] ?? 'all';
$filter = in_array($filter, ['all', 'pending', 'completed'], true) ? $filter : 'all';

$sql = 'SELECT * FROM tasks WHERE user_id = ?';
$params = [$userId];
if ($filter !== 'all') {
    $sql .= ' AND status = ?';
    $params[] = $filter;
}
$sql .= ' ORDER BY due_date IS NULL, due_date ASC, created_at DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$tasks = $stmt->fetchAll();

$statsStmt = $pdo->prepare(
    "SELECT COUNT(*) AS total,
            SUM(status = 'pending') AS pending,
            SUM(status = 'completed') AS completed,
            SUM(status = 'pending' AND due_date IS NOT NULL AND due_date < CURDATE()) AS overdue
     FROM tasks WHERE user_id = ?"
);
$statsStmt->execute([$userId]);
$stats = $statsStmt->fetch();

$pageTitle = 'User Dashboard';
require 'includes/header.php';
?>

<div class="stats-grid">
    <div class="stat-card"><div class="num"><?= (int) $stats['total'] ?></div><div class="label">Total</div></div>
    <div class="stat-card"><div class="num"><?= (int) $stats['pending'] ?></div><div class="label">Pending</div></div>
    <div class="stat-card"><div class="num"><?= (int) $stats['completed'] ?></div><div class="label">Completed</div></div>
    <div class="stat-card"><div class="num" style="color:var(--danger);"><?= (int) $stats['overdue'] ?></div><div class="label">Overdue</div></div>
</div>

<div class="section-title">
    <h2>Your Tasks</h2>
    <div class="filter-bar">
        <a href="?filter=all" class="<?= $filter === 'all' ? 'active' : '' ?>">All</a>
        <a href="?filter=pending" class="<?= $filter === 'pending' ? 'active' : '' ?>">Pending</a>
        <a href="?filter=completed" class="<?= $filter === 'completed' ? 'active' : '' ?>">Completed</a>
    </div>
</div>

<?php if (!$tasks): ?>
    <div class="empty-state">No tasks match this filter.</div>
<?php endif; ?>

<?php foreach ($tasks as $task): ?>
    <?php $isOverdue = $task['status'] === 'pending' && $task['due_date'] && $task['due_date'] < date('Y-m-d'); ?>
    <div class="task-card">
        <div class="task-card-header">
            <div>
                <h3 style="margin:0 0 4px;"><?= h($task['title']) ?></h3>
                <?php if ($task['due_date']): ?>
                    <div class="task-meta">
                        Due
                        <span class="<?= $isOverdue ? 'overdue' : '' ?>">
                            <?= h($task['due_date']) ?><?= $isOverdue ? ' (overdue)' : '' ?>
                        </span>
                    </div>
                <?php endif; ?>
            </div>
            <div>
                <span class="badge badge-<?= h($task['status']) ?>"><?= h($task['status']) ?></span>
                <span class="badge badge-<?= h($task['priority']) ?>"><?= h($task['priority']) ?></span>
            </div>
        </div>

        <?php if ($task['description']): ?><p><?= nl2br(h($task['description'])) ?></p><?php endif; ?>

        <div class="task-actions">
            <a class="btn btn-outline btn-sm" href="user_dashboard.php?toggle_task=<?= (int) $task['id'] ?>&filter=<?= h($filter) ?>">
                <?= $task['status'] === 'completed' ? 'Revert to Pending' : 'Mark Completed' ?>
            </a>
        </div>

        <form method="post" action="user_dashboard.php" style="margin-top:12px;">
            <input type="hidden" name="task_id" value="<?= (int) $task['id'] ?>">
            <div class="form-group">
                <label>Remarks</label>
                <textarea name="remark" rows="2"><?= h($task['remarks'] ?? '') ?></textarea>
            </div>
            <button type="submit" name="add_remark" class="btn btn-secondary btn-sm">Save Remarks</button>
        </form>
    </div>
<?php endforeach; ?>

<?php require 'includes/footer.php'; ?>
