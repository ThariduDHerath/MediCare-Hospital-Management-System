<?php
require_once '../../includes/auth_check.php';
require_once '../../config/database.php';

if (isset($_GET['delete_id'])) {
    $id = (int)$_GET['delete_id'];
    $stmt = $pdo->prepare("DELETE FROM patients WHERE patient_id = ?");
    if ($stmt->execute([$id])) {
        $_SESSION['success'] = "Patient deleted successfully.";
    } else {
        $_SESSION['error'] = "Failed to delete patient.";
    }
    header("Location: view_patients.php");
    exit();
}

$search = trim($_GET['search'] ?? '');
$gender_filter = trim($_GET['gender'] ?? '');
$conditions = [];
$params = [];

if ($search !== '') {
    $conditions[] = "(first_name LIKE ? OR last_name LIKE ? OR contact_number LIKE ? OR email LIKE ?)";
    $term = "%$search%";
    array_push($params, $term, $term, $term, $term);
}
if ($gender_filter !== '') {
    $conditions[] = "gender = ?";
    $params[] = $gender_filter;
}

$where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
$stmt = $pdo->prepare("SELECT * FROM patients $where ORDER BY patient_id DESC");
$stmt->execute($params);
$patients = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = 'Patients';
include '../../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Patients Directory</h1>
        <p class="page-subtitle">Manage registered patients, contact details, and demographics.</p>
    </div>
    <a href="add_patient.php" class="btn btn-primary">
        <i class="fas fa-user-plus me-1"></i>Register Patient
    </a>
</div>

<div class="card mb-4">
    <div class="card-body py-3">
        <form method="GET" class="row g-2 align-items-center">
            <div class="col-md-6">
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0 text-muted"><i class="fas fa-search"></i></span>
                    <input type="text" class="form-control border-start-0 ps-0" name="search"
                           placeholder="Search by name, phone, or email..." value="<?php echo e($search); ?>">
                </div>
            </div>
            <div class="col-md-3">
                <select name="gender" class="form-select">
                    <option value="">All Genders</option>
                    <option value="Male" <?php echo $gender_filter === 'Male' ? 'selected' : ''; ?>>Male</option>
                    <option value="Female" <?php echo $gender_filter === 'Female' ? 'selected' : ''; ?>>Female</option>
                    <option value="Other" <?php echo $gender_filter === 'Other' ? 'selected' : ''; ?>>Other</option>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-grow-1">Filter</button>
                <a href="view_patients.php" class="btn btn-light">Reset</a>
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
        <h5 class="card-title">Registered Patients</h5>
        <span class="badge badge-soft-teal"><?php echo count($patients); ?> total</span>
    </div>
    <div class="card-body p-0">
        <?php if (count($patients) > 0): ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Patient</th>
                            <th>Age / DOB</th>
                            <th>Gender</th>
                            <th>Contact</th>
                            <th>Address</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($patients as $p): ?>
                            <?php
                            $dob = new DateTime($p['date_of_birth']);
                            $age = (new DateTime())->diff($dob)->y;
                            $gender_badge = match($p['gender']) {
                                'Male' => 'badge-soft-sky',
                                'Female' => 'badge-soft-rose',
                                default => 'badge-soft-indigo'
                            };
                            ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="hms-avatar hms-avatar-sm"><?php echo strtoupper(substr($p['first_name'], 0, 1) . substr($p['last_name'], 0, 1)); ?></span>
                                        <div>
                                            <div class="fw-semibold"><?php echo e($p['first_name'] . ' ' . $p['last_name']); ?></div>
                                            <small class="text-muted">ID #<?php echo (int)$p['patient_id']; ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="fw-medium"><?php echo $age; ?> yrs</div>
                                    <small class="text-muted"><?php echo date('M j, Y', strtotime($p['date_of_birth'])); ?></small>
                                </td>
                                <td><span class="badge <?php echo $gender_badge; ?>"><?php echo e($p['gender']); ?></span></td>
                                <td>
                                    <div><i class="fas fa-phone-alt text-muted me-1 small"></i><?php echo e($p['contact_number']); ?></div>
                                    <?php if (!empty($p['email'])): ?>
                                        <small class="text-muted"><i class="fas fa-envelope me-1"></i><?php echo e($p['email']); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td class="text-muted small" style="max-width: 220px;"><?php echo e($p['address'] ?: '—'); ?></td>
                                <td class="text-end">
                                    <a href="edit_patient.php?id=<?php echo (int)$p['patient_id']; ?>" class="btn btn-sm btn-outline-primary" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="view_patients.php?delete_id=<?php echo (int)$p['patient_id']; ?>"
                                       class="btn btn-sm btn-outline-danger" title="Delete"
                                       onclick="return confirm('Delete this patient record?');">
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
                <i class="fas fa-user-injured fa-2x text-muted opacity-50 mb-2"></i>
                <p class="text-muted mb-2">No patients found matching your criteria.</p>
                <a href="add_patient.php" class="btn btn-sm btn-primary">Register First Patient</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>
