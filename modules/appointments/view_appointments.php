<?php
require_once '../../includes/auth_check.php';
require_once '../../config/database.php';

// Handle status update
if (isset($_GET['update_status'], $_GET['appointment_id'], $_GET['status'])) {
    $appointment_id = (int)$_GET['appointment_id'];
    $status = $_GET['status'];
    $allowed_statuses = ['Pending', 'Confirmed', 'Cancelled', 'Completed'];

    if (in_array($status, $allowed_statuses, true)) {
        $stmt = $pdo->prepare("UPDATE appointments SET status = ? WHERE appointment_id = ?");
        if ($stmt->execute([$status, $appointment_id])) {
            $_SESSION['success'] = "Appointment status updated to $status.";
        } else {
            $_SESSION['error'] = "Failed to update appointment status.";
        }
    }
    header("Location: view_appointments.php");
    exit();
}

// Handle delete action
if (isset($_GET['delete_id'])) {
    $id = (int)$_GET['delete_id'];
    $stmt = $pdo->prepare("DELETE FROM appointments WHERE appointment_id = ?");
    if ($stmt->execute([$id])) {
        $_SESSION['success'] = "Appointment deleted successfully.";
    } else {
        $_SESSION['error'] = "Failed to delete appointment.";
    }
    header("Location: view_appointments.php");
    exit();
}

$filter = $_GET['filter'] ?? '';
$status_filter = $_GET['status'] ?? '';
$search = trim($_GET['search'] ?? '');
$my_only = isset($_GET['my']) && $_GET['my'] == '1';

$conditions = [];
$params = [];

if ($filter === 'today') {
    $conditions[] = "a.appointment_date = CURDATE()";
}
if ($status_filter !== '') {
    $conditions[] = "a.status = ?";
    $params[] = $status_filter;
}
if ($my_only && $_SESSION['role'] === 'doctor') {
    $conditions[] = "d.user_id = ?";
    $params[] = $_SESSION['user_id'];
}
if ($search !== '') {
    $conditions[] = "(p.first_name LIKE ? OR p.last_name LIKE ? OR d.first_name LIKE ? OR d.last_name LIKE ? OR a.reason LIKE ?)";
    $term = "%$search%";
    array_push($params, $term, $term, $term, $term, $term);
}

