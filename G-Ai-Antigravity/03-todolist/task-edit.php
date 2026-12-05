<?php
/**
 * TaskFlow Edit Task Page
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

require_auth();

$pdo    = get_pdo();
$userId = current_user_id();
$taskId = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);

if ($taskId <= 0) {
    set_flash('danger', 'Invalid task ID.');
    redirect('tasks.php');
}

$stmt = $pdo->prepare('SELECT * FROM tasks WHERE id = ? AND user_id = ? LIMIT 1');
$stmt->execute([$taskId, $userId]);
$task = $stmt->fetch();

if (!$task) {
    set_flash('danger', 'Task not found.');
    redirect('tasks.php');
}

$errors = [];
$form = [
    'title'       => (string) $task['title'],
    'description' => (string) ($task['description'] ?? ''),
    'due_date'    => date('Y-m-d\TH:i', strtotime((string) $task['due_date'])),
    'priority'    => (string) $task['priority'],
    'status'      => (string) $task['status'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf('task-edit.php?id=' . $taskId);

    $form['title']       = sanitize_string($_POST['title'] ?? '', 200);
    $form['description'] = sanitize_string($_POST['description'] ?? '', 5000);
    $form['due_date']    = trim((string) ($_POST['due_date'] ?? ''));
    $form['priority']    = (string) ($_POST['priority'] ?? 'medium');
    $form['status']      = (string) ($_POST['status'] ?? 'pending');

    if ($form['title'] === '' || mb_strlen($form['title'], 'UTF-8') < 2) {
        $errors[] = 'Task title is required (at least 2 characters).';
    }
    if (!in_array($form['priority'], ['low', 'medium', 'high'], true)) {
        $errors[] = 'Invalid priority selected.';
    }
    if (!in_array($form['status'], ['pending', 'done'], true)) {
        $errors[] = 'Invalid status selected.';
    }

    $dueDateObj = DateTimeImmutable::createFromFormat('Y-m-d\TH:i', $form['due_date']);
    if ($dueDateObj === false) {
        $dueDateObj = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $form['due_date']);
    }
    if ($dueDateObj === false) {
        $errors[] = 'Please provide a valid due date and time.';
    }

    if (empty($errors) && $dueDateObj instanceof DateTimeImmutable) {
        $newDueSql    = $dueDateObj->format('Y-m-d H:i:s');
        $dueChanged   = ($newDueSql !== (string) $task['due_date']);

        // Reset reminder flags when the due date is rescheduled so upcoming reminders fire again
        if ($dueChanged) {
            $upd = $pdo->prepare(
                'UPDATE tasks
                 SET title = ?, description = ?, due_date = ?, priority = ?, status = ?,
                     reminder_sent_email = 0, reminder_sent_sms = 0, reminder_sent_whatsapp = 0
                 WHERE id = ? AND user_id = ?'
            );
        } else {
            $upd = $pdo->prepare(
                'UPDATE tasks
                 SET title = ?, description = ?, due_date = ?, priority = ?, status = ?
                 WHERE id = ? AND user_id = ?'
            );
        }

        $upd->execute([
            $form['title'],
            $form['description'] !== '' ? $form['description'] : null,
            $newDueSql,
            $form['priority'],
            $form['status'],
            $taskId,
            $userId,
        ]);

        set_flash('success', 'Task updated successfully.');
        redirect('task-view.php?id=' . $taskId);
    }
}

$pageTitle   = 'Edit Task';
$currentPage = 'tasks';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h1 class="h3 fw-bold mb-0">Edit Task</h1>
                <a href="task-view.php?id=<?= $taskId ?>" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Back to Task
                </a>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger" role="alert">
                            <ul class="mb-0 ps-3">
                                <?php foreach ($errors as $error): ?>
                                    <li><?= e($error) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <form method="post" action="task-edit.php?id=<?= $taskId ?>" class="needs-validation" novalidate>
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= $taskId ?>">

                        <div class="mb-3">
                            <label for="title" class="form-label">Title <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="title" name="title"
                                   value="<?= e($form['title']) ?>" minlength="2" maxlength="200" required>
                            <div class="invalid-feedback">Please enter a task title (2–200 characters).</div>
                        </div>

                        <div class="mb-3">
                            <label for="description" class="form-label">Description</label>
                            <textarea class="form-control" id="description" name="description" rows="4"
                                      maxlength="5000"><?= e($form['description']) ?></textarea>
                        </div>

                        <div class="row g-3 mb-4">
                            <div class="col-md-5">
                                <label for="due_date" class="form-label">Due Date &amp; Time <span class="text-danger">*</span></label>
                                <input type="datetime-local" class="form-control" id="due_date" name="due_date"
                                       value="<?= e($form['due_date']) ?>" required>
                                <div class="form-text">Changing the due date resets reminder flags.</div>
                            </div>

                            <div class="col-md-4">
                                <label for="priority" class="form-label">Priority <span class="text-danger">*</span></label>
                                <select class="form-select" id="priority" name="priority" required>
                                    <option value="low" <?= $form['priority'] === 'low' ? 'selected' : '' ?>>Low</option>
                                    <option value="medium" <?= $form['priority'] === 'medium' ? 'selected' : '' ?>>Medium</option>
                                    <option value="high" <?= $form['priority'] === 'high' ? 'selected' : '' ?>>High</option>
                                </select>
                            </div>

                            <div class="col-md-3">
                                <label for="status" class="form-label">Status</label>
                                <select class="form-select" id="status" name="status" required>
                                    <option value="pending" <?= $form['status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                                    <option value="done" <?= $form['status'] === 'done' ? 'selected' : '' ?>>Completed</option>
                                </select>
                            </div>
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <a href="task-view.php?id=<?= $taskId ?>" class="btn btn-light">Cancel</a>
                            <button type="submit" class="btn btn-primary px-4" data-loading-text="Updating...">
                                <i class="bi bi-save me-1" aria-hidden="true"></i>Update Task
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
