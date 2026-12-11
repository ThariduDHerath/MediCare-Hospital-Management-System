<?php
require_once '../../includes/auth_check.php';
require_role(['admin']);
require_once '../../config/database.php';

if (isset($_GET['delete_id'])) {
    $user_id = (int)$_GET['delete_id'];

    if ($user_id === (int)$_SESSION['user_id']) {
        $_SESSION['error'] = "You cannot delete your own account.";
    } else {
        try {
            $pdo->beginTransaction();
            foreach (['doctors', 'nurses', 'receptionists'] as $table) {
                $delete_stmt = $pdo->prepare("DELETE FROM $table WHERE user_id = ?");
                $delete_stmt->execute([$user_id]);
            }
            $delete_user_stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            $delete_user_stmt->execute([$user_id]);
            $pdo->commit();
            $_SESSION['success'] = "User deleted successfully.";
        } catch (Exception $e) {
            $pdo->rollBack();
            $_SESSION['error'] = "Failed to delete user: " . $e->getMessage();
        }
    }

    header("Location: manage_users.php");
    exit();
}

$role_filter = $_GET['role'] ?? '';
$search = trim($_GET['search'] ?? '');
$conditions = [];
$params = [];

if ($role_filter !== '') {
    $conditions[] = "u.role = ?";
    $params[] = $role_filter;
}
if ($search !== '') {
    $conditions[] = "(u.username LIKE ? OR d.first_name LIKE ? OR d.last_name LIKE ? OR n.first_name LIKE ? OR r.first_name LIKE ? OR p.first_name LIKE ? OR p.last_name LIKE ?)";
    $term = "%$search%";
    array_push($params, $term, $term, $term, $term, $term, $term, $term);
}
$where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

$stmt = $pdo->prepare("
    SELECT u.*,
           d.first_name as doctor_first_name, d.last_name as doctor_last_name, d.specialization,
           n.first_name as nurse_first_name, n.last_name as nurse_last_name, n.department,
           r.first_name as receptionist_first_name, r.last_name as receptionist_last_name,
           p.first_name as patient_first_name, p.last_name as patient_last_name,
           creator.username as created_by_name
    FROM users u
    LEFT JOIN doctors d ON u.id = d.user_id
    LEFT JOIN nurses n ON u.id = n.user_id
    LEFT JOIN receptionists r ON u.id = r.user_id
    LEFT JOIN patients p ON u.id = p.user_id
    LEFT JOIN users creator ON u.created_by = creator.id
    $where
    ORDER BY u.created_at DESC
");
$stmt->execute($params);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = 'Manage Users';
include '../../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">User Management</h1>
        <p class="page-subtitle">Manage system accounts, role permissions, and staff logins.</p>
    </div>
    <a href="add_user.php" class="btn btn-primary">
        <i class="fas fa-user-plus me-1"></i>Add New User
    </a>
</div>

<div class="card mb-4">
    <div class="card-body py-3">
        <form method="GET" class="row g-2 align-items-center">
            <div class="col-md-5">
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0 text-muted"><i class="fas fa-search"></i></span>
                    <input type="text" class="form-control border-start-0 ps-0" name="search"
                           placeholder="Search username or staff name..." value="<?php echo e($search); ?>">
                </div>
            </div>
            <div class="col-md-4">
                <select name="role" class="form-select">
                    <option value="">All Roles</option>
                    <?php foreach (['admin', 'doctor', 'nurse', 'receptionist', 'patient'] as $r): ?>
                        <option value="<?php echo $r; ?>" <?php echo $role_filter === $r ? 'selected' : ''; ?>><?php echo ucfirst($r); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-grow-1">Filter</button>
                <a href="manage_users.php" class="btn btn-light">Reset</a>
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
        <h5 class="card-title">System Users</h5>
        <span class="badge badge-soft-teal"><?php echo count($users); ?> accounts</span>
    </div>
    <div class="card-body p-0">
        <?php if (count($users) > 0): ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Username</th>
                            <th>Role</th>
                            <th>Linked Profile</th>
                            <th>Created By</th>
                            <th>Created</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $u): ?>
                            <?php
                            $role_badge = match($u['role']) {
                                'admin' => 'badge-soft-rose',
                                'doctor' => 'badge-soft-teal',
                                'nurse' => 'badge-soft-sky',
                                'receptionist' => 'badge-soft-amber',
                                default => 'badge-soft-indigo'
                            };
                            $profile_text = 'System Administrator';
                            if ($u['role'] === 'doctor' && $u['doctor_first_name']) {
                                $profile_text = 'Dr. ' . $u['doctor_first_name'] . ' ' . $u['doctor_last_name'] . ' (' . $u['specialization'] . ')';
                            } elseif ($u['role'] === 'nurse' && $u['nurse_first_name']) {
                                $profile_text = $u['nurse_first_name'] . ' ' . $u['nurse_last_name'] . ' (' . $u['department'] . ')';
                            } elseif ($u['role'] === 'receptionist' && $u['receptionist_first_name']) {
                                $profile_text = $u['receptionist_first_name'] . ' ' . $u['receptionist_last_name'];
                            } elseif ($u['role'] === 'patient' && $u['patient_first_name']) {
                                $profile_text = $u['patient_first_name'] . ' ' . $u['patient_last_name'] . ' (Patient)';
                            }
                            ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="hms-avatar hms-avatar-sm"><?php echo strtoupper(substr($u['username'], 0, 2)); ?></span>
                                        <div>
                                            <div class="fw-semibold"><?php echo e($u['username']); ?></div>
                                            <small class="text-muted">ID #<?php echo (int)$u['id']; ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td><span class="badge <?php echo $role_badge; ?>"><?php echo ucfirst(e($u['role'])); ?></span></td>
                                <td class="small"><?php echo e($profile_text); ?></td>
                                <td class="small text-muted"><?php echo e($u['created_by_name'] ?: 'System'); ?></td>
                                <td class="small text-muted"><?php echo date('M j, Y', strtotime($u['created_at'])); ?></td>
                                <td class="text-end">
                                    <?php if ((int)$u['id'] !== (int)$_SESSION['user_id']): ?>
                                        <a href="manage_users.php?delete_id=<?php echo (int)$u['id']; ?>"
                                           class="btn btn-sm btn-outline-danger" title="Delete User"
                                           onclick="return confirm('Delete user <?php echo e($u['username']); ?> and their staff profile?');">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    <?php else: ?>
                                        <span class="badge badge-soft-emerald">Current</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="text-center py-5 text-muted">No users found.</div>
        <?php endif; ?>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>
