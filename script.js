// assets/js/script.js

document.addEventListener('DOMContentLoaded', function() {
    // Initialize all JavaScript functionality
    initModals();
    initFormValidation();
    initNotifications();
    initCalendarNavigation();
    initPasswordToggle();
    initResponsiveMenu();
    initAutoLogout();
});

// Modal functionality
function initModals() {
    // Open modal
    document.querySelectorAll('[data-modal-target]').forEach(button => {
        button.addEventListener('click', () => {
            const modal = document.querySelector(button.dataset.modalTarget);
            if (modal) {
                openModal(modal);
            }
        });
    });

    // Close modal
    document.querySelectorAll('.modal-close, .modal-overlay').forEach(closeBtn => {
        closeBtn.addEventListener('click', () => {
            const modals = document.querySelectorAll('.modal.active');
            modals.forEach(modal => {
                closeModal(modal);
            });
        });
    });

    // Close modal with Escape key
    document.addEventListener('keydown', e => {
        if (e.key === 'Escape') {
            const modals = document.querySelectorAll('.modal.active');
            modals.forEach(modal => {
                closeModal(modal);
            });
        }
    });
}

function openModal(modal) {
    if (modal == null) return;
    modal.classList.add('active');
    document.body.style.overflow = 'hidden'; // Prevent scrolling when modal is open
}

function closeModal(modal) {
    if (modal == null) return;
    modal.classList.remove('active');
    document.body.style.overflow = 'auto'; // Re-enable scrolling
}

// Form validation
function initFormValidation() {
    const forms = document.querySelectorAll('form[data-validate]');
    
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            if (!validateForm(this)) {
                e.preventDefault();
            }
        });
    });
}

function validateForm(form) {
    let isValid = true;
    const inputs = form.querySelectorAll('input[required], select[required], textarea[required]');
    
    inputs.forEach(input => {
        // Reset previous error states
        input.classList.remove('error');
        const errorElement = document.getElementById(`${input.id}-error`);
        if (errorElement) {
            errorElement.remove();
        }
        
        // Validate based on input type
        if (input.type === 'email' && input.value) {
            if (!isValidEmail(input.value)) {
                showError(input, 'Please enter a valid email address');
                isValid = false;
            }
        }
        
        if (input.type === 'password' && input.value) {
            if (!isStrongPassword(input.value)) {
                showError(input, 'Password must be at least 8 characters with uppercase, lowercase, and number');
                isValid = false;
            }
        }
        
        // Check for empty required fields
        if (!input.value.trim()) {
            showError(input, 'This field is required');
            isValid = false;
        }
    });
    
    return isValid;
}

function showError(input, message) {
    input.classList.add('error');
    const errorElement = document.createElement('div');
    errorElement.className = 'error-message';
    errorElement.id = `${input.id}-error`;
    errorElement.textContent = message;
    input.parentNode.appendChild(errorElement);
}

function isValidEmail(email) {
    const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return re.test(email);
}

function isStrongPassword(password) {
    // At least 8 characters, 1 uppercase, 1 lowercase, 1 number
    const re = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,}$/;
    return re.test(password);
}

