<?php
/**
 * TaskFlow Create Task / Event Page
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

require_auth();

$errors = [];
$old = [
    'title'       => '',
    'description' => '',
    'due_date'    => date('Y-m-d\TH:i', strtotime('+1 day')),
    'priority'    => 'medium',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf('task-create.php');

    $old['title']       = sanitize_string($_POST['title'] ?? '', 200);
    $old['description'] = sanitize_string($_POST['description'] ?? '', 5000);
    $old['due_date']    = trim((string) ($_POST['due_date'] ?? ''));
    $old['priority']    = (string) ($_POST['priority'] ?? 'medium');

    if ($old['title'] === '' || mb_strlen($old['title'], 'UTF-8') < 2) {
        $errors[] = 'Task title is required (at least 2 characters).';
    }
    if (!in_array($old['priority'], ['low', 'medium', 'high'], true)) {
        $errors[] = 'Invalid priority selected.';
    }

    $dueDateObj = DateTimeImmutable::createFromFormat('Y-m-d\TH:i', $old['due_date']);
    if ($dueDateObj === false) {
        $dueDateObj = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $old['due_date']);
    }
    if ($dueDateObj === false) {
        $errors[] = 'Please provide a valid due date and time.';
    }

    if (empty($errors) && $dueDateObj instanceof DateTimeImmutable) {
        $pdo  = get_pdo();
        $stmt = $pdo->prepare(
            'INSERT INTO tasks (user_id, title, description, due_date, priority, status)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            current_user_id(),
            $old['title'],
            $old['description'] !== '' ? $old['description'] : null,
            $dueDateObj->format('Y-m-d H:i:s'),
            $old['priority'],
            'pending',
        ]);

        set_flash('success', 'Task "' . $old['title'] . '" created successfully.');
        redirect('tasks.php');
    }
}

$pageTitle   = 'New Task';
$currentPage = 'create';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h1 class="h3 fw-bold mb-0">Create New Task / Event</h1>
                <a href="tasks.php" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Back to Tasks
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

                    <form method="post" action="task-create.php" class="needs-validation" novalidate>
                        <?= csrf_field() ?>

                        <div class="mb-3">
                            <label for="title" class="form-label">Title <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="title" name="title"
                                   value="<?= e($old['title']) ?>" minlength="2" maxlength="200" required autofocus
                                   placeholder="e.g., Quarterly Budget Review Meeting">
                            <div class="invalid-feedback">Please enter a task title (2–200 characters).</div>
                        </div>

                        <div class="mb-3">
                            <label for="description" class="form-label">Description</label>
                            <textarea class="form-control" id="description" name="description" rows="4"
                                      maxlength="5000" placeholder="Optional details, links, or agenda..."><?= e($old['description']) ?></textarea>
                        </div>

                        <div class="row g-3 mb-4">
                            <div class="col-sm-6">
                                <label for="due_date" class="form-label">Due Date &amp; Time <span class="text-danger">*</span></label>
                                <input type="datetime-local" class="form-control" id="due_date" name="due_date"
                                       value="<?= e($old['due_date']) ?>" required>
                                <div class="form-text">Reminders trigger within 24 hours before this time.</div>
                                <div class="invalid-feedback">Please choose a valid due date and time.</div>
                            </div>

                            <div class="col-sm-6">
                                <label for="priority" class="form-label">Priority <span class="text-danger">*</span></label>
                                <select class="form-select" id="priority" name="priority" required>
                                    <option value="low" <?= $old['priority'] === 'low' ? 'selected' : '' ?>>Low</option>
                                    <option value="medium" <?= $old['priority'] === 'medium' ? 'selected' : '' ?>>Medium</option>
                                    <option value="high" <?= $old['priority'] === 'high' ? 'selected' : '' ?>>High</option>
                                </select>
                            </div>
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <a href="tasks.php" class="btn btn-light">Cancel</a>
                            <button type="submit" class="btn btn-primary px-4" data-loading-text="Saving Task...">
                                <i class="bi bi-check2-circle me-1" aria-hidden="true"></i>Save Task
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
