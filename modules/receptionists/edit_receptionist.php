<?php
require_once '../../includes/auth_check.php';
require_role(['admin', 'receptionist']);
require_once '../../config/database.php';

if (!isset($_GET['id'])) {
    header("Location: view_receptionists.php");
    exit();
}

$id = (int)$_GET['id'];
$stmt = $pdo->prepare("SELECT * FROM receptionists WHERE receptionist_id = ?");
$stmt->execute([$id]);
$receptionist = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$receptionist) {
    header("Location: view_receptionists.php");
    exit();
}

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $contact_number = trim($_POST['contact_number'] ?? '');
    $email = trim($_POST['email'] ?? '');

    $stmt = $pdo->prepare("UPDATE receptionists SET first_name = ?, last_name = ?, contact_number = ?, email = ? WHERE receptionist_id = ?");
    if ($stmt->execute([$first_name, $last_name, $contact_number, $email, $id])) {
        $_SESSION['success'] = "Receptionist updated successfully.";
        header("Location: view_receptionists.php");
        exit();
    } else {
        $error = "Failed to update receptionist.";
    }
}

$page_title = 'Edit Receptionist';
include '../../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Edit Receptionist</h1>
        <p class="page-subtitle">Updating profile for <?php echo e($receptionist['first_name'] . ' ' . $receptionist['last_name']); ?>.</p>
    </div>
    <a href="view_receptionists.php" class="btn btn-light"><i class="fas fa-arrow-left me-1"></i>Back to Receptionists</a>
</div>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title"><i class="fas fa-user-edit text-primary me-2"></i>Receptionist Profile</h5>
            </div>
            <div class="card-body">
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo e($error); ?></div>
                <?php endif; ?>

                <form method="POST" action="" class="needs-validation" novalidate>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="first_name" class="form-label">First Name *</label>
                            <input type="text" class="form-control" id="first_name" name="first_name" value="<?php echo e($receptionist['first_name']); ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="last_name" class="form-label">Last Name *</label>
                            <input type="text" class="form-control" id="last_name" name="last_name" value="<?php echo e($receptionist['last_name']); ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="contact_number" class="form-label">Contact Number *</label>
                            <input type="tel" class="form-control" id="contact_number" name="contact_number" value="<?php echo e($receptionist['contact_number']); ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="email" class="form-label">Email Address</label>
                            <input type="email" class="form-control" id="email" name="email" value="<?php echo e($receptionist['email']); ?>">
                        </div>
                    </div>
                    <div class="mt-4 d-flex gap-2">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>Update Receptionist</button>
                        <a href="view_receptionists.php" class="btn btn-light">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>
