<?php
/**
 * TaskFlow Task Detail Page
 *
 * Displays full task details, reminder channel status, delivery history,
 * status toggle action, and modal-confirmed delete.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

require_auth();

$pdo    = get_pdo();
$userId = current_user_id();
$taskId = (int) ($_GET['id'] ?? $_POST['task_id'] ?? 0);

if ($taskId <= 0) {
    set_flash('danger', 'Invalid task ID.');
    redirect('tasks.php');
}

// Handle status toggle directly from task view
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf('task-view.php?id=' . $taskId);
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'toggle') {
        $stmt = $pdo->prepare('SELECT id, status FROM tasks WHERE id = ? AND user_id = ? LIMIT 1');
        $stmt->execute([$taskId, $userId]);
        $found = $stmt->fetch();

        if ($found) {
            $newStatus = $found['status'] === 'done' ? 'pending' : 'done';
            $upd       = $pdo->prepare('UPDATE tasks SET status = ? WHERE id = ? AND user_id = ?');
            $upd->execute([$newStatus, $taskId, $userId]);
            set_flash('success', $newStatus === 'done' ? 'Task marked as completed.' : 'Task reopened as pending.');
        }
    }
    redirect('task-view.php?id=' . $taskId);
}

$stmt = $pdo->prepare('SELECT * FROM tasks WHERE id = ? AND user_id = ? LIMIT 1');
$stmt->execute([$taskId, $userId]);
$task = $stmt->fetch();

if (!$task) {
    set_flash('danger', 'Task not found.');
    redirect('tasks.php');
}

$overdue = is_task_overdue($task);
$isDone  = $task['status'] === 'done';

$logsStmt = $pdo->prepare(
    'SELECT channel, status, response, sent_at
     FROM notifications_log
     WHERE task_id = ? AND user_id = ?
     ORDER BY sent_at DESC
     LIMIT 10'
);
$logsStmt->execute([$taskId, $userId]);
$logs = $logsStmt->fetchAll();

$pageTitle   = $task['title'];
$currentPage = 'tasks';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-lg-9">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <a href="tasks.php" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Back to Tasks
                </a>
                <div class="d-flex gap-2">
                    <a href="task-edit.php?id=<?= $taskId ?>" class="btn btn-outline-primary btn-sm">
                        <i class="bi bi-pencil me-1" aria-hidden="true"></i>Edit
                    </a>
                    <button type="button" class="btn btn-outline-danger btn-sm"
                            data-bs-toggle="modal"
                            data-bs-target="#deleteTaskModal"
                            data-task-id="<?= $taskId ?>"
                            data-task-title="<?= e($task['title']) ?>"
                            data-return-to="tasks.php">
                        <i class="bi bi-trash me-1" aria-hidden="true"></i>Delete
                    </button>
                </div>
            </div>

            <div class="card border-0 shadow-sm mb-4 <?= $overdue ? 'task-overdue' : '' ?>">
                <div class="card-body p-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                        <div>
                            <h1 class="h3 fw-bold mb-2 <?= $isDone ? 'task-done-title' : '' ?>">
                                <?= e($task['title']) ?>
                            </h1>
                            <div class="d-flex flex-wrap gap-2">
                                <?= status_badge((string) $task['status'], $overdue) ?>
                                <?= priority_badge((string) $task['priority']) ?>
                            </div>
                        </div>
                        <form method="post" action="task-view.php?id=<?= $taskId ?>" class="js-loading-form">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="toggle">
                            <input type="hidden" name="task_id" value="<?= $taskId ?>">
                            <button type="submit"
                                    class="btn <?= $isDone ? 'btn-outline-secondary' : 'btn-success' ?>"
                                    data-loading-text="Updating...">
                                <i class="bi <?= $isDone ? 'bi-arrow-counterclockwise' : 'bi-check2-circle' ?> me-1" aria-hidden="true"></i>
                                <?= $isDone ? 'Reopen Task' : 'Mark Completed' ?>
                            </button>
                        </form>
                    </div>

                    <hr>

                    <div class="row g-3 mb-4">
                        <div class="col-sm-4">
                            <div class="small text-muted text-uppercase fw-semibold">Due Date &amp; Time</div>
                            <div class="fw-semibold <?= $overdue ? 'text-danger' : '' ?>">
                                <?= e(format_datetime((string) $task['due_date'])) ?>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="small text-muted text-uppercase fw-semibold">Created</div>
                            <div><?= e(format_datetime((string) $task['created_at'])) ?></div>
                        </div>
                        <div class="col-sm-4">
                            <div class="small text-muted text-uppercase fw-semibold">Last Updated</div>
                            <div><?= e(format_datetime((string) $task['updated_at'])) ?></div>
                        </div>
                    </div>

                    <div class="mb-4">
                        <div class="small text-muted text-uppercase fw-semibold mb-1">Description</div>
                        <?php if (!empty($task['description'])): ?>
                            <p class="mb-0"><?= nl2br(e((string) $task['description'])) ?></p>
                        <?php else: ?>
                            <p class="text-muted fst-italic mb-0">No description provided.</p>
                        <?php endif; ?>
                    </div>

                    <div class="p-3 bg-light rounded border">
                        <div class="small text-muted text-uppercase fw-semibold mb-2">Reminder Dispatch Status</div>
                        <div class="d-flex flex-wrap gap-3 small">
                            <span>
                                <i class="bi bi-envelope me-1" aria-hidden="true"></i>Email:
                                <?= (int) $task['reminder_sent_email'] ? '<strong class="text-success">Sent</strong>' : '<span class="text-muted">Pending</span>' ?>
                            </span>
                            <span>
                                <i class="bi bi-chat-dots me-1" aria-hidden="true"></i>SMS:
                                <?= (int) $task['reminder_sent_sms'] ? '<strong class="text-success">Sent</strong>' : '<span class="text-muted">Pending</span>' ?>
                            </span>
                            <span>
                                <i class="bi bi-whatsapp me-1" aria-hidden="true"></i>WhatsApp:
                                <?= (int) $task['reminder_sent_whatsapp'] ? '<strong class="text-success">Sent</strong>' : '<span class="text-muted">Pending</span>' ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Task Notification History -->
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3">
                    <h2 class="h6 fw-bold mb-0">Notification History for This Task</h2>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($logs)): ?>
                        <div class="p-4 text-muted small text-center mb-0">
                            No reminder deliveries have been logged for this task yet.
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Channel</th>
                                        <th>Status</th>
                                        <th>Response</th>
                                        <th>Sent At</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($logs as $log): ?>
                                        <tr>
                                            <td class="text-uppercase small fw-semibold"><?= e($log['channel']) ?></td>
                                            <td>
                                                <span class="badge <?= $log['status'] === 'sent' ? 'bg-success' : 'bg-danger' ?>">
                                                    <?= e(ucfirst($log['status'])) ?>
                                                </span>
                                            </td>
                                            <td class="small text-muted"><?= e((string) ($log['response'] ?? '')) ?></td>
                                            <td class="small text-nowrap"><?= e(format_datetime((string) $log['sent_at'])) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteTaskModal" tabindex="-1" aria-labelledby="deleteTaskModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="post" action="tasks.php" class="js-loading-form">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="task_id" id="deleteTaskIdInput" value="<?= $taskId ?>">
                <input type="hidden" name="return_to" id="deleteReturnToInput" value="tasks.php">

                <div class="modal-header">
                    <h2 class="modal-title fs-5 text-danger" id="deleteTaskModalLabel">Confirm Task Deletion</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    Are you sure you want to delete <strong id="deleteTaskTitleText"><?= e($task['title']) ?></strong>?
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger" data-loading-text="Deleting...">Delete Task</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
