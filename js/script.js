document.addEventListener('DOMContentLoaded', function () {
    // Enable Bootstrap tooltips
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });

    // Mobile sidebar toggle
    var sidebar = document.getElementById('hmsSidebar');
    var sidebarToggle = document.getElementById('sidebarToggle');
    var sidebarBackdrop = document.getElementById('sidebarBackdrop');

    if (sidebar && sidebarToggle && sidebarBackdrop) {
        sidebarToggle.addEventListener('click', function () {
            sidebar.classList.toggle('show');
            sidebarBackdrop.classList.toggle('show');
        });
        sidebarBackdrop.addEventListener('click', function () {
            sidebar.classList.remove('show');
            sidebarBackdrop.classList.remove('show');
        });
    }

    // Bootstrap form validation
    var forms = document.querySelectorAll('.needs-validation');
    Array.prototype.slice.call(forms).forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        }, false);
    });

    // Appointment time validation (9:00 AM - 5:00 PM)
    var appointmentTime = document.getElementById('appointment_time');
    if (appointmentTime) {
        appointmentTime.addEventListener('change', function () {
            if (!this.value) return;
            var hours = parseInt(this.value.split(':')[0], 10);
            if (hours < 9 || hours > 17) {
                alert('Please select a time between 9:00 AM and 5:00 PM.');
                this.value = '';
            }
        });
    }

    // Minimum date for new appointments
    var appointmentDate = document.getElementById('appointment_date');
    if (appointmentDate && !appointmentDate.dataset.allowPast) {
        var today = new Date().toISOString().split('T')[0];
        appointmentDate.setAttribute('min', today);
    }

    // Password visibility toggle on login
    var togglePassword = document.getElementById('togglePassword');
    var passwordInput = document.getElementById('password');
    if (togglePassword && passwordInput) {
        togglePassword.addEventListener('click', function () {
            var type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            this.querySelector('i').classList.toggle('fa-eye');
            this.querySelector('i').classList.toggle('fa-eye-slash');
        });
    }

    // Light / Dark Theme Switcher
    var themeToggle = document.getElementById('themeToggle');
    var themeIcon = document.getElementById('themeIcon');
    var themeLabel = document.getElementById('themeLabel');

    function syncThemeUI(theme) {
        if (!themeIcon) return;
        if (theme === 'dark') {
            themeIcon.className = 'fas fa-sun text-warning';
            if (themeLabel) themeLabel.textContent = 'Light';
        } else {
            themeIcon.className = 'fas fa-moon';
            if (themeLabel) themeLabel.textContent = 'Dark';
        }
    }

    var currentTheme = document.documentElement.getAttribute('data-theme') || 'light';
    syncThemeUI(currentTheme);

    if (themeToggle) {
        themeToggle.addEventListener('click', function () {
            var nextTheme = (document.documentElement.getAttribute('data-theme') === 'dark') ? 'light' : 'dark';
            document.documentElement.setAttribute('data-theme', nextTheme);
            localStorage.setItem('hms_theme', nextTheme);
            syncThemeUI(nextTheme);
        });
    }
});
