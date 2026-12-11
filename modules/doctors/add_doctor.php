<?php
require_once '../../includes/auth_check.php';
require_role(['admin', 'receptionist']);
require_once '../../config/database.php';

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $specialization = trim($_POST['specialization'] ?? '');
    $contact_number = trim($_POST['contact_number'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $availability = $_POST['availability'] ?? 'Available';

    $username = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $first_name) . '.' . preg_replace('/[^a-zA-Z0-9]/', '', $last_name));
    $original_username = $username;
    $counter = 1;
    $check_stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ?");
    while (true) {
        $check_stmt->execute([$username]);
        if ((int)$check_stmt->fetchColumn() === 0) break;
        $username = $original_username . $counter++;
    }

    $password = password_hash('doctor123', PASSWORD_DEFAULT);

    try {
        $pdo->beginTransaction();
        $user_stmt = $pdo->prepare("INSERT INTO users (username, password, role, created_by) VALUES (?, ?, 'doctor', ?)");
        $user_stmt->execute([$username, $password, $_SESSION['user_id']]);
        $user_id = $pdo->lastInsertId();

        $stmt = $pdo->prepare("INSERT INTO doctors (user_id, first_name, last_name, specialization, contact_number, email, availability) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$user_id, $first_name, $last_name, $specialization, $contact_number, $email, $availability]);
        $pdo->commit();

        $_SESSION['success'] = "Doctor added successfully. Login: $username / doctor123";
        header("Location: view_doctors.php");
        exit();
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = "Failed to add doctor: " . $e->getMessage();
    }
}

$page_title = 'Add Doctor';
include '../../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Add New Doctor</h1>
        <p class="page-subtitle">Creates a doctor profile and an associated login account.</p>
    </div>
    <a href="view_doctors.php" class="btn btn-light"><i class="fas fa-arrow-left me-1"></i>Back to Doctors</a>
</div>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title"><i class="fas fa-user-md text-primary me-2"></i>Doctor Profile</h5>
            </div>
            <div class="card-body">
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo e($error); ?></div>
                <?php endif; ?>

                <form method="POST" action="" class="needs-validation" novalidate>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="first_name" class="form-label">First Name *</label>
                            <input type="text" class="form-control" id="first_name" name="first_name" required>
                        </div>
                        <div class="col-md-6">
                            <label for="last_name" class="form-label">Last Name *</label>
                            <input type="text" class="form-control" id="last_name" name="last_name" required>
                        </div>
                        <div class="col-md-6">
                            <label for="specialization" class="form-label">Specialization *</label>
                            <input type="text" class="form-control" id="specialization" name="specialization" placeholder="e.g. Cardiology, Pediatrics" required>
                        </div>
                        <div class="col-md-6">
                            <label for="availability" class="form-label">Availability *</label>
                            <select class="form-select" id="availability" name="availability" required>
                                <option value="Available">Available</option>
                                <option value="Not Available">Not Available</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="contact_number" class="form-label">Contact Number *</label>
                            <input type="tel" class="form-control" id="contact_number" name="contact_number" required>
                        </div>
                        <div class="col-md-6">
                            <label for="email" class="form-label">Email Address</label>
                            <input type="email" class="form-control" id="email" name="email">
                        </div>
                    </div>
                    <div class="mt-4 d-flex gap-2">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>Save Doctor</button>
                        <a href="view_doctors.php" class="btn btn-light">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>
