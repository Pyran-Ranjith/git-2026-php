<?php
/**
 * TaskFlow Tasks List Page
 *
 * Supports filtering (all | pending | done | overdue), title search,
 * pagination (10 per page), quick completion toggle, and modal-confirmed deletion.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

require_auth();

$pdo    = get_pdo();
$userId = current_user_id();

// Handle POST actions (toggle done/undone or delete task)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $returnToRaw = (string) ($_POST['return_to'] ?? 'tasks.php');
    // Whitelist safe local redirect targets to prevent open redirects
    $allowedBase = ['tasks.php', 'dashboard.php'];
    $parsedPath  = basename(strtok($returnToRaw, '?') ?: 'tasks.php');
    $safeReturn  = in_array($parsedPath, $allowedBase, true) ? $returnToRaw : 'tasks.php';

    require_csrf($safeReturn);

    $action = (string) ($_POST['action'] ?? '');
    $taskId = (int) ($_POST['task_id'] ?? 0);

    if ($taskId > 0) {
        if ($action === 'toggle') {
            $stmt = $pdo->prepare('SELECT id, status FROM tasks WHERE id = ? AND user_id = ? LIMIT 1');
            $stmt->execute([$taskId, $userId]);
            $task = $stmt->fetch();

            if ($task) {
                $newStatus = $task['status'] === 'done' ? 'pending' : 'done';
                $upd       = $pdo->prepare('UPDATE tasks SET status = ? WHERE id = ? AND user_id = ?');
                $upd->execute([$newStatus, $taskId, $userId]);
                set_flash('success', $newStatus === 'done' ? 'Task marked as completed.' : 'Task marked as pending.');
            } else {
                set_flash('danger', 'Task not found.');
            }
        } elseif ($action === 'delete') {
            $del = $pdo->prepare('DELETE FROM tasks WHERE id = ? AND user_id = ?');
            $del->execute([$taskId, $userId]);

            if ($del->rowCount() > 0) {
                set_flash('success', 'Task deleted permanently.');
            } else {
                set_flash('danger', 'Task not found or already deleted.');
            }
        }
    }

    redirect($safeReturn);
}

// Filters & Search
$allowedFilters = ['all', 'pending', 'done', 'overdue'];
$filter = (string) ($_GET['filter'] ?? 'all');
if (!in_array($filter, $allowedFilters, true)) {
    $filter = 'all';
}

$search  = sanitize_string($_GET['q'] ?? '', 120);
$page    = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;

$whereClauses = ['user_id = ?'];
$params       = [$userId];

if ($filter === 'pending') {
    $whereClauses[] = "status = 'pending'";
} elseif ($filter === 'done') {
    $whereClauses[] = "status = 'done'";
} elseif ($filter === 'overdue') {
    $whereClauses[] = "status = 'pending' AND due_date < NOW()";
}

if ($search !== '') {
    $whereClauses[] = 'title LIKE ?';
    $params[]       = '%' . $search . '%';
}

$whereSql = implode(' AND ', $whereClauses);

// Total count for pagination
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM tasks WHERE {$whereSql}");
$countStmt->execute($params);
$totalRows  = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalRows / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $perPage;

// Fetch paginated tasks
$listSql = "SELECT id, title, description, due_date, priority, status,
                   reminder_sent_email, reminder_sent_sms, reminder_sent_whatsapp
            FROM tasks
            WHERE {$whereSql}
            ORDER BY status ASC, due_date ASC
            LIMIT ? OFFSET ?";
$listStmt = $pdo->prepare($listSql);
$idx = 1;
foreach ($params as $val) {
    $listStmt->bindValue($idx++, $val, is_int($val) ? PDO::PARAM_INT : PDO::PARAM_STR);
}
$listStmt->bindValue($idx++, $perPage, PDO::PARAM_INT);
$listStmt->bindValue($idx, $offset, PDO::PARAM_INT);
$listStmt->execute();
$tasks = $listStmt->fetchAll();

$currentQuery = 'tasks.php?filter=' . urlencode($filter)
    . ($search !== '' ? '&q=' . urlencode($search) : '')
    . '&page=' . $page;

$pageTitle   = 'My Tasks';
$currentPage = 'tasks';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
        <div>
            <h1 class="h3 fw-bold mb-1">My Tasks</h1>
            <p class="text-muted mb-0">Filter, search, and manage all your scheduled tasks and events.</p>
        </div>
        <a href="task-create.php" class="btn btn-primary">
            <i class="bi bi-plus-circle me-1" aria-hidden="true"></i>Create Task
        </a>
    </div>

    <!-- Filter Tabs & Search -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <div class="row g-3 align-items-center">
                <div class="col-lg-7">
                    <ul class="nav nav-pills flex-wrap gap-1" role="navigation" aria-label="Task status filters">
                        <?php
                        $filterLabels = [
                            'all'     => 'All',
                            'pending' => 'Pending',
                            'done'    => 'Completed',
                            'overdue' => 'Overdue',
                        ];
                        foreach ($filterLabels as $key => $label):
                            $url = 'tasks.php?filter=' . $key . ($search !== '' ? '&q=' . urlencode($search) : '');
                            $active = $filter === $key ? 'active' : '';
                            if ($key === 'overdue' && $filter === 'overdue') {
                                $active = 'active bg-danger';
                            }
                        ?>
                            <li class="nav-item">
                                <a class="nav-link <?= $active ?>" href="<?= e($url) ?>"><?= e($label) ?></a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <div class="col-lg-5">
                    <form method="get" action="tasks.php" class="d-flex gap-2" role="search">
                        <input type="hidden" name="filter" value="<?= e($filter) ?>">
                        <label for="taskSearch" class="visually-hidden">Search tasks by title</label>
                        <input type="search" id="taskSearch" name="q" class="form-control"
                               placeholder="Search by task title..." value="<?= e($search) ?>" maxlength="120">
                        <button type="submit" class="btn btn-outline-primary">
                            <i class="bi bi-search" aria-hidden="true"></i>
                            <span class="visually-hidden">Search</span>
                        </button>
                        <?php if ($search !== ''): ?>
                            <a href="tasks.php?filter=<?= e(urlencode($filter)) ?>" class="btn btn-outline-secondary" title="Clear search">
                                <i class="bi bi-x-lg" aria-hidden="true"></i>
                            </a>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Task Table -->
    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <?php if (empty($tasks)): ?>
                <div class="p-5 text-center text-muted">
                    <i class="bi bi-inbox fs-1 d-block mb-2 opacity-50" aria-hidden="true"></i>
                    <p class="mb-3">No tasks matched your current filter or search.</p>
                    <a href="task-create.php" class="btn btn-primary btn-sm">Add Your First Task</a>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th scope="col">Task</th>
                                <th scope="col">Due Date</th>
                                <th scope="col">Priority</th>
                                <th scope="col">Status</th>
                                <th scope="col" class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($tasks as $task): ?>
                                <?php
                                $overdue = is_task_overdue($task);
                                $isDone  = $task['status'] === 'done';
                                $rowClass = $overdue ? 'task-overdue' : '';
                                ?>
                                <tr class="<?= $rowClass ?>">
                                    <td>
                                        <a href="task-view.php?id=<?= (int) $task['id'] ?>"
                                           class="fw-semibold text-decoration-none <?= $isDone ? 'task-done-title' : ($overdue ? 'text-danger' : 'text-dark') ?>">
                                            <?= e($task['title']) ?>
                                        </a>
                                        <?php if (!empty($task['description'])): ?>
                                            <div class="small text-muted text-truncate" style="max-width: 340px;">
                                                <?= e($task['description']) ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-nowrap <?= $overdue ? 'text-danger fw-semibold' : 'text-muted' ?>">
                                        <?= e(format_datetime((string) $task['due_date'])) ?>
                                    </td>
                                    <td><?= priority_badge((string) $task['priority']) ?></td>
                                    <td><?= status_badge((string) $task['status'], $overdue) ?></td>
                                    <td class="text-end text-nowrap">
                                        <div class="btn-group btn-group-sm" role="group" aria-label="Task actions">
                                            <form method="post" action="tasks.php" class="d-inline js-loading-form">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="toggle">
                                                <input type="hidden" name="task_id" value="<?= (int) $task['id'] ?>">
                                                <input type="hidden" name="return_to" value="<?= e($currentQuery) ?>">
                                                <button type="submit"
                                                        class="btn <?= $isDone ? 'btn-outline-secondary' : 'btn-outline-success' ?>"
                                                        title="<?= $isDone ? 'Mark as pending' : 'Mark as completed' ?>"
                                                        data-loading-text="...">
                                                    <i class="bi <?= $isDone ? 'bi-arrow-counterclockwise' : 'bi-check-lg' ?>" aria-hidden="true"></i>
                                                </button>
                                            </form>
                                            <a href="task-view.php?id=<?= (int) $task['id'] ?>" class="btn btn-outline-primary" title="View task">
                                                <i class="bi bi-eye" aria-hidden="true"></i>
                                            </a>
                                            <a href="task-edit.php?id=<?= (int) $task['id'] ?>" class="btn btn-outline-secondary" title="Edit task">
                                                <i class="bi bi-pencil" aria-hidden="true"></i>
                                            </a>
                                            <button type="button" class="btn btn-outline-danger"
                                                    title="Delete task"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#deleteTaskModal"
                                                    data-task-id="<?= (int) $task['id'] ?>"
                                                    data-task-title="<?= e($task['title']) ?>"
                                                    data-return-to="<?= e($currentQuery) ?>">
                                                <i class="bi bi-trash" aria-hidden="true"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <?php if ($totalPages > 1): ?>
            <div class="card-footer bg-white d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2 py-3">
                <div class="small text-muted">
                    Showing page <?= $page ?> of <?= $totalPages ?> (<?= $totalRows ?> total tasks)
                </div>
                <nav aria-label="Task pagination">
                    <ul class="pagination pagination-sm mb-0">
                        <?php
                        $buildPageUrl = static function (int $p) use ($filter, $search): string {
                            return 'tasks.php?filter=' . urlencode($filter)
                                . ($search !== '' ? '&q=' . urlencode($search) : '')
                                . '&page=' . $p;
                        };
                        ?>
                        <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                            <a class="page-link" href="<?= e($buildPageUrl(max(1, $page - 1))) ?>">Previous</a>
                        </li>
                        <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                            <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                                <a class="page-link" href="<?= e($buildPageUrl($p)) ?>"><?= $p ?></a>
                            </li>
                        <?php endfor; ?>
                        <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                            <a class="page-link" href="<?= e($buildPageUrl(min($totalPages, $page + 1))) ?>">Next</a>
                        </li>
                    </ul>
                </nav>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteTaskModal" tabindex="-1" aria-labelledby="deleteTaskModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="post" action="tasks.php" class="js-loading-form">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="task_id" id="deleteTaskIdInput" value="">
                <input type="hidden" name="return_to" id="deleteReturnToInput" value="tasks.php">

                <div class="modal-header">
                    <h2 class="modal-title fs-5 text-danger" id="deleteTaskModalLabel">
                        <i class="bi bi-exclamation-triangle me-2" aria-hidden="true"></i>Confirm Task Deletion
                    </h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    Are you sure you want to permanently delete <strong id="deleteTaskTitleText">this task</strong>? This action cannot be undone.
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
