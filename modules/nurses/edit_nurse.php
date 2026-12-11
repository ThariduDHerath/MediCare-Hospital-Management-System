<?php
require_once '../../includes/auth_check.php';
require_role(['admin', 'receptionist']);
require_once '../../config/database.php';

if (!isset($_GET['id'])) {
    header("Location: view_nurses.php");
    exit();
}

$id = (int)$_GET['id'];
$stmt = $pdo->prepare("SELECT * FROM nurses WHERE nurse_id = ?");
$stmt->execute([$id]);
$nurse = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$nurse) {
    header("Location: view_nurses.php");
    exit();
}

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $department = trim($_POST['department'] ?? '');
    $contact_number = trim($_POST['contact_number'] ?? '');
    $email = trim($_POST['email'] ?? '');

    $stmt = $pdo->prepare("UPDATE nurses SET first_name = ?, last_name = ?, department = ?, contact_number = ?, email = ? WHERE nurse_id = ?");
    if ($stmt->execute([$first_name, $last_name, $department, $contact_number, $email, $id])) {
        $_SESSION['success'] = "Nurse updated successfully.";
        header("Location: view_nurses.php");
        exit();
    } else {
        $error = "Failed to update nurse.";
    }
}

$page_title = 'Edit Nurse';
include '../../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Edit Nurse</h1>
        <p class="page-subtitle">Updating profile for <?php echo e($nurse['first_name'] . ' ' . $nurse['last_name']); ?>.</p>
    </div>
    <a href="view_nurses.php" class="btn btn-light"><i class="fas fa-arrow-left me-1"></i>Back to Nurses</a>
</div>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title"><i class="fas fa-user-edit text-primary me-2"></i>Nurse Profile</h5>
            </div>
            <div class="card-body">
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo e($error); ?></div>
                <?php endif; ?>

                <form method="POST" action="" class="needs-validation" novalidate>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="first_name" class="form-label">First Name *</label>
                            <input type="text" class="form-control" id="first_name" name="first_name" value="<?php echo e($nurse['first_name']); ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="last_name" class="form-label">Last Name *</label>
                            <input type="text" class="form-control" id="last_name" name="last_name" value="<?php echo e($nurse['last_name']); ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="department" class="form-label">Department *</label>
                            <input type="text" class="form-control" id="department" name="department" value="<?php echo e($nurse['department']); ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="contact_number" class="form-label">Contact Number *</label>
                            <input type="tel" class="form-control" id="contact_number" name="contact_number" value="<?php echo e($nurse['contact_number']); ?>" required>
                        </div>
                        <div class="col-12">
                            <label for="email" class="form-label">Email Address</label>
                            <input type="email" class="form-control" id="email" name="email" value="<?php echo e($nurse['email']); ?>">
                        </div>
                    </div>
                    <div class="mt-4 d-flex gap-2">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>Update Nurse</button>
                        <a href="view_nurses.php" class="btn btn-light">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>
