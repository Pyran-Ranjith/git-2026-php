<?php
/**
 * TaskFlow Shared Header & Navigation Bar
 *
 * Expected optional variables before inclusion:
 *   - string $pageTitle   Page title prefix
 *   - string $currentPage Active nav key (home, dashboard, tasks, create, notifications, profile, login, register)
 */

declare(strict_types=1);

require_once __DIR__ . '/auth.php';

$isLoggedIn  = is_authenticated();
$userName    = (string) ($_SESSION['user_name'] ?? 'Account');
$pageTitle   = isset($pageTitle) && $pageTitle !== '' ? $pageTitle . ' | TaskFlow' : 'TaskFlow — Smart Task & Reminder Manager';
$currentPage = $currentPage ?? '';
$flashes     = get_flashes();
?>
<!DOCTYPE html>
<html lang="en" class="h-100">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet"
          integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH"
          crossorigin="anonymous">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
          rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body class="d-flex flex-column min-vh-100 bg-light">

<a class="visually-hidden-focusable position-absolute top-0 start-0 m-2 btn btn-light btn-sm z-3" href="#main-content">
    Skip to main content
</a>

<header>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm" aria-label="Primary navigation">
        <div class="container">
            <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="<?= $isLoggedIn ? 'dashboard.php' : 'index.php' ?>">
                <i class="bi bi-check2-square" aria-hidden="true"></i>
                <span>TaskFlow</span>
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse"
                    data-bs-target="#mainNavbar" aria-controls="mainNavbar"
                    aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="mainNavbar">
                <?php if ($isLoggedIn): ?>
                    <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                        <li class="nav-item">
                            <a class="nav-link <?= $currentPage === 'dashboard' ? 'active fw-semibold' : '' ?>" href="dashboard.php">
                                <i class="bi bi-speedometer2 me-1" aria-hidden="true"></i>Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= $currentPage === 'tasks' ? 'active fw-semibold' : '' ?>" href="tasks.php">
                                <i class="bi bi-list-task me-1" aria-hidden="true"></i>Tasks
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= $currentPage === 'create' ? 'active fw-semibold' : '' ?>" href="task-create.php">
                                <i class="bi bi-plus-circle me-1" aria-hidden="true"></i>New Task
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= $currentPage === 'notifications' ? 'active fw-semibold' : '' ?>" href="notifications.php">
                                <i class="bi bi-bell me-1" aria-hidden="true"></i>Notifications
                            </a>
                        </li>
                    </ul>

                    <ul class="navbar-nav ms-auto align-items-lg-center">
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle d-flex align-items-center gap-2 text-white"
                               href="#" id="userDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="bi bi-person-circle fs-5" aria-hidden="true"></i>
                                <span><?= e($userName) ?></span>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end shadow-sm" aria-labelledby="userDropdown">
                                <li>
                                    <a class="dropdown-item <?= $currentPage === 'profile' ? 'active' : '' ?>" href="profile.php">
                                        <i class="bi bi-gear me-2" aria-hidden="true"></i>Profile &amp; Preferences
                                    </a>
                                </li>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <a class="dropdown-item text-danger" href="logout.php">
                                        <i class="bi bi-box-arrow-right me-2" aria-hidden="true"></i>Logout
                                    </a>
                                </li>
                            </ul>
                        </li>
                    </ul>
                <?php else: ?>
                    <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                        <li class="nav-item">
                            <a class="nav-link <?= $currentPage === 'home' ? 'active fw-semibold' : '' ?>" href="index.php">
                                Home
                            </a>
                        </li>
                    </ul>
                    <ul class="navbar-nav ms-auto gap-lg-2">
                        <li class="nav-item">
                            <a class="nav-link <?= $currentPage === 'login' ? 'active fw-semibold' : '' ?>" href="login.php">
                                Login
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="btn btn-light btn-sm text-primary fw-semibold px-3 mt-2 mt-lg-1" href="register.php">
                                Get Started
                            </a>
                        </li>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <?php if (!empty($flashes)): ?>
        <div class="container mt-3" aria-live="polite" aria-atomic="true">
            <div class="toast-stack d-flex flex-column gap-2">
                <?php foreach ($flashes as $flash): ?>
                    <?php
                    $type = $flash['type'];
                    $colorMap = [
                        'success' => ['text-bg-success', 'bi-check-circle-fill'],
                        'danger'  => ['text-bg-danger', 'bi-exclamation-octagon-fill'],
                        'warning' => ['text-bg-warning text-dark', 'bi-exclamation-triangle-fill'],
                        'info'    => ['text-bg-info text-dark', 'bi-info-circle-fill'],
                    ];
                    [$toastClass, $iconClass] = $colorMap[$type] ?? ['text-bg-primary', 'bi-bell-fill'];
                    $closeBtnClass = in_array($type, ['warning', 'info'], true) ? 'btn-close' : 'btn-close btn-close-white';
                    ?>
                    <div class="toast show w-100 align-items-center <?= $toastClass ?> border-0 shadow-sm js-flash-toast"
                         role="alert" aria-live="assertive" aria-atomic="true" data-bs-delay="6000">
                        <div class="d-flex">
                            <div class="toast-body d-flex align-items-center gap-2">
                                <i class="bi <?= $iconClass ?>" aria-hidden="true"></i>
                                <span><?= e($flash['message']) ?></span>
                            </div>
                            <button type="button" class="<?= $closeBtnClass ?> me-2 m-auto"
                                    data-bs-dismiss="toast" aria-label="Close notification"></button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</header>

<main id="main-content" class="flex-grow-1 py-4">