// Notifications
function initNotifications() {
    // Auto-hide success/error messages after 5 seconds
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.opacity = '0';
            setTimeout(() => {
                if (alert.parentNode) {
                    alert.parentNode.removeChild(alert);
                }
            }, 300);
        }, 5000);
    });
    
    // Mark notification as read with AJAX
    document.querySelectorAll('.notification .mark-as-read').forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            const notificationId = this.dataset.notificationId;
            
            // AJAX call to mark as read
            fetch(`../ajax/mark_notification_read.php?id=${notificationId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const notification = this.closest('.notification');
                        notification.classList.remove('unread');
                        notification.classList.add('read');
                        this.remove();
                        
                        // Update notification count
                        const countElement = document.getElementById('unread-notification-count');
                        if (countElement) {
                            const currentCount = parseInt(countElement.textContent);
                            countElement.textContent = currentCount - 1;
                            
                            if (currentCount - 1 === 0) {
                                countElement.style.display = 'none';
                            }
                        }
                    }
                })
                .catch(error => console.error('Error:', error));
        });
    });
}

// Calendar navigation
function initCalendarNavigation() {
    // Date picker functionality for reports
    const dateInputs = document.querySelectorAll('input[type="date"]');
    dateInputs.forEach(input => {
        input.addEventListener('change', function() {
            this.form.submit();
        });
    });
    
    // Month navigation for meal calendar
    const monthNav = document.querySelectorAll('.month-navigation');
    monthNav.forEach(nav => {
        nav.addEventListener('click', function(e) {
            if (e.target.tagName === 'A') {
                e.preventDefault();
                const month = e.target.dataset.month;
                window.location.href = `meal_booking.php?month=${month}`;
            }
        });
    });
}

// Password visibility toggle
function initPasswordToggle() {
    document.querySelectorAll('.password-toggle').forEach(toggle => {
        toggle.addEventListener('click', function() {
            const input = this.previousElementSibling;
            if (input.type === 'password') {
                input.type = 'text';
                this.textContent = 'Hide';
            } else {
                input.type = 'password';
                this.textContent = 'Show';
            }
        });
    });
}

// Responsive menu
function initResponsiveMenu() {
    const menuToggle = document.querySelector('.menu-toggle');
    if (menuToggle) {
        menuToggle.addEventListener('click', function() {
            const nav = document.querySelector('nav ul');
            nav.classList.toggle('active');
            this.classList.toggle('active');
        });
    }
    
    // Close menu when clicking outside
    document.addEventListener('click', function(e) {
        const nav = document.querySelector('nav ul');
        const menuToggle = document.querySelector('.menu-toggle');
        
        if (nav && nav.classList.contains('active') && 
            !e.target.closest('nav') && 
            !e.target.closest('.menu-toggle')) {
            nav.classList.remove('active');
            if (menuToggle) menuToggle.classList.remove('active');
        }
    });
}

// Auto logout after inactivity
function initAutoLogout() {
    let inactivityTime = function() {
        let time;
        window.onload = resetTimer;
        document.onmousemove = resetTimer;
        document.onkeypress = resetTimer;
        
        function logout() {
            // Show warning first
            if (!document.querySelector('.inactivity-warning')) {
                const warning = document.createElement('div');
                warning.className = 'alert alert-warning inactivity-warning';
                warning.innerHTML = `
                    <p>You will be logged out due to inactivity in 1 minute. 
                    <a href="#" id="stay-logged-in">Stay logged in</a></p>
                `;
                document.body.appendChild(warning);
                
                document.getElementById('stay-logged-in').addEventListener('click', function(e) {
                    e.preventDefault();
                    warning.remove();
                    resetTimer();
                });
                
                // Final logout after warning
                setTimeout(() => {
                    if (document.querySelector('.inactivity-warning')) {
                        window.location.href = 'logout.php?reason=inactivity';
                    }
                }, 60000);
            }
        }
        
        function resetTimer() {
            clearTimeout(time);
            time = setTimeout(logout, 14 * 60 * 1000); // 14 minutes
            const warning = document.querySelector('.inactivity-warning');
            if (warning) warning.remove();
        }
    };
    
    // Only enable auto logout for authenticated pages
    if (document.body.classList.contains('authenticated')) {
        inactivityTime();
    }
}

// AJAX helper functions
function ajaxRequest(url, method = 'GET', data = null) {
    return new Promise((resolve, reject) => {
        const xhr = new XMLHttpRequest();
        xhr.open(method, url, true);
        xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
        xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
        
        xhr.onload = function() {
            if (xhr.status >= 200 && xhr.status < 300) {
                try {
                    const response = JSON.parse(xhr.responseText);
                    resolve(response);
                } catch (e) {
                    resolve(xhr.responseText);
                }
            } else {
                reject(xhr.statusText);
            }
        };
        
        xhr.onerror = function() {
            reject(xhr.statusText);
        };
        
        xhr.send(data);
    });
}

// Utility function to format dates
function formatDate(date, format = 'YYYY-MM-DD') {
    const d = new Date(date);
    const year = d.getFullYear();
    const month = String(d.getMonth() + 1).padStart(2, '0');
    const day = String(d.getDate()).padStart(2, '0');
    
    return format.replace('YYYY', year).replace('MM', month).replace('DD', day);
}

// Export functions for use in other scripts
window.MealManager = {
    openModal,
    closeModal,
    validateForm,
    ajaxRequest,
    formatDate
};
