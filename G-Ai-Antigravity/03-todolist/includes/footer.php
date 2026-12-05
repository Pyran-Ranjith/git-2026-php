<?php
/**
 * TaskFlow Shared Sticky 3-Column Footer
 */

declare(strict_types=1);

$footerLoggedIn = function_exists('is_authenticated') && is_authenticated();
?>
</main>

<footer class="footer mt-auto bg-dark text-light pt-5 pb-3 border-top border-secondary-subtle">
    <div class="container">
        <div class="row g-4 pb-4 border-bottom border-secondary">
            <div class="col-md-4">
                <h2 class="h5 fw-bold text-white d-flex align-items-center gap-2 mb-3">
                    <i class="bi bi-check2-square text-primary" aria-hidden="true"></i>
                    <span>TaskFlow</span>
                </h2>
                <p class="text-secondary small mb-0">
                    Organize your daily tasks, prioritize deadlines, and never miss an important event with automated Email, SMS, and WhatsApp reminders.
                </p>
            </div>

            <div class="col-md-4">
                <h2 class="h6 text-uppercase fw-semibold text-white mb-3">Quick Links</h2>
                <ul class="list-unstyled small mb-0 d-flex flex-column gap-2">
                    <?php if ($footerLoggedIn): ?>
                        <li><a class="footer-link" href="dashboard.php">Dashboard</a></li>
                        <li><a class="footer-link" href="tasks.php">My Tasks</a></li>
                        <li><a class="footer-link" href="task-create.php">Create Task</a></li>
                        <li><a class="footer-link" href="profile.php">Profile &amp; Preferences</a></li>
                    <?php else: ?>
                        <li><a class="footer-link" href="index.php">Home</a></li>
                        <li><a class="footer-link" href="login.php">Login</a></li>
                        <li><a class="footer-link" href="register.php">Create Account</a></li>
                        <li><a class="footer-link" href="forgot-password.php">Reset Password</a></li>
                    <?php endif; ?>
                </ul>
            </div>

            <div class="col-md-4">
                <h2 class="h6 text-uppercase fw-semibold text-white mb-3">Contact &amp; Support</h2>
                <ul class="list-unstyled small text-secondary mb-0 d-flex flex-column gap-2">
                    <li>
                        <i class="bi bi-envelope me-2 text-primary" aria-hidden="true"></i>
                        <a class="footer-link" href="mailto:support@taskflow.local">support@taskflow.local</a>
                    </li>
                    <li>
                        <i class="bi bi-bell me-2 text-primary" aria-hidden="true"></i>
                        Multi-channel Alerts: Email, SMS &amp; WhatsApp
                    </li>
                    <li>
                        <i class="bi bi-shield-check me-2 text-primary" aria-hidden="true"></i>
                        Protected with PDO, CSRF &amp; Session Security
                    </li>
                </ul>
            </div>
        </div>

        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center pt-3 small text-secondary">
            <div>&copy; <?= date('Y') ?> TaskFlow. All rights reserved.</div>
            <div class="mt-2 mt-sm-0">Built with PHP 8, MySQL &amp; Bootstrap 5</div>
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz"
        crossorigin="anonymous"></script>
<script src="assets/js/app.js"></script>
</body>
</html>
