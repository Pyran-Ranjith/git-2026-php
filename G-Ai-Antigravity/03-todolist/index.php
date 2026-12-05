<?php
/**
 * TaskFlow Public Landing / Marketing Page
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$pageTitle   = 'Stay Ahead of Every Deadline';
$currentPage = 'home';
$loggedIn    = is_authenticated();

require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
    <!-- Hero Section -->
    <section class="hero-section text-white p-4 p-md-5 mb-5 shadow">
        <div class="row align-items-center g-4">
            <div class="col-lg-7">
                <span class="badge bg-light text-primary fw-semibold mb-3 px-3 py-2">
                    <i class="bi bi-lightning-charge-fill me-1" aria-hidden="true"></i>
                    Smart Multi-Channel Task Reminders
                </span>
                <h1 class="display-5 fw-bold mb-3">
                    Never Miss a Task or Event Deadline Again
                </h1>
                <p class="lead text-white-50 mb-4">
                    TaskFlow combines clean personal task management with automated reminders delivered straight to your Email, SMS, and WhatsApp 24 hours before every deadline.
                </p>
                <div class="d-flex flex-wrap gap-3">
                    <?php if ($loggedIn): ?>
                        <a href="dashboard.php" class="btn btn-light btn-lg text-primary fw-semibold px-4">
                            <i class="bi bi-speedometer2 me-2" aria-hidden="true"></i>Go to Dashboard
                        </a>
                        <a href="task-create.php" class="btn btn-outline-light btn-lg px-4">
                            <i class="bi bi-plus-circle me-2" aria-hidden="true"></i>Create New Task
                        </a>
                    <?php else: ?>
                        <a href="register.php" class="btn btn-light btn-lg text-primary fw-semibold px-4">
                            <i class="bi bi-person-plus me-2" aria-hidden="true"></i>Create Free Account
                        </a>
                        <a href="login.php" class="btn btn-outline-light btn-lg px-4">
                            <i class="bi bi-box-arrow-in-right me-2" aria-hidden="true"></i>Sign In
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card border-0 shadow-lg text-dark">
                    <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                        <span class="fw-bold"><i class="bi bi-calendar-check text-primary me-2" aria-hidden="true"></i>Upcoming Preview</span>
                        <span class="badge bg-primary-subtle text-primary">Auto-Reminders On</span>
                    </div>
                    <div class="card-body p-3">
                        <div class="list-group list-group-flush">
                            <div class="list-group-item px-0 d-flex justify-content-between align-items-start">
                                <div>
                                    <div class="fw-semibold">Q4 Project Kickoff</div>
                                    <small class="text-muted"><i class="bi bi-clock me-1" aria-hidden="true"></i>Due in 6 hours</small>
                                </div>
                                <span class="badge bg-danger">High</span>
                            </div>
                            <div class="list-group-item px-0 d-flex justify-content-between align-items-start">
                                <div>
                                    <div class="fw-semibold">Client Invoice Review</div>
                                    <small class="text-muted"><i class="bi bi-envelope me-1" aria-hidden="true"></i>Email + WhatsApp queued</small>
                                </div>
                                <span class="badge bg-warning text-dark">Medium</span>
                            </div>
                            <div class="list-group-item px-0 d-flex justify-content-between align-items-start border-bottom-0">
                                <div>
                                    <div class="fw-semibold">Weekly Sprint Notes</div>
                                    <small class="text-success"><i class="bi bi-check-circle me-1" aria-hidden="true"></i>Completed</small>
                                </div>
                                <span class="badge bg-info text-dark">Low</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="mb-5" aria-labelledby="features-heading">
        <div class="text-center mb-4">
            <h2 id="features-heading" class="h3 fw-bold">Built for Reliable Personal Productivity</h2>
            <p class="text-muted">Everything you need to organize tasks and stay notified on the channels you actually check.</p>
        </div>
        <div class="row g-4">
            <div class="col-md-4">
                <div class="card h-100 border-0 shadow-sm stat-card">
                    <div class="card-body p-4">
                        <div class="stat-icon bg-primary-subtle text-primary mb-3">
                            <i class="bi bi-envelope-paper" aria-hidden="true"></i>
                        </div>
                        <h3 class="h5 fw-bold">Email, SMS &amp; WhatsApp</h3>
                        <p class="text-muted small mb-0">
                            Automated cron-driven alerts notify you 24 hours before due dates via PHPMailer SMTP, Twilio SMS, and WhatsApp.
                        </p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card h-100 border-0 shadow-sm stat-card">
                    <div class="card-body p-4">
                        <div class="stat-icon bg-success-subtle text-success mb-3">
                            <i class="bi bi-funnel" aria-hidden="true"></i>
                        </div>
                        <h3 class="h5 fw-bold">Priorities, Filters &amp; Search</h3>
                        <p class="text-muted small mb-0">
                            Filter tasks by Pending, Completed, or Overdue status, search by title, and highlight overdue items automatically.
                        </p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card h-100 border-0 shadow-sm stat-card">
                    <div class="card-body p-4">
                        <div class="stat-icon bg-warning-subtle text-warning-emphasis mb-3">
                            <i class="bi bi-shield-lock" aria-hidden="true"></i>
                        </div>
                        <h3 class="h5 fw-bold">Secure by Design</h3>
                        <p class="text-muted small mb-0">
                            Protected with PDO prepared statements, CSRF tokens, login rate limiting, bcrypt passwords, and signed Remember-Me cookies.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- How It Works -->
    <section class="card border-0 shadow-sm p-4 p-md-5 bg-white">
        <div class="row align-items-center g-4">
            <div class="col-lg-8">
                <h2 class="h4 fw-bold mb-2">Ready to streamline your schedule?</h2>
                <p class="text-muted mb-0">
                    Create your account in seconds, set your preferred notification channels in your profile, and let TaskFlow keep every deadline on track.
                </p>
            </div>
            <div class="col-lg-4 text-lg-end">
                <?php if ($loggedIn): ?>
                    <a href="dashboard.php" class="btn btn-primary btn-lg px-4">Open Dashboard</a>
                <?php else: ?>
                    <a href="register.php" class="btn btn-primary btn-lg px-4">Start Using TaskFlow</a>
                <?php endif; ?>
            </div>
        </div>
    </section>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
