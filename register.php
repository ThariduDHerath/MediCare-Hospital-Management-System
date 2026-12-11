<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';

if (isset($_SESSION['user_id'])) {
    $dest = ($_SESSION['role'] ?? '') === 'patient' ? 'patient_portal.php' : 'dashboard.php';
    header("Location: " . url($dest));
    exit();
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $date_of_birth = $_POST['date_of_birth'] ?? '';
    $gender = $_POST['gender'] ?? '';
    $contact_number = trim($_POST['contact_number'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if ($first_name === '' || $last_name === '' || $date_of_birth === '' || $gender === '' || $contact_number === '' || $username === '' || $password === '') {
        $error = "Please fill in all required fields.";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters long.";
    } else {
        $check = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $check->execute([$username]);
        if ($check->rowCount() > 0) {
            $error = "That username is already taken. Please choose another.";
        } else {
            try {
                $pdo->beginTransaction();

                $hashed = password_hash($password, PASSWORD_DEFAULT);
                $user_stmt = $pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, 'patient')");
                $user_stmt->execute([$username, $hashed]);
                $user_id = (int)$pdo->lastInsertId();

                $pat_stmt = $pdo->prepare("INSERT INTO patients (user_id, first_name, last_name, date_of_birth, gender, contact_number, email, address) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $pat_stmt->execute([$user_id, $first_name, $last_name, $date_of_birth, $gender, $contact_number, $email, $address]);

                $pdo->commit();

                $_SESSION['user_id'] = $user_id;
                $_SESSION['username'] = $username;
                $_SESSION['role'] = 'patient';
                $_SESSION['success'] = "Welcome to MediCare HMS, $first_name! Your account is ready.";

                header("Location: " . url('patient_portal.php'));
                exit();
            } catch (Exception $e) {
                $pdo->rollBack();
                $error = "Registration failed: " . $e->getMessage();
            }
        }
    }
}

$page_title = 'Patient Registration';
include __DIR__ . '/includes/header.php';
?>
<div class="login-split">
    <div class="login-hero">
        <div class="login-hero-icon">
            <i class="fas fa-user-plus"></i>
        </div>
        <h1 class="fw-bold mb-2" style="font-size: 2.05rem; letter-spacing: -0.03em;">Join MediCare HMS</h1>
        <p class="mb-0 opacity-75 fs-6">Your health journey starts in seconds</p>

        <div class="hero-feature-list">
            <div class="hero-feature-item">
                <div class="hero-feature-icon"><i class="fas fa-check-circle text-success"></i></div>
                <div>
                    <div class="fw-bold">1. Check Green-Status Doctors</div>
                    <div class="opacity-75 small">Instantly view specialists available now</div>
                </div>
            </div>
            <div class="hero-feature-item">
                <div class="hero-feature-icon"><i class="fas fa-clock text-info"></i></div>
                <div>
                    <div class="fw-bold">2. Pick Your Time Slot</div>
                    <div class="opacity-75 small">Zero phone queues or waiting</div>
                </div>
            </div>
            <div class="hero-feature-item">
                <div class="hero-feature-icon"><i class="fas fa-notes-medical text-warning"></i></div>
                <div>
                    <div class="fw-bold">3. Manage Your Visits</div>
                    <div class="opacity-75 small">Track confirmations &amp; history anytime</div>
                </div>
            </div>
        </div>
    </div>

    <div class="login-form-pane py-4">
        <div class="login-card" style="max-width: 600px;">
            <div class="text-center mb-4">
                <h2 class="fw-bold mb-1" style="font-size: 1.5rem; letter-spacing: -0.02em;">Create Patient Account</h2>
                <p class="text-muted small mb-0">Fill in your details to access the Patient Portal</p>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger d-flex align-items-center gap-2 py-2 small" role="alert">
                    <i class="fas fa-exclamation-circle"></i>
                    <span><?php echo e($error); ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" action="" class="needs-validation" novalidate>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="first_name" class="form-label">First Name *</label>
                        <input type="text" class="form-control" id="first_name" name="first_name" placeholder="First name" value="<?php echo e($_POST['first_name'] ?? ''); ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label for="last_name" class="form-label">Last Name *</label>
                        <input type="text" class="form-control" id="last_name" name="last_name" placeholder="Last name" value="<?php echo e($_POST['last_name'] ?? ''); ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label for="date_of_birth" class="form-label">Date of Birth *</label>
                        <input type="date" class="form-control" id="date_of_birth" name="date_of_birth" max="<?php echo date('Y-m-d'); ?>" value="<?php echo e($_POST['date_of_birth'] ?? ''); ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label for="gender" class="form-label">Gender *</label>
                        <select class="form-select" id="gender" name="gender" required>
                            <option value="">Select gender</option>
                            <option value="Male" <?php echo ($_POST['gender'] ?? '') === 'Male' ? 'selected' : ''; ?>>Male</option>
                            <option value="Female" <?php echo ($_POST['gender'] ?? '') === 'Female' ? 'selected' : ''; ?>>Female</option>
                            <option value="Other" <?php echo ($_POST['gender'] ?? '') === 'Other' ? 'selected' : ''; ?>>Other</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label for="contact_number" class="form-label">Phone Number *</label>
                        <input type="tel" class="form-control" id="contact_number" name="contact_number" placeholder="077..." value="<?php echo e($_POST['contact_number'] ?? ''); ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label for="email" class="form-label">Email Address</label>
                        <input type="email" class="form-control" id="email" name="email" placeholder="you@example.com" value="<?php echo e($_POST['email'] ?? ''); ?>">
                    </div>
                    <div class="col-12">
                        <label for="address" class="form-label">Address</label>
                        <input type="text" class="form-control" id="address" name="address" value="<?php echo e($_POST['address'] ?? ''); ?>" placeholder="Street, City">
                    </div>

                    <div class="col-12 pt-2 border-top">
                        <span class="badge badge-soft-teal text-uppercase">Account Credentials</span>
                    </div>

                    <div class="col-12">
                        <label for="username" class="form-label">Username *</label>
                        <input type="text" class="form-control" id="username" name="username" placeholder="Choose a username" value="<?php echo e($_POST['username'] ?? ''); ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label for="password" class="form-label">Password *</label>
                        <input type="password" class="form-control" id="password" name="password" minlength="6" placeholder="Min. 6 characters" required>
                    </div>
                    <div class="col-md-6">
                        <label for="confirm_password" class="form-label">Confirm Password *</label>
                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" minlength="6" placeholder="Repeat password" required>
                    </div>
                </div>

                <button type="submit" class="btn btn-auth-primary w-100 mt-4">
                    <i class="fas fa-user-check me-2"></i>Create Account &amp; Enter Portal
                </button>
            </form>

            <div class="mt-4 pt-3 border-top text-center small text-muted">
                Already have an account?
                <a href="<?php echo url('login.php'); ?>" class="fw-bold text-decoration-none" style="color: var(--hms-primary);">Sign in here</a>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
