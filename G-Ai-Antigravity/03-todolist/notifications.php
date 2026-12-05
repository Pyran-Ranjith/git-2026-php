<?php
/**
 * TaskFlow Notification Log Page
 *
 * Displays paginated sent/failed reminders across Email, SMS, and WhatsApp.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

require_auth();

$pdo    = get_pdo();
$userId = current_user_id();

$channelFilter = (string) ($_GET['channel'] ?? 'all');
if (!in_array($channelFilter, ['all', 'email', 'sms', 'whatsapp'], true)) {
    $channelFilter = 'all';
}

$page    = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 15;

$where  = 'nl.user_id = ?';
$params = [$userId];

if ($channelFilter !== 'all') {
    $where   .= ' AND nl.channel = ?';
    $params[] = $channelFilter;
}

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM notifications_log nl WHERE {$where}");
$countStmt->execute($params);
$totalRows  = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalRows / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $perPage;

$sql = "SELECT nl.id, nl.task_id, nl.channel, nl.status, nl.response, nl.sent_at, t.title AS task_title
        FROM notifications_log nl
        LEFT JOIN tasks t ON t.id = nl.task_id
        WHERE {$where}
        ORDER BY nl.sent_at DESC, nl.id DESC
        LIMIT ? OFFSET ?";
$stmt = $pdo->prepare($sql);
$idx  = 1;
foreach ($params as $val) {
    $stmt->bindValue($idx++, $val, is_int($val) ? PDO::PARAM_INT : PDO::PARAM_STR);
}
$stmt->bindValue($idx++, $perPage, PDO::PARAM_INT);
$stmt->bindValue($idx, $offset, PDO::PARAM_INT);
$stmt->execute();
$logs = $stmt->fetchAll();

$pageTitle   = 'Notification Log';
$currentPage = 'notifications';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
        <div>
            <h1 class="h3 fw-bold mb-1">Notification Log</h1>
            <p class="text-muted mb-0">History of automated task reminders and manual test notifications.</p>
        </div>
        <a href="profile.php" class="btn btn-outline-primary">
            <i class="bi bi-sliders me-1" aria-hidden="true"></i>Channel Settings &amp; Test
        </a>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body py-2">
            <ul class="nav nav-pills gap-1" aria-label="Filter notifications by channel">
                <?php foreach (['all' => 'All Channels', 'email' => 'Email', 'sms' => 'SMS', 'whatsapp' => 'WhatsApp'] as $key => $label): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $channelFilter === $key ? 'active' : '' ?>"
                           href="notifications.php?channel=<?= e($key) ?>"><?= e($label) ?></a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <?php if (empty($logs)): ?>
                <div class="p-5 text-center text-muted">
                    <i class="bi bi-bell-slash fs-1 d-block mb-2 opacity-50" aria-hidden="true"></i>
                    <p class="mb-2">No notifications have been logged yet.</p>
                    <a href="profile.php" class="btn btn-sm btn-outline-primary">Send a Test Notification</a>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th scope="col">Channel</th>
                                <th scope="col">Task / Event</th>
                                <th scope="col">Status</th>
                                <th scope="col">Provider Response</th>
                                <th scope="col">Sent At</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($logs as $log): ?>
                                <?php
                                $ch = (string) $log['channel'];
                                $chIcon = match ($ch) {
                                    'email'    => 'bi-envelope text-primary',
                                    'sms'      => 'bi-chat-dots text-info',
                                    'whatsapp' => 'bi-whatsapp text-success',
                                    default    => 'bi-bell',
                                };
                                ?>
                                <tr>
                                    <td class="text-nowrap">
                                        <i class="bi <?= $chIcon ?> me-2" aria-hidden="true"></i>
                                        <span class="fw-semibold text-uppercase small"><?= e($ch) ?></span>
                                    </td>
                                    <td>
                                        <?php if (!empty($log['task_id']) && !empty($log['task_title'])): ?>
                                            <a href="task-view.php?id=<?= (int) $log['task_id'] ?>" class="text-decoration-none fw-semibold">
                                                <?= e((string) $log['task_title']) ?>
                                            </a>
                                        <?php else: ?>
                                            <span class="text-muted fst-italic">Manual Test Notification</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge <?= $log['status'] === 'sent' ? 'bg-success' : 'bg-danger' ?>">
                                            <?= e(ucfirst((string) $log['status'])) ?>
                                        </span>
                                    </td>
                                    <td class="small text-muted"><?= e((string) ($log['response'] ?? '')) ?></td>
                                    <td class="small text-nowrap text-muted"><?= e(format_datetime((string) $log['sent_at'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <?php if ($totalPages > 1): ?>
            <div class="card-footer bg-white d-flex justify-content-between align-items-center py-3">
                <span class="small text-muted">Page <?= $page ?> of <?= $totalPages ?></span>
                <nav aria-label="Notification pagination">
                    <ul class="pagination pagination-sm mb-0">
                        <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                            <a class="page-link" href="notifications.php?channel=<?= e($channelFilter) ?>&page=<?= max(1, $page - 1) ?>">Previous</a>
                        </li>
                        <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                            <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                                <a class="page-link" href="notifications.php?channel=<?= e($channelFilter) ?>&page=<?= $p ?>"><?= $p ?></a>
                            </li>
                        <?php endfor; ?>
                        <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                            <a class="page-link" href="notifications.php?channel=<?= e($channelFilter) ?>&page=<?= min($totalPages, $page + 1) ?>">Next</a>
                        </li>
                    </ul>
                </nav>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