$where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
$stmt = $pdo->prepare("
    SELECT a.*, p.first_name as p_fname, p.last_name as p_lname,
           d.first_name as d_fname, d.last_name as d_lname, d.specialization
    FROM appointments a
    JOIN patients p ON a.patient_id = p.patient_id
    JOIN doctors d ON a.doctor_id = d.doctor_id
    $where
    ORDER BY a.appointment_date DESC, a.appointment_time DESC
");
$stmt->execute($params);
$appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = $filter === 'today' ? "Today's Appointments" : ($my_only ? 'My Appointments' : 'Appointments');
include '../../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><?php echo e($page_title); ?></h1>
        <p class="page-subtitle">Schedule, track, and manage patient-doctor consultations.</p>
    </div>
    <a href="make_appointment.php" class="btn btn-primary">
        <i class="fas fa-plus me-1"></i>New Appointment
    </a>
</div>

<div class="hms-tabs">
    <a href="view_appointments.php" class="hms-tab <?php echo ($filter === '' && $status_filter === '') ? 'active' : ''; ?>">All</a>
    <a href="view_appointments.php?filter=today" class="hms-tab <?php echo $filter === 'today' ? 'active' : ''; ?>">Today</a>
    <a href="view_appointments.php?status=Pending" class="hms-tab <?php echo $status_filter === 'Pending' ? 'active' : ''; ?>">Pending</a>
    <a href="view_appointments.php?status=Confirmed" class="hms-tab <?php echo $status_filter === 'Confirmed' ? 'active' : ''; ?>">Confirmed</a>
    <a href="view_appointments.php?status=Completed" class="hms-tab <?php echo $status_filter === 'Completed' ? 'active' : ''; ?>">Completed</a>
    <a href="view_appointments.php?status=Cancelled" class="hms-tab <?php echo $status_filter === 'Cancelled' ? 'active' : ''; ?>">Cancelled</a>
</div>

<div class="card mb-4">
    <div class="card-body py-3">
        <form method="GET" class="row g-2 align-items-center">
            <?php if ($filter === 'today'): ?><input type="hidden" name="filter" value="today"><?php endif; ?>
            <?php if ($my_only): ?><input type="hidden" name="my" value="1"><?php endif; ?>
            <div class="col-md-5">
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0 text-muted"><i class="fas fa-search"></i></span>
                    <input type="text" class="form-control border-start-0 ps-0" name="search"
                           placeholder="Search patient, doctor, or reason..." value="<?php echo e($search); ?>">
                </div>
            </div>
            <div class="col-md-4">
                <select name="status" class="form-select">
                    <option value="">All Statuses</option>
                    <?php foreach (['Pending', 'Confirmed', 'Completed', 'Cancelled'] as $st): ?>
                        <option value="<?php echo $st; ?>" <?php echo $status_filter === $st ? 'selected' : ''; ?>><?php echo $st; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-grow-1">Filter</button>
                <a href="view_appointments.php" class="btn btn-light">Reset</a>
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
        <h5 class="card-title">Appointments List</h5>
        <span class="badge badge-soft-sky"><?php echo count($appointments); ?> records</span>
    </div>
    <div class="card-body p-0">
        <?php if (count($appointments) > 0): ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Patient</th>
                            <th>Doctor</th>
                            <th>Date & Time</th>
                            <th>Reason</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($appointments as $appt): ?>
                            <?php
                            $badge_cls = match($appt['status']) {
                                'Confirmed' => 'badge-soft-emerald',
                                'Pending' => 'badge-soft-amber',
                                'Cancelled' => 'badge-soft-rose',
                                'Completed' => 'badge-soft-sky',
                                default => 'bg-secondary text-white'
                            };
                            ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="hms-avatar hms-avatar-sm"><?php echo strtoupper(substr($appt['p_fname'], 0, 1) . substr($appt['p_lname'], 0, 1)); ?></span>
                                        <div>
                                            <div class="fw-semibold"><?php echo e($appt['p_fname'] . ' ' . $appt['p_lname']); ?></div>
                                            <small class="text-muted">Appt #<?php echo (int)$appt['appointment_id']; ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="fw-medium">Dr. <?php echo e($appt['d_fname'] . ' ' . $appt['d_lname']); ?></div>
                                    <small class="text-muted"><?php echo e($appt['specialization']); ?></small>
                                </td>
                                <td>
                                    <div class="fw-medium"><?php echo date('M j, Y', strtotime($appt['appointment_date'])); ?></div>
                                    <small class="text-muted"><?php echo date('g:i A', strtotime($appt['appointment_time'])); ?></small>
                                </td>
                                <td class="text-muted small" style="max-width: 220px;"><?php echo e($appt['reason']); ?></td>
                                <td><span class="badge <?php echo $badge_cls; ?>"><?php echo e($appt['status']); ?></span></td>
                                <td class="text-end">
                                    <div class="btn-group btn-group-sm">
                                        <a href="update_appointment.php?id=<?php echo (int)$appt['appointment_id']; ?>" class="btn btn-outline-primary" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <button type="button" class="btn btn-outline-secondary dropdown-toggle dropdown-toggle-split" data-bs-toggle="dropdown" title="Change Status"></button>
                                        <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                                            <li><a class="dropdown-item" href="?update_status=1&appointment_id=<?php echo (int)$appt['appointment_id']; ?>&status=Confirmed"><i class="fas fa-check text-success me-2"></i>Confirm</a></li>
                                            <li><a class="dropdown-item" href="?update_status=1&appointment_id=<?php echo (int)$appt['appointment_id']; ?>&status=Completed"><i class="fas fa-check-double text-info me-2"></i>Mark Completed</a></li>
                                            <li><a class="dropdown-item" href="?update_status=1&appointment_id=<?php echo (int)$appt['appointment_id']; ?>&status=Pending"><i class="fas fa-clock text-warning me-2"></i>Set Pending</a></li>
                                            <li><a class="dropdown-item" href="?update_status=1&appointment_id=<?php echo (int)$appt['appointment_id']; ?>&status=Cancelled"><i class="fas fa-ban text-danger me-2"></i>Cancel</a></li>
                                        </ul>
                                    </div>
                                    <a href="view_appointments.php?delete_id=<?php echo (int)$appt['appointment_id']; ?>"
                                       class="btn btn-sm btn-outline-danger ms-1" title="Delete"
                                       onclick="return confirm('Delete this appointment?');">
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
                <i class="fas fa-calendar-times fa-2x text-muted opacity-50 mb-2"></i>
                <p class="text-muted mb-2">No appointments found.</p>
                <a href="make_appointment.php" class="btn btn-sm btn-primary">Schedule Appointment</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>
