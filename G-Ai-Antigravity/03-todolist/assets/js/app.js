/**
 * TaskFlow Frontend Behaviors
 * - Auto-initialize flash message toasts
 * - Client-side Bootstrap validation + submit loading spinner
 * - Delete confirmation modal population
 * - Password visibility toggles
 */

document.addEventListener('DOMContentLoaded', () => {
    // 1. Initialize Bootstrap Toasts for flash messages
    const toastEls = document.querySelectorAll('.js-flash-toast');
    toastEls.forEach((el) => {
        if (window.bootstrap && window.bootstrap.Toast) {
            const toast = new window.bootstrap.Toast(el);
            toast.show();
        }
    });

    // 2. Bootstrap form validation + loading spinner on valid submission
    const forms = document.querySelectorAll('form.needs-validation');
    forms.forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
                form.classList.add('was-validated');
                return;
            }

            form.classList.add('was-validated');
            const submitBtn = event.submitter || form.querySelector('button[type="submit"]');
            if (submitBtn && !submitBtn.dataset.noSpinner) {
                applySubmitSpinner(form, submitBtn);
            }
        });
    });

    // 3. Loading spinner for non-validated quick action forms (e.g. test notification, toggle)
    const quickForms = document.querySelectorAll('form.js-loading-form');
    quickForms.forEach((form) => {
        form.addEventListener('submit', (event) => {
            const submitBtn = event.submitter || form.querySelector('button[type="submit"]');
            if (submitBtn) {
                applySubmitSpinner(form, submitBtn);
            }
        });
    });

    /**
     * Preserve submit button name/value before disabling it during submission.
     */
    function applySubmitSpinner(form, submitBtn) {
        if (submitBtn.name) {
            const hidden = document.createElement('input');
            hidden.type = 'hidden';
            hidden.name = submitBtn.name;
            hidden.value = submitBtn.value;
            form.appendChild(hidden);
        }
        const loadingText = submitBtn.dataset.loadingText || 'Processing...';
        submitBtn.disabled = true;
        submitBtn.innerHTML =
            '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>' +
            loadingText;
    }

    // 4. Delete task confirmation modal
    const deleteModalEl = document.getElementById('deleteTaskModal');
    if (deleteModalEl) {
        deleteModalEl.addEventListener('show.bs.modal', (event) => {
            const trigger = event.relatedTarget;
            if (!trigger) {
                return;
            }
            const taskId    = trigger.getAttribute('data-task-id') || '';
            const taskTitle = trigger.getAttribute('data-task-title') || 'this task';
            const returnTo  = trigger.getAttribute('data-return-to') || 'tasks.php';

            const idInput       = deleteModalEl.querySelector('#deleteTaskIdInput');
            const returnInput   = deleteModalEl.querySelector('#deleteReturnToInput');
            const titleDisplay  = deleteModalEl.querySelector('#deleteTaskTitleText');

            if (idInput) idInput.value = taskId;
            if (returnInput) returnInput.value = returnTo;
            if (titleDisplay) titleDisplay.textContent = taskTitle;
        });
    }

    // 5. Password visibility toggle buttons
    document.querySelectorAll('.js-toggle-password').forEach((btn) => {
        btn.addEventListener('click', () => {
            const targetId = btn.getAttribute('data-target');
            const input    = targetId ? document.getElementById(targetId) : null;
            if (!input) {
                return;
            }
            const isPassword = input.type === 'password';
            input.type = isPassword ? 'text' : 'password';
            const icon = btn.querySelector('i');
            if (icon) {
                icon.className = isPassword ? 'bi bi-eye-slash' : 'bi bi-eye';
            }
            btn.setAttribute('aria-label', isPassword ? 'Hide password' : 'Show password');
        });
    });
});
