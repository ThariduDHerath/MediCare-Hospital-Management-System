<?php
require_once '../../includes/auth_check.php';
require_role(['admin', 'receptionist']);
require_once '../../config/database.php';

if (isset($_GET['delete_id'])) {
    $id = (int)$_GET['delete_id'];

    $stmt = $pdo->prepare("SELECT user_id FROM receptionists WHERE receptionist_id = ?");
    $stmt->execute([$id]);
    $receptionist = $stmt->fetch(PDO::FETCH_ASSOC);
    $user_id = $receptionist['user_id'] ?? null;

    $appointment_count = 0;
    if ($user_id) {
        $appt_stmt = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE created_by = ?");
        $appt_stmt->execute([$user_id]);
        $appointment_count = (int)$appt_stmt->fetchColumn();
    }

    if ($appointment_count > 0) {
        $_SESSION['error'] = "Cannot delete receptionist. There are appointments created by this receptionist.";
    } else {
        $stmt = $pdo->prepare("DELETE FROM receptionists WHERE receptionist_id = ?");
        if ($stmt->execute([$id])) {
            if ($user_id) {
                $user_stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
                $user_stmt->execute([$user_id]);
            }
            $_SESSION['success'] = "Receptionist deleted successfully.";
        } else {
            $_SESSION['error'] = "Failed to delete receptionist.";
        }
    }
    header("Location: view_receptionists.php");
    exit();
}

$search = trim($_GET['search'] ?? '');
$params = [];
$where = '';
if ($search !== '') {
    $where = "WHERE first_name LIKE ? OR last_name LIKE ? OR contact_number LIKE ? OR email LIKE ?";
    $term = "%$search%";
    $params = [$term, $term, $term, $term];
}

$stmt = $pdo->prepare("SELECT * FROM receptionists $where ORDER BY receptionist_id DESC");
$stmt->execute($params);
$receptionists = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = 'Receptionists';
include '../../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Receptionists Directory</h1>
        <p class="page-subtitle">Manage front-desk staff and appointment coordinators.</p>
    </div>
    <a href="add_receptionist.php" class="btn btn-primary">
        <i class="fas fa-headset me-1"></i>Add New Receptionist
    </a>
</div>

<div class="card mb-4">
    <div class="card-body py-3">
        <form method="GET" class="row g-2 align-items-center">
            <div class="col-md-9">
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0 text-muted"><i class="fas fa-search"></i></span>
                    <input type="text" class="form-control border-start-0 ps-0" name="search"
                           placeholder="Search by receptionist name, phone, or email..." value="<?php echo e($search); ?>">
                </div>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-grow-1">Search</button>
                <a href="view_receptionists.php" class="btn btn-light">Reset</a>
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
        <h5 class="card-title">Front Desk Staff</h5>
        <span class="badge badge-soft-teal"><?php echo count($receptionists); ?> receptionists</span>
    </div>
    <div class="card-body p-0">
        <?php if (count($receptionists) > 0): ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Receptionist</th>
                            <th>Contact</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($receptionists as $rec): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="hms-avatar hms-avatar-sm"><?php echo strtoupper(substr($rec['first_name'], 0, 1) . substr($rec['last_name'], 0, 1)); ?></span>
                                        <div>
                                            <div class="fw-semibold"><?php echo e($rec['first_name'] . ' ' . $rec['last_name']); ?></div>
                                            <small class="text-muted">ID #<?php echo (int)$rec['receptionist_id']; ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div><i class="fas fa-phone-alt text-muted me-1 small"></i><?php echo e($rec['contact_number']); ?></div>
                                    <?php if (!empty($rec['email'])): ?>
                                        <small class="text-muted"><i class="fas fa-envelope me-1"></i><?php echo e($rec['email']); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <a href="edit_receptionist.php?id=<?php echo (int)$rec['receptionist_id']; ?>" class="btn btn-sm btn-outline-primary" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="view_receptionists.php?delete_id=<?php echo (int)$rec['receptionist_id']; ?>"
                                       class="btn btn-sm btn-outline-danger" title="Delete"
                                       onclick="return confirm('Delete this receptionist?');">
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
                <i class="fas fa-headset fa-2x text-muted opacity-50 mb-2"></i>
                <p class="text-muted mb-2">No receptionists found.</p>
                <a href="add_receptionist.php" class="btn btn-sm btn-primary">Add First Receptionist</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>
