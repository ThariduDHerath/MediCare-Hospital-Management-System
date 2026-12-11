<?php
require_once '../../includes/auth_check.php';
require_once '../../config/database.php';

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $date_of_birth = $_POST['date_of_birth'] ?? '';
    $gender = $_POST['gender'] ?? '';
    $contact_number = trim($_POST['contact_number'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $address = trim($_POST['address'] ?? '');

    $stmt = $pdo->prepare("INSERT INTO patients (first_name, last_name, date_of_birth, gender, contact_number, email, address) VALUES (?, ?, ?, ?, ?, ?, ?)");
    if ($stmt->execute([$first_name, $last_name, $date_of_birth, $gender, $contact_number, $email, $address])) {
        $_SESSION['success'] = "Patient registered successfully.";
        header("Location: view_patients.php");
        exit();
    } else {
        $error = "Failed to register patient.";
    }
}

$page_title = 'Add New Patient';
include '../../includes/header.php';
?>

<div class="page-header">
    <div class="d-flex align-items-center gap-2">
        <a href="view_patients.php" class="btn btn-light btn-sm"><i class="fas fa-arrow-left"></i></a>
        <div>
            <h1 class="page-title">Add New Patient</h1>
            <p class="page-subtitle">Enter personal demographics and contact details.</p>
        </div>
    </div>
</div>

<?php if ($error): ?>
    <div class="alert alert-danger"><?php echo e($error); ?></div>
<?php endif; ?>

<form method="POST" action="" class="needs-validation" novalidate>
    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card h-100 mb-0">
                <div class="card-header">
                    <h5 class="card-title">Personal Information</h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="first_name" class="form-label">First Name *</label>
                            <input type="text" class="form-control" id="first_name" name="first_name" placeholder="Enter first name" required>
                        </div>
                        <div class="col-md-6">
                            <label for="last_name" class="form-label">Last Name *</label>
                            <input type="text" class="form-control" id="last_name" name="last_name" placeholder="Enter last name" required>
                        </div>
                        <div class="col-md-6">
                            <label for="gender" class="form-label">Gender *</label>
                            <select class="form-select" id="gender" name="gender" required>
                                <option value="">Select gender</option>
                                <option value="Male">Male</option>
                                <option value="Female">Female</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="date_of_birth" class="form-label">Date of Birth *</label>
                            <input type="date" class="form-control" id="date_of_birth" name="date_of_birth" max="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card h-100 mb-0">
                <div class="card-header">
                    <h5 class="card-title">Contact & Address Details</h5>
                </div>
                <div class="card-body d-flex flex-column justify-content-between">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="contact_number" class="form-label">Phone Number *</label>
                            <input type="tel" class="form-control" id="contact_number" name="contact_number" placeholder="Enter phone number" required>
                        </div>
                        <div class="col-md-6">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" class="form-control" id="email" name="email" placeholder="Enter email">
                        </div>
                        <div class="col-12">
                            <label for="address" class="form-label">Address</label>
                            <textarea class="form-control" id="address" name="address" rows="3" placeholder="Enter full residential address"></textarea>
                        </div>
                    </div>
                    <div class="mt-4 d-flex justify-content-end gap-2">
                        <a href="view_patients.php" class="btn btn-light">Cancel</a>
                        <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>Save Patient</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

<?php include '../../includes/footer.php'; ?>
