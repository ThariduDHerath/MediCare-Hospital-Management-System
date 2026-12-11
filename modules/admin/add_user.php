<?php
require_once '../../includes/auth_check.php';
require_role(['admin']);
require_once '../../config/database.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $role = $_POST['role'] ?? '';
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $contact_number = trim($_POST['contact_number'] ?? '');

    if ($username === '' || $password === '' || $role === '') {
        $error = "Username, password, and role are required.";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters long.";
    } else {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->execute([$username]);

        if ($stmt->rowCount() > 0) {
            $error = "Username already exists. Please choose a different username.";
        } else {
            try {
                $pdo->beginTransaction();

                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $user_stmt = $pdo->prepare("INSERT INTO users (username, password, role, created_by) VALUES (?, ?, ?, ?)");
                $user_stmt->execute([$username, $hashed_password, $role, $_SESSION['user_id']]);
                $user_id = $pdo->lastInsertId();

                switch ($role) {
                    case 'doctor':
                        $specialization = trim($_POST['specialization'] ?? '');
                        $availability = $_POST['availability'] ?? 'Available';
                        $profile_stmt = $pdo->prepare("INSERT INTO doctors (user_id, first_name, last_name, specialization, contact_number, email, availability) VALUES (?, ?, ?, ?, ?, ?, ?)");
                        $profile_stmt->execute([$user_id, $first_name, $last_name, $specialization, $contact_number, $email, $availability]);
                        break;
                    case 'nurse':
                        $department = trim($_POST['department'] ?? '');
                        $profile_stmt = $pdo->prepare("INSERT INTO nurses (user_id, first_name, last_name, department, contact_number, email) VALUES (?, ?, ?, ?, ?, ?)");
                        $profile_stmt->execute([$user_id, $first_name, $last_name, $department, $contact_number, $email]);
                        break;
                    case 'receptionist':
                        $profile_stmt = $pdo->prepare("INSERT INTO receptionists (user_id, first_name, last_name, contact_number, email) VALUES (?, ?, ?, ?, ?)");
                        $profile_stmt->execute([$user_id, $first_name, $last_name, $contact_number, $email]);
                        break;
                }

                $pdo->commit();
                $success = "User '$username' created successfully with role: " . ucfirst($role) . ".";
                $_POST = [];
            } catch (Exception $e) {
                $pdo->rollBack();
                $error = "Failed to create user: " . $e->getMessage();
            }
        }
    }
}

$page_title = 'Add User';
include '../../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Create New User</h1>
        <p class="page-subtitle">Provision a system login and linked staff profile.</p>
    </div>
    <a href="manage_users.php" class="btn btn-light"><i class="fas fa-arrow-left me-1"></i>Back to Users</a>
</div>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title"><i class="fas fa-user-shield text-primary me-2"></i>Account & Profile Details</h5>
            </div>
            <div class="card-body">
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo e($error); ?></div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo e($success); ?></div>
                <?php endif; ?>

                <form method="POST" action="" class="needs-validation" novalidate>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="username" class="form-label">Username *</label>
                            <input type="text" class="form-control" id="username" name="username" value="<?php echo e($_POST['username'] ?? ''); ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="role" class="form-label">Role *</label>
                            <select class="form-select" id="role" name="role" required onchange="toggleRoleFields()">
                                <option value="">Select Role</option>
                                <option value="admin" <?php echo ($_POST['role'] ?? '') === 'admin' ? 'selected' : ''; ?>>Administrator</option>
                                <option value="doctor" <?php echo ($_POST['role'] ?? '') === 'doctor' ? 'selected' : ''; ?>>Doctor</option>
                                <option value="nurse" <?php echo ($_POST['role'] ?? '') === 'nurse' ? 'selected' : ''; ?>>Nurse</option>
                                <option value="receptionist" <?php echo ($_POST['role'] ?? '') === 'receptionist' ? 'selected' : ''; ?>>Receptionist</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="password" class="form-label">Password *</label>
                            <input type="password" class="form-control" id="password" name="password" minlength="6" required>
                        </div>
                        <div class="col-md-6">
                            <label for="confirm_password" class="form-label">Confirm Password *</label>
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" minlength="6" required>
                        </div>
                    </div>

                    <div id="staffFields" style="display: none;" class="mt-4 pt-3 border-top">
                        <h6 class="fw-bold mb-3 text-primary">Staff Profile Information</h6>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="first_name" class="form-label">First Name</label>
                                <input type="text" class="form-control" id="first_name" name="first_name" value="<?php echo e($_POST['first_name'] ?? ''); ?>">
                            </div>
                            <div class="col-md-6">
                                <label for="last_name" class="form-label">Last Name</label>
                                <input type="text" class="form-control" id="last_name" name="last_name" value="<?php echo e($_POST['last_name'] ?? ''); ?>">
                            </div>
                            <div class="col-md-6">
                                <label for="contact_number" class="form-label">Contact Number</label>
                                <input type="tel" class="form-control" id="contact_number" name="contact_number" value="<?php echo e($_POST['contact_number'] ?? ''); ?>">
                            </div>
                            <div class="col-md-6">
                                <label for="email" class="form-label">Email Address</label>
                                <input type="email" class="form-control" id="email" name="email" value="<?php echo e($_POST['email'] ?? ''); ?>">
                            </div>

                            <div class="col-md-6 role-specific role-doctor" style="display: none;">
                                <label for="specialization" class="form-label">Specialization</label>
                                <input type="text" class="form-control" id="specialization" name="specialization" value="<?php echo e($_POST['specialization'] ?? ''); ?>">
                            </div>
                            <div class="col-md-6 role-specific role-doctor" style="display: none;">
                                <label for="availability" class="form-label">Availability</label>
                                <select class="form-select" id="availability" name="availability">
                                    <option value="Available">Available</option>
                                    <option value="Not Available">Not Available</option>
                                </select>
                            </div>

                            <div class="col-md-6 role-specific role-nurse" style="display: none;">
                                <label for="department" class="form-label">Department</label>
                                <input type="text" class="form-control" id="department" name="department" value="<?php echo e($_POST['department'] ?? ''); ?>">
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 d-flex gap-2">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-user-plus me-1"></i>Create User</button>
                        <a href="manage_users.php" class="btn btn-light">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function toggleRoleFields() {
    var role = document.getElementById('role').value;
    var staffFields = document.getElementById('staffFields');
    var specifics = document.querySelectorAll('.role-specific');

    specifics.forEach(function (el) { el.style.display = 'none'; });

    if (role === 'doctor' || role === 'nurse' || role === 'receptionist') {
        staffFields.style.display = 'block';
        document.querySelectorAll('.role-' + role).forEach(function (el) {
            el.style.display = 'block';
        });
    } else {
        staffFields.style.display = 'none';
    }
}
document.addEventListener('DOMContentLoaded', toggleRoleFields);
</script>

<?php include '../../includes/footer.php'; ?>
