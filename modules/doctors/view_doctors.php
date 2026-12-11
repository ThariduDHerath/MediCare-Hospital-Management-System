<?php
require_once '../../includes/auth_check.php';
require_role(['admin', 'receptionist']);
require_once '../../config/database.php';

if (isset($_GET['delete_id'])) {
    $id = (int)$_GET['delete_id'];

    $stmt = $pdo->prepare("SELECT user_id FROM doctors WHERE doctor_id = ?");
    $stmt->execute([$id]);
    $doctor = $stmt->fetch(PDO::FETCH_ASSOC);
    $user_id = $doctor['user_id'] ?? null;

    $appt_stmt = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE doctor_id = ?");
    $appt_stmt->execute([$id]);
    $appointment_count = (int)$appt_stmt->fetchColumn();

    if ($appointment_count > 0) {
        $_SESSION['error'] = "Cannot delete doctor. There are appointments associated with this doctor.";
    } else {
        $stmt = $pdo->prepare("DELETE FROM doctors WHERE doctor_id = ?");
        if ($stmt->execute([$id])) {
            if ($user_id) {
                $user_stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
                $user_stmt->execute([$user_id]);
            }
            $_SESSION['success'] = "Doctor deleted successfully.";
        } else {
            $_SESSION['error'] = "Failed to delete doctor.";
        }
    }
    header("Location: view_doctors.php");
    exit();
}

$search = trim($_GET['search'] ?? '');
$params = [];
$where = '';
if ($search !== '') {
    $where = "WHERE first_name LIKE ? OR last_name LIKE ? OR specialization LIKE ? OR email LIKE ?";
    $term = "%$search%";
    $params = [$term, $term, $term, $term];
}

$stmt = $pdo->prepare("SELECT * FROM doctors $where ORDER BY doctor_id DESC");
$stmt->execute($params);
$doctors = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = 'Doctors';
include '../../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Doctors Directory</h1>
        <p class="page-subtitle">Manage medical specialists, availability, and contact information.</p>
    </div>
    <a href="add_doctor.php" class="btn btn-primary">
        <i class="fas fa-user-md me-1"></i>Add New Doctor
    </a>
</div>

<div class="card mb-4">
    <div class="card-body py-3">
        <form method="GET" class="row g-2 align-items-center">
            <div class="col-md-9">
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0 text-muted"><i class="fas fa-search"></i></span>
                    <input type="text" class="form-control border-start-0 ps-0" name="search"
                           placeholder="Search by doctor name, specialization, or email..." value="<?php echo e($search); ?>">
                </div>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-grow-1">Search</button>
                <a href="view_doctors.php" class="btn btn-light">Reset</a>
            </div>
        </form>
    </div>
</div>

<?php if (isset($_SESSION['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <i class="fas fa-check-circle me-2"></i><?php echo e($_SESSION['success']); unset($_SESSION['success']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>
<?php if (isset($_SESSION['error'])): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <i class="fas fa-exclamation-circle me-2"></i><?php echo e($_SESSION['error']); unset($_SESSION['error']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="card-title">Medical Staff — Doctors</h5>
        <span class="badge badge-soft-teal"><?php echo count($doctors); ?> doctors</span>
    </div>
    <div class="card-body p-0">
        <?php if (count($doctors) > 0): ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Doctor</th>
                            <th>Specialization</th>
                            <th>Contact</th>
                            <th>Availability</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($doctors as $doc): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="hms-avatar hms-avatar-sm"><?php echo strtoupper(substr($doc['first_name'], 0, 1) . substr($doc['last_name'], 0, 1)); ?></span>
                                        <div>
                                            <div class="fw-semibold">Dr. <?php echo e($doc['first_name'] . ' ' . $doc['last_name']); ?></div>
                                            <small class="text-muted">ID #<?php echo (int)$doc['doctor_id']; ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td><span class="badge badge-soft-indigo"><?php echo e($doc['specialization']); ?></span></td>
                                <td>
                                    <div><i class="fas fa-phone-alt text-muted me-1 small"></i><?php echo e($doc['contact_number']); ?></div>
                                    <?php if (!empty($doc['email'])): ?>
                                        <small class="text-muted"><i class="fas fa-envelope me-1"></i><?php echo e($doc['email']); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge <?php echo $doc['availability'] === 'Available' ? 'badge-soft-emerald' : 'badge-soft-rose'; ?>">
                                        <?php echo e($doc['availability']); ?>
                                    </span>
                                </td>
                                <td class="text-end">
                                    <a href="edit_doctor.php?id=<?php echo (int)$doc['doctor_id']; ?>" class="btn btn-sm btn-outline-primary" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="view_doctors.php?delete_id=<?php echo (int)$doc['doctor_id']; ?>"
                                       class="btn btn-sm btn-outline-danger" title="Delete"
                                       onclick="return confirm('Delete this doctor?');">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="text-center py-5">
                <i class="fas fa-user-md fa-2x text-muted opacity-50 mb-2"></i>
                <p class="text-muted mb-2">No doctors found.</p>
                <a href="add_doctor.php" class="btn btn-sm btn-primary">Add First Doctor</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>
