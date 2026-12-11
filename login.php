<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';

if (isset($_SESSION['user_id'])) {
    $dest = ($_SESSION['role'] ?? '') === 'patient' ? 'patient_portal.php' : 'dashboard.php';
    header("Location: " . url($dest));
    exit();
}

$error = null;
$portal_mode = $_POST['portal_mode'] ?? ($_GET['portal'] ?? 'patient');
if (!in_array($portal_mode, ['patient', 'staff'], true)) {
    $portal_mode = 'patient';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($password, $user['password'])) {
        if ($portal_mode === 'patient' && $user['role'] !== 'patient') {
            $error = "This account is a Staff/Admin account. Please switch to the Admin / Staff tab.";
        } elseif ($portal_mode === 'staff' && $user['role'] === 'patient') {
            $error = "This is a Patient account. Please switch to the Patient Portal tab.";
        } else {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];

            $dest = $user['role'] === 'patient' ? 'patient_portal.php' : 'dashboard.php';
            header("Location: " . url($dest));
            exit();
        }
    } else {
        $error = "Invalid username or password. Please try again.";
    }
}

$page_title = 'Sign In';
include __DIR__ . '/includes/header.php';
?>
<div class="login-split">
    <div class="login-hero">
        <div class="login-hero-icon">
            <i class="fas fa-heartbeat"></i>
        </div>
        <h1 class="fw-bold mb-2" style="font-size: 2.15rem; letter-spacing: -0.03em;">MediCare HMS</h1>
        <p class="mb-0 opacity-75 fs-6">Care &bull; Compassion &bull; Excellence</p>

        <div class="hero-feature-list">
            <div class="hero-feature-item">
                <div class="hero-feature-icon"><i class="fas fa-user-md text-info"></i></div>
                <div>
                    <div class="fw-bold">Live Doctor Availability</div>
                    <div class="opacity-75 small">See available specialists in real time</div>
                </div>
            </div>
            <div class="hero-feature-item">
                <div class="hero-feature-icon"><i class="fas fa-calendar-check text-success"></i></div>
                <div>
                    <div class="fw-bold">Instant Appointment Booking</div>
                    <div class="opacity-75 small">Schedule and manage visits effortlessly</div>
                </div>
            </div>
            <div class="hero-feature-item">
                <div class="hero-feature-icon"><i class="fas fa-shield-alt text-warning"></i></div>
                <div>
                    <div class="fw-bold">Role-Based Portals</div>
                    <div class="opacity-75 small">Dedicated Patient &amp; Admin/Staff access</div>
                </div>
            </div>
        </div>
    </div>

    <div class="login-form-pane">
        <div class="login-card">
            <div class="text-center mb-3">
                <h2 class="fw-bold mb-1" style="font-size: 1.55rem; letter-spacing: -0.02em;">Welcome Back!</h2>
                <p class="text-muted small mb-0">Choose your portal and sign in to continue</p>
            </div>

            <div class="portal-switcher" role="tablist">
                <button type="button" class="portal-tab-btn <?php echo $portal_mode === 'patient' ? 'active' : ''; ?>" data-portal="patient">
                    <i class="fas fa-user-injured"></i>
                    <span>Patient Portal</span>
                </button>
                <button type="button" class="portal-tab-btn <?php echo $portal_mode === 'staff' ? 'active' : ''; ?>" data-portal="staff">
                    <i class="fas fa-user-shield"></i>
                    <span>Admin / Staff</span>
                </button>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger d-flex align-items-center gap-2 py-2 small" role="alert">
                    <i class="fas fa-exclamation-circle"></i>
                    <span><?php echo e($error); ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" action="" class="needs-validation" novalidate>
                <input type="hidden" name="portal_mode" id="portalModeInput" value="<?php echo e($portal_mode); ?>">

                <div class="mb-3">
                    <label for="username" class="form-label">Username</label>
                    <div class="input-group">
                        <span class="input-group-text bg-transparent border-end-0 text-muted"><i class="fas fa-user"></i></span>
                        <input type="text" class="form-control border-start-0 ps-0" id="username" name="username"
                               placeholder="Enter your username" value="<?php echo e($_POST['username'] ?? ''); ?>" required autofocus>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label">Password</label>
                    <div class="input-group">
                        <span class="input-group-text bg-transparent border-end-0 text-muted"><i class="fas fa-lock"></i></span>
                        <input type="password" class="form-control border-start-0 border-end-0 ps-0" id="password" name="password"
                               placeholder="Enter your password" required>
                        <button class="btn btn-light border border-start-0 text-muted" type="button" id="togglePassword" title="Show/Hide Password">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center mb-4 small">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="rememberMe" checked>
                        <label class="form-check-label text-muted" for="rememberMe">Remember me</label>
                    </div>
                </div>

                <button type="submit" class="btn btn-auth-primary w-100" id="loginSubmitBtn">
                    <i class="fas fa-sign-in-alt me-2"></i>
                    <span><?php echo $portal_mode === 'staff' ? 'Sign In to Staff Portal' : 'Sign In to Patient Portal'; ?></span>
                </button>
            </form>

            <div id="patientRegisterBox" class="mt-4 pt-3 border-top text-center small text-muted <?php echo $portal_mode === 'patient' ? '' : 'd-none'; ?>">
                New patient?
                <a href="<?php echo url('register.php'); ?>" class="fw-bold text-decoration-none" style="color: var(--hms-primary);">Create a Patient Account</a>
            </div>
        </div>
        <div class="text-muted small mt-4">&copy; <?php echo date('Y'); ?> MediCare Hospital Management System.</div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var tabs = document.querySelectorAll('.portal-tab-btn');
    var portalInput = document.getElementById('portalModeInput');
    var submitText = document.querySelector('#loginSubmitBtn span');
    var regBox = document.getElementById('patientRegisterBox');

    tabs.forEach(function (tab) {
        tab.addEventListener('click', function () {
            tabs.forEach(function (t) { t.classList.remove('active'); });
            this.classList.add('active');
            var mode = this.dataset.portal;
            portalInput.value = mode;
            if (mode === 'staff') {
                submitText.textContent = 'Sign In to Staff Portal';
                regBox.classList.add('d-none');
            } else {
                submitText.textContent = 'Sign In to Patient Portal';
                regBox.classList.remove('d-none');
            }
        });
    });
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
