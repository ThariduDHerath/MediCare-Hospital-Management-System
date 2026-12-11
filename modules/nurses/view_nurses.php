<?php
require_once '../../includes/auth_check.php';
require_role(['admin', 'receptionist']);
require_once '../../config/database.php';

if (isset($_GET['delete_id'])) {
    $id = (int)$_GET['delete_id'];

    $stmt = $pdo->prepare("SELECT user_id FROM nurses WHERE nurse_id = ?");
    $stmt->execute([$id]);
    $nurse = $stmt->fetch(PDO::FETCH_ASSOC);
    $user_id = $nurse['user_id'] ?? null;

    $stmt = $pdo->prepare("DELETE FROM nurses WHERE nurse_id = ?");
    if ($stmt->execute([$id])) {
        if ($user_id) {
            $user_stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            $user_stmt->execute([$user_id]);
        }
        $_SESSION['success'] = "Nurse deleted successfully.";
    } else {
        $_SESSION['error'] = "Failed to delete nurse.";
    }
    header("Location: view_nurses.php");
    exit();
}

$search = trim($_GET['search'] ?? '');
$params = [];
$where = '';
if ($search !== '') {
    $where = "WHERE first_name LIKE ? OR last_name LIKE ? OR department LIKE ? OR email LIKE ?";
    $term = "%$search%";
    $params = [$term, $term, $term, $term];
}

$stmt = $pdo->prepare("SELECT * FROM nurses $where ORDER BY nurse_id DESC");
$stmt->execute($params);
$nurses = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = 'Nurses';
include '../../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Nurses Directory</h1>
        <p class="page-subtitle">Manage nursing staff, departments, and contact details.</p>
    </div>
    <a href="add_nurse.php" class="btn btn-primary">
        <i class="fas fa-user-nurse me-1"></i>Add New Nurse
    </a>
</div>

<div class="card mb-4">
    <div class="card-body py-3">
        <form method="GET" class="row g-2 align-items-center">
            <div class="col-md-9">
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0 text-muted"><i class="fas fa-search"></i></span>
                    <input type="text" class="form-control border-start-0 ps-0" name="search"
                           placeholder="Search by nurse name, department, or email..." value="<?php echo e($search); ?>">
                </div>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-grow-1">Search</button>
                <a href="view_nurses.php" class="btn btn-light">Reset</a>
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
        <h5 class="card-title">Nursing Staff</h5>
        <span class="badge badge-soft-teal"><?php echo count($nurses); ?> nurses</span>
    </div>
    <div class="card-body p-0">
        <?php if (count($nurses) > 0): ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Nurse</th>
                            <th>Department</th>
                            <th>Contact</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($nurses as $nurse): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="hms-avatar hms-avatar-sm"><?php echo strtoupper(substr($nurse['first_name'], 0, 1) . substr($nurse['last_name'], 0, 1)); ?></span>
                                        <div>
                                            <div class="fw-semibold"><?php echo e($nurse['first_name'] . ' ' . $nurse['last_name']); ?></div>
                                            <small class="text-muted">ID #<?php echo (int)$nurse['nurse_id']; ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td><span class="badge badge-soft-sky"><?php echo e($nurse['department']); ?></span></td>
                                <td>
                                    <div><i class="fas fa-phone-alt text-muted me-1 small"></i><?php echo e($nurse['contact_number']); ?></div>
                                    <?php if (!empty($nurse['email'])): ?>
                                        <small class="text-muted"><i class="fas fa-envelope me-1"></i><?php echo e($nurse['email']); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <a href="edit_nurse.php?id=<?php echo (int)$nurse['nurse_id']; ?>" class="btn btn-sm btn-outline-primary" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="view_nurses.php?delete_id=<?php echo (int)$nurse['nurse_id']; ?>"
                                       class="btn btn-sm btn-outline-danger" title="Delete"
                                       onclick="return confirm('Delete this nurse?');">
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
                <i class="fas fa-user-nurse fa-2x text-muted opacity-50 mb-2"></i>
                <p class="text-muted mb-2">No nurses found.</p>
                <a href="add_nurse.php" class="btn btn-sm btn-primary">Add First Nurse</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>
