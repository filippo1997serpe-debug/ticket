/**
 * Help Desk Aziendale - JavaScript App
 */

document.addEventListener('DOMContentLoaded', function() {
    // Sidebar Toggle
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebar = document.getElementById('sidebar');
    const content = document.getElementById('content');

    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', function() {
            sidebar.classList.toggle('collapsed');
            sidebar.classList.toggle('show');
            content.classList.toggle('expanded');

            // Save state
            localStorage.setItem('sidebarCollapsed', sidebar.classList.contains('collapsed'));
        });

        // Restore state
        if (localStorage.getItem('sidebarCollapsed') === 'true') {
            sidebar.classList.add('collapsed');
            content.classList.add('expanded');
        }
    }

    // Load Notifications
    loadNotifications();

    // Auto-dismiss alerts
    const alerts = document.querySelectorAll('.alert-dismissible');
    alerts.forEach(function(alert) {
        setTimeout(function() {
            const bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        }, 5000);
    });

    // Initialize tooltips
    const tooltipTriggerList = document.querySelectorAll('[data-bs-toggle="tooltip"]');
    tooltipTriggerList.forEach(function(tooltipTriggerEl) {
        new bootstrap.Tooltip(tooltipTriggerEl);
    });

    // Category filter based on department
    const departmentSelect = document.getElementById('department_id');
    const categorySelect = document.getElementById('category_id');

    if (departmentSelect && categorySelect) {
        departmentSelect.addEventListener('change', function() {
            loadCategories(this.value);
        });
    }

    // Confirm delete
    document.querySelectorAll('[data-confirm]').forEach(function(el) {
        el.addEventListener('click', function(e) {
            if (!confirm(this.dataset.confirm || 'Sei sicuro di voler procedere?')) {
                e.preventDefault();
            }
        });
    });

    // Form validation
    const forms = document.querySelectorAll('.needs-validation');
    forms.forEach(function(form) {
        form.addEventListener('submit', function(event) {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        });
    });

    // Canned responses
    const cannedSelect = document.getElementById('canned_response');
    const messageTextarea = document.getElementById('message');

    if (cannedSelect && messageTextarea) {
        cannedSelect.addEventListener('change', function() {
            if (this.value) {
                messageTextarea.value = this.value;
                this.value = '';
            }
        });
    }

    // Color picker sync
    document.querySelectorAll('input[type="color"]').forEach(function(colorInput) {
        const textInput = colorInput.parentElement.querySelector('input[type="text"]');
        if (textInput) {
            colorInput.addEventListener('input', function() {
                textInput.value = this.value;
            });
            textInput.addEventListener('input', function() {
                if (/^#[0-9A-Fa-f]{6}$/.test(this.value)) {
                    colorInput.value = this.value;
                }
            });
        }
    });
});

/**
 * Load notifications via AJAX
 */
function loadNotifications() {
    const container = document.getElementById('notifications-list');
    if (!container) return;

    fetch(BASE_URL + 'api/notifications.php')
        .then(response => response.json())
        .then(data => {
            if (data.length === 0) {
                container.innerHTML = '<div class="dropdown-item text-center text-muted">Nessuna notifica</div>';
                return;
            }

            let html = '';
            data.forEach(function(notification) {
                const unreadClass = notification.is_read == 0 ? 'unread' : '';
                html += `
                    <a class="dropdown-item notification-item ${unreadClass}" href="${notification.url || '#'}">
                        <div class="d-flex align-items-start">
                            <div class="flex-shrink-0">
                                <i class="fas ${getNotificationIcon(notification.type)} text-primary"></i>
                            </div>
                            <div class="flex-grow-1 ms-2">
                                <div class="fw-semibold">${escapeHtml(notification.title)}</div>
                                <small class="text-muted">${notification.time_ago}</small>
                            </div>
                        </div>
                    </a>
                `;
            });
            container.innerHTML = html;
        })
        .catch(error => {
            container.innerHTML = '<div class="dropdown-item text-center text-danger">Errore caricamento</div>';
        });
}

/**
 * Get notification icon based on type
 */
function getNotificationIcon(type) {
    const icons = {
        'new_ticket': 'fa-ticket-alt',
        'ticket_reply': 'fa-reply',
        'status_change': 'fa-exchange-alt',
        'assigned': 'fa-user-plus'
    };
    return icons[type] || 'fa-bell';
}

/**
 * Load categories based on department
 */
function loadCategories(departmentId) {
    const categorySelect = document.getElementById('category_id');
    if (!categorySelect) return;

    categorySelect.innerHTML = '<option value="">Caricamento...</option>';

    fetch(BASE_URL + 'api/categories.php?department_id=' + departmentId)
        .then(response => response.json())
        .then(data => {
            let html = '<option value="">Seleziona categoria</option>';
            data.forEach(function(category) {
                html += `<option value="${category.id}">${escapeHtml(category.name)}</option>`;
            });
            categorySelect.innerHTML = html;
        })
        .catch(error => {
            categorySelect.innerHTML = '<option value="">Errore caricamento</option>';
        });
}

/**
 * Escape HTML
 */
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

/**
 * Format date
 */
function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('it-IT', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
}

/**
 * Show toast notification
 */
function showToast(message, type = 'info') {
    const toastContainer = document.getElementById('toast-container') || createToastContainer();

    const toastHtml = `
        <div class="toast align-items-center text-white bg-${type} border-0" role="alert">
            <div class="d-flex">
                <div class="toast-body">${message}</div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
            </div>
        </div>
    `;

    toastContainer.insertAdjacentHTML('beforeend', toastHtml);
    const toast = toastContainer.lastElementChild;
    const bsToast = new bootstrap.Toast(toast);
    bsToast.show();

    toast.addEventListener('hidden.bs.toast', function() {
        toast.remove();
    });
}

function createToastContainer() {
    const container = document.createElement('div');
    container.id = 'toast-container';
    container.className = 'toast-container position-fixed bottom-0 end-0 p-3';
    document.body.appendChild(container);
    return container;
}

// Base URL for API calls
const BASE_URL = document.querySelector('meta[name="base-url"]')?.content || '/';
