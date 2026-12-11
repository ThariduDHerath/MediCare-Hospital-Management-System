<?php
require_once '../../includes/auth_check.php';
require_role(['admin']);
require_once '../../config/database.php';

$page_title = 'System Settings';
$db_version = $pdo->query("SELECT VERSION()")->fetchColumn();

$password_msg = null;
$password_err = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current = $_POST['current_password'] ?? '';
    $new_pass = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $hash = $stmt->fetchColumn();

    if (!$hash || !password_verify($current, $hash)) {
        $password_err = "Current password is incorrect.";
    } elseif (strlen($new_pass) < 6) {
        $password_err = "New password must be at least 6 characters.";
    } elseif ($new_pass !== $confirm) {
        $password_err = "New passwords do not match.";
    } else {
        $upd = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
        $upd->execute([password_hash($new_pass, PASSWORD_DEFAULT), $_SESSION['user_id']]);
        $password_msg = "Your password has been updated successfully.";
    }
}

include '../../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">System Settings</h1>
        <p class="page-subtitle">Environment diagnostics and administrator security controls.</p>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title"><i class="fas fa-server text-primary me-2"></i>System Environment</h5>
            </div>
            <div class="card-body">
                <ul class="list-group list-group-flush">
                    <li class="list-group-item d-flex justify-content-between px-0">
                        <span class="text-muted">Application</span>
                        <span class="fw-semibold">MediCare HMS v2.0</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between px-0">
                        <span class="text-muted">Database Status</span>
                        <span class="badge badge-soft-emerald">Connected (hospital_db)</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between px-0">
                        <span class="text-muted">Database Engine</span>
                        <span class="fw-semibold"><?php echo e($db_version); ?></span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between px-0">
                        <span class="text-muted">PHP Version</span>
                        <span class="fw-semibold"><?php echo e(PHP_VERSION); ?></span>
                    </li>
                </ul>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title"><i class="fas fa-key text-primary me-2"></i>Change Admin Password</h5>
            </div>
            <div class="card-body">
                <?php if ($password_msg): ?>
                    <div class="alert alert-success"><?php echo e($password_msg); ?></div>
                <?php endif; ?>
                <?php if ($password_err): ?>
                    <div class="alert alert-danger"><?php echo e($password_err); ?></div>
                <?php endif; ?>

                <form method="POST" action="">
                    <input type="hidden" name="change_password" value="1">
                    <div class="mb-3">
                        <label class="form-label">Current Password</label>
                        <input type="password" name="current_password" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">New Password</label>
                        <input type="password" name="new_password" class="form-control" minlength="6" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Confirm New Password</label>
                        <input type="password" name="confirm_password" class="form-control" minlength="6" required>
                    </div>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-1"></i>Update Password
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>
