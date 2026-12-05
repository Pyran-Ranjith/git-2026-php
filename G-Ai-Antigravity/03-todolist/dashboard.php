<?php
/**
 * TaskFlow Protected Dashboard
 *
 * Shows task summary statistics (total, pending, completed, overdue),
 * upcoming 24h reminder summary, and the next 5 upcoming pending tasks.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

require_auth();

$pdo    = get_pdo();
$userId = current_user_id();

// Handle quick status toggle from dashboard
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf('dashboard.php');
    $action = (string) ($_POST['action'] ?? '');
    $taskId = (int) ($_POST['task_id'] ?? 0);

    if ($action === 'toggle' && $taskId > 0) {
        $stmt = $pdo->prepare('SELECT id, status FROM tasks WHERE id = ? AND user_id = ? LIMIT 1');
        $stmt->execute([$taskId, $userId]);
        $task = $stmt->fetch();

        if ($task) {
            $newStatus = $task['status'] === 'done' ? 'pending' : 'done';
            $upd       = $pdo->prepare('UPDATE tasks SET status = ? WHERE id = ? AND user_id = ?');
            $upd->execute([$newStatus, $taskId, $userId]);
            set_flash('success', $newStatus === 'done' ? 'Task marked as completed.' : 'Task reopened as pending.');
        }
    }
    redirect('dashboard.php');
}

// Aggregate counts in a single prepared query
$statsStmt = $pdo->prepare(
    "SELECT
        COUNT(*) AS total_count,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending_count,
        SUM(CASE WHEN status = 'done' THEN 1 ELSE 0 END) AS done_count,
        SUM(CASE WHEN status = 'pending' AND due_date < NOW() THEN 1 ELSE 0 END) AS overdue_count
     FROM tasks
     WHERE user_id = ?"
);
$statsStmt->execute([$userId]);
$stats = $statsStmt->fetch() ?: [];

$totalCount   = (int) ($stats['total_count'] ?? 0);
$pendingCount = (int) ($stats['pending_count'] ?? 0);
$doneCount    = (int) ($stats['done_count'] ?? 0);
$overdueCount = (int) ($stats['overdue_count'] ?? 0);

// Next 5 upcoming tasks (pending and not yet overdue)
$upcomingStmt = $pdo->prepare(
    "SELECT id, title, description, due_date, priority, status,
            reminder_sent_email, reminder_sent_sms, reminder_sent_whatsapp
     FROM tasks
     WHERE user_id = ? AND status = 'pending' AND due_date >= NOW()
     ORDER BY due_date ASC
     LIMIT 5"
);
$upcomingStmt->execute([$userId]);
$upcomingTasks = $upcomingStmt->fetchAll();

// Overdue tasks preview (up to 5) so overdue deadlines stay visible on dashboard
$overdueStmt = $pdo->prepare(
    "SELECT id, title, due_date, priority, status
     FROM tasks
     WHERE user_id = ? AND status = 'pending' AND due_date < NOW()
     ORDER BY due_date ASC
     LIMIT 5"
);
$overdueStmt->execute([$userId]);
$overdueTasks = $overdueStmt->fetchAll();

// User's notification channel summary
$user = current_user();

$pageTitle   = 'Dashboard';
$currentPage = 'dashboard';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
        <div>
            <h1 class="h3 fw-bold mb-1">Dashboard</h1>
            <p class="text-muted mb-0">Welcome back, <?= e((string) ($_SESSION['user_name'] ?? 'User')) ?>. Here is your task overview.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="tasks.php" class="btn btn-outline-primary">
                <i class="bi bi-list-task me-1" aria-hidden="true"></i>View All Tasks
            </a>
            <a href="task-create.php" class="btn btn-primary">
                <i class="bi bi-plus-circle me-1" aria-hidden="true"></i>New Task
            </a>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <a href="tasks.php?filter=all" class="text-decoration-none text-reset">
                <div class="card border-0 shadow-sm stat-card h-100">
                    <div class="card-body d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-muted small fw-semibold text-uppercase">Total</div>
                            <div class="fs-2 fw-bold"><?= $totalCount ?></div>
                        </div>
                        <div class="stat-icon bg-primary-subtle text-primary">
                            <i class="bi bi-collection" aria-hidden="true"></i>
                        </div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-6 col-lg-3">
            <a href="tasks.php?filter=pending" class="text-decoration-none text-reset">
                <div class="card border-0 shadow-sm stat-card h-100">
                    <div class="card-body d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-muted small fw-semibold text-uppercase">Pending</div>
                            <div class="fs-2 fw-bold text-primary"><?= $pendingCount ?></div>
                        </div>
                        <div class="stat-icon bg-info-subtle text-info-emphasis">
                            <i class="bi bi-hourglass-split" aria-hidden="true"></i>
                        </div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-6 col-lg-3">
            <a href="tasks.php?filter=done" class="text-decoration-none text-reset">
                <div class="card border-0 shadow-sm stat-card h-100">
                    <div class="card-body d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-muted small fw-semibold text-uppercase">Completed</div>
                            <div class="fs-2 fw-bold text-success"><?= $doneCount ?></div>
                        </div>
                        <div class="stat-icon bg-success-subtle text-success">
                            <i class="bi bi-check2-circle" aria-hidden="true"></i>
                        </div>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-6 col-lg-3">
            <a href="tasks.php?filter=overdue" class="text-decoration-none text-reset">
                <div class="card border-0 shadow-sm stat-card h-100 <?= $overdueCount > 0 ? 'border border-danger-subtle' : '' ?>">
                    <div class="card-body d-flex align-items-center justify-content-between">
                        <div>
                            <div class="text-muted small fw-semibold text-uppercase">Overdue</div>
                            <div class="fs-2 fw-bold <?= $overdueCount > 0 ? 'text-danger' : '' ?>"><?= $overdueCount ?></div>
                        </div>
                        <div class="stat-icon bg-danger-subtle text-danger">
                            <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
                        </div>
                    </div>
                </div>
            </a>
        </div>
    </div>

    <div class="row g-4">
        <!-- Next 5 Upcoming Tasks -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h2 class="h5 fw-bold mb-0">
                        <i class="bi bi-calendar-event text-primary me-2" aria-hidden="true"></i>Next 5 Upcoming Tasks
                    </h2>
                    <a href="tasks.php?filter=pending" class="small text-decoration-none">See all pending</a>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($upcomingTasks)): ?>
                        <div class="p-4 text-center text-muted">
                            <i class="bi bi-calendar-check fs-1 d-block mb-2 text-primary opacity-50" aria-hidden="true"></i>
                            <p class="mb-2">No upcoming pending tasks right now.</p>
                            <a href="task-create.php" class="btn btn-sm btn-primary">Schedule a Task</a>
                        </div>
                    <?php else: ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($upcomingTasks as $task): ?>
                                <div class="list-group-item p-3 d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3">
                                    <div>
                                        <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                                            <a href="task-view.php?id=<?= (int) $task['id'] ?>" class="fw-semibold text-decoration-none text-dark">
                                                <?= e($task['title']) ?>
                                            </a>
                                            <?= priority_badge((string) $task['priority']) ?>
                                        </div>
                                        <div class="small text-muted">
                                            <i class="bi bi-clock me-1" aria-hidden="true"></i>Due <?= e(format_datetime((string) $task['due_date'])) ?>
                                            <?php if ((int) $task['reminder_sent_email'] || (int) $task['reminder_sent_sms'] || (int) $task['reminder_sent_whatsapp']): ?>
                                                <span class="ms-2 text-success">
                                                    <i class="bi bi-bell-fill me-1" aria-hidden="true"></i>Reminder sent
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="d-flex align-items-center gap-2 flex-shrink-0">
                                        <form method="post" action="dashboard.php" class="d-inline js-loading-form">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="toggle">
                                            <input type="hidden" name="task_id" value="<?= (int) $task['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-success" title="Mark as done" data-loading-text="Saving...">
                                                <i class="bi bi-check-lg" aria-hidden="true"></i> Done
                                            </button>
                                        </form>
                                        <a href="task-edit.php?id=<?= (int) $task['id'] ?>" class="btn btn-sm btn-outline-secondary" title="Edit task">
                                            <i class="bi bi-pencil" aria-hidden="true"></i>
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <?php if (!empty($overdueTasks)): ?>
                <div class="card border-danger-subtle shadow-sm mt-4">
                    <div class="card-header bg-danger-subtle text-danger-emphasis py-3 d-flex justify-content-between align-items-center">
                        <h2 class="h6 fw-bold mb-0">
                            <i class="bi bi-exclamation-octagon me-2" aria-hidden="true"></i>Overdue Attention Required
                        </h2>
                        <a href="tasks.php?filter=overdue" class="small text-danger fw-semibold text-decoration-none">View all overdue</a>
                    </div>
                    <div class="list-group list-group-flush">
                        <?php foreach ($overdueTasks as $oTask): ?>
                            <div class="list-group-item task-overdue p-3 d-flex justify-content-between align-items-center gap-2">
                                <div>
                                    <a href="task-view.php?id=<?= (int) $oTask['id'] ?>" class="fw-semibold text-danger text-decoration-none">
                                        <?= e($oTask['title']) ?>
                                    </a>
                                    <div class="small text-danger-emphasis">
                                        Was due <?= e(format_datetime((string) $oTask['due_date'])) ?>
                                    </div>
                                </div>
                                <a href="task-edit.php?id=<?= (int) $oTask['id'] ?>" class="btn btn-sm btn-outline-danger">Reschedule</a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Reminder Channel Status Sidebar -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white py-3">
                    <h2 class="h5 fw-bold mb-0">
                        <i class="bi bi-broadcast text-primary me-2" aria-hidden="true"></i>Reminder Channels
                    </h2>
                </div>
                <div class="card-body">
                    <p class="small text-muted">
                        Automated reminders dispatch within 24 hours of a task's due date for enabled channels.
                    </p>
                    <ul class="list-group list-group-flush mb-3">
                        <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                            <span><i class="bi bi-envelope me-2 text-primary" aria-hidden="true"></i>Email</span>
                            <?= !empty($user['email_optin']) ? '<span class="badge bg-success">Enabled</span>' : '<span class="badge bg-secondary">Disabled</span>' ?>
                        </li>
                        <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                            <span><i class="bi bi-chat-dots me-2 text-info" aria-hidden="true"></i>SMS</span>
                            <?= !empty($user['sms_optin']) ? '<span class="badge bg-success">Enabled</span>' : '<span class="badge bg-secondary">Disabled</span>' ?>
                        </li>
                        <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                            <span><i class="bi bi-whatsapp me-2 text-success" aria-hidden="true"></i>WhatsApp</span>
                            <?= !empty($user['whatsapp_optin']) ? '<span class="badge bg-success">Enabled</span>' : '<span class="badge bg-secondary">Disabled</span>' ?>
                        </li>
                    </ul>
                    <div class="d-grid gap-2">
                        <a href="profile.php" class="btn btn-outline-primary btn-sm">Configure Channels &amp; Test</a>
                        <a href="notifications.php" class="btn btn-outline-secondary btn-sm">View Delivery Log</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
