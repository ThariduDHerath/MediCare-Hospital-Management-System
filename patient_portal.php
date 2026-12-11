<?php
require_once __DIR__ . '/includes/auth_check.php';
require_role(['patient']);
require_once __DIR__ . '/config/database.php';

// Fetch logged-in patient profile
$pat_stmt = $pdo->prepare("SELECT * FROM patients WHERE user_id = ? LIMIT 1");
$pat_stmt->execute([$_SESSION['user_id']]);
$patient = $pat_stmt->fetch(PDO::FETCH_ASSOC);

if (!$patient) {
    $_SESSION['error'] = "Patient profile not found. Please contact reception.";
    header("Location: " . url('logout.php'));
    exit();
}

$patient_id = (int)$patient['patient_id'];

// Handle appointment cancellation by patient
if (isset($_GET['cancel_id'])) {
    $cancel_id = (int)$_GET['cancel_id'];
    $upd = $pdo->prepare("UPDATE appointments SET status = 'Cancelled' WHERE appointment_id = ? AND patient_id = ? AND status = 'Pending'");
    if ($upd->execute([$cancel_id, $patient_id]) && $upd->rowCount() > 0) {
        $_SESSION['success'] = "Appointment #$cancel_id has been cancelled.";
    } else {
        $_SESSION['error'] = "Unable to cancel this appointment.";
    }
    header("Location: " . url('patient_portal.php#my-appointments'));
    exit();
}

// Handle booking form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['book_appointment'])) {
    $doctor_id = (int)($_POST['doctor_id'] ?? 0);
    $appointment_date = $_POST['appointment_date'] ?? '';
    $appointment_time = $_POST['appointment_time'] ?? '';
    $reason = trim($_POST['reason'] ?? '');

    if ($doctor_id <= 0 || $appointment_date === '' || $appointment_time === '' || $reason === '') {
        $_SESSION['error'] = "Please fill in all appointment fields.";
    } else {
        // Verify doctor is available
        $doc_check = $pdo->prepare("SELECT doctor_id FROM doctors WHERE doctor_id = ? AND availability = 'Available'");
        $doc_check->execute([$doctor_id]);
        if ($doc_check->rowCount() === 0) {
            $_SESSION['error'] = "Selected doctor is currently not available.";
        } else {
            // Check time slot conflict
            $slot_check = $pdo->prepare("SELECT appointment_id FROM appointments WHERE doctor_id = ? AND appointment_date = ? AND appointment_time = ? AND status != 'Cancelled'");
            $slot_check->execute([$doctor_id, $appointment_date, $appointment_time]);
            if ($slot_check->rowCount() > 0) {
                $_SESSION['error'] = "This doctor already has an appointment at that date and time. Please choose another slot.";
            } else {
                $ins = $pdo->prepare("INSERT INTO appointments (patient_id, doctor_id, appointment_date, appointment_time, reason, created_by) VALUES (?, ?, ?, ?, ?, ?)");
                if ($ins->execute([$patient_id, $doctor_id, $appointment_date, $appointment_time, $reason, $_SESSION['user_id']])) {
                    $_SESSION['success'] = "Appointment booked successfully! Status is Pending confirmation.";
                    header("Location: " . url('patient_portal.php#my-appointments'));
                    exit();
                } else {
                    $_SESSION['error'] = "Failed to book appointment.";
                }
            }
        }
    }
}

// Specialization filter for doctors
$spec_filter = trim($_GET['specialization'] ?? '');
$specializations = $pdo->query("SELECT DISTINCT specialization FROM doctors ORDER BY specialization")->fetchAll(PDO::FETCH_COLUMN);

$doc_sql = "SELECT * FROM doctors";
$doc_params = [];
if ($spec_filter !== '') {
    $doc_sql .= " WHERE specialization = ?";
    $doc_params[] = $spec_filter;
}
$doc_sql .= " ORDER BY FIELD(availability, 'Available', 'Not Available'), first_name ASC";
$doc_stmt = $pdo->prepare($doc_sql);
$doc_stmt->execute($doc_params);
$all_doctors = $doc_stmt->fetchAll(PDO::FETCH_ASSOC);

$available_doctors = array_values(array_filter($all_doctors, fn($d) => $d['availability'] === 'Available'));
$total_available_count = (int)$pdo->query("SELECT COUNT(*) FROM doctors WHERE availability = 'Available'")->fetchColumn();

// Fetch this patient's appointments
$appt_stmt = $pdo->prepare("
    SELECT a.*, d.first_name as d_fname, d.last_name as d_lname, d.specialization
    FROM appointments a
    JOIN doctors d ON a.doctor_id = d.doctor_id
    WHERE a.patient_id = ?
    ORDER BY a.appointment_date DESC, a.appointment_time DESC
");
$appt_stmt->execute([$patient_id]);
$my_appointments = $appt_stmt->fetchAll(PDO::FETCH_ASSOC);

$upcoming_count = count(array_filter($my_appointments, fn($a) => in_array($a['status'], ['Pending', 'Confirmed'], true)));
$completed_count = count(array_filter($my_appointments, fn($a) => $a['status'] === 'Completed'));

$page_title = 'Patient Portal';
include __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Welcome, <?php echo e($patient['first_name'] . ' ' . $patient['last_name']); ?></h1>
        <p class="page-subtitle">Browse available doctors and book or manage your appointments.</p>
    </div>
    <a href="#book-appointment" class="btn btn-primary">
        <i class="fas fa-calendar-plus me-1"></i>Book Appointment
    </a>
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

<!-- Patient KPI Summary -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="kpi-card kpi-emerald">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-white-50 small fw-semibold text-uppercase">Available Doctors</div>
                        <div class="fs-2 fw-bold mt-1"><?php echo $total_available_count; ?></div>
                    </div>
                    <div class="kpi-icon-box"><i class="fas fa-user-md"></i></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="kpi-card kpi-teal">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-white-50 small fw-semibold text-uppercase">Upcoming / Pending</div>
                        <div class="fs-2 fw-bold mt-1"><?php echo $upcoming_count; ?></div>
                    </div>
                    <div class="kpi-icon-box"><i class="fas fa-calendar-check"></i></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="kpi-card kpi-sky">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-white-50 small fw-semibold text-uppercase">Completed Visits</div>
                        <div class="fs-2 fw-bold mt-1"><?php echo $completed_count; ?></div>
                    </div>
                    <div class="kpi-icon-box"><i class="fas fa-check-double"></i></div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Available Doctors Section -->
<div class="card mb-4" id="available-doctors">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h5 class="card-title"><span class="status-dot-green"></span>Doctors Availability</h5>
            <small class="text-muted">Doctors highlighted in green are available for booking.</small>
        </div>
        <form method="GET" class="d-flex gap-2 align-items-center">
            <select name="specialization" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">All Specializations</option>
                <?php foreach ($specializations as $sp): ?>
                    <option value="<?php echo e($sp); ?>" <?php echo $spec_filter === $sp ? 'selected' : ''; ?>><?php echo e($sp); ?></option>
                <?php endforeach; ?>
            </select>
            <?php if ($spec_filter !== ''): ?>
                <a href="<?php echo url('patient_portal.php#available-doctors'); ?>" class="btn btn-sm btn-light">Clear</a>
            <?php endif; ?>
        </form>
    </div>
    <div class="card-body">
        <?php if (count($all_doctors) > 0): ?>
            <div class="row g-3">
                <?php foreach ($all_doctors as $doc): ?>
                    <?php $is_avail = $doc['availability'] === 'Available'; ?>
                    <div class="col-md-6 col-xl-4">
                        <div class="doctor-card <?php echo $is_avail ? 'doctor-card-available' : 'doctor-card-unavailable'; ?> p-3 d-flex flex-column justify-content-between">
                            <div>
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="hms-avatar" style="<?php echo $is_avail ? 'background: linear-gradient(135deg, #10b981, #059669);' : 'background: #94a3b8;'; ?>">
                                            <?php echo strtoupper(substr($doc['first_name'], 0, 1) . substr($doc['last_name'], 0, 1)); ?>
                                        </span>
                                        <div>
                                            <div class="fw-bold">Dr. <?php echo e($doc['first_name'] . ' ' . $doc['last_name']); ?></div>
                                            <span class="badge badge-soft-indigo"><?php echo e($doc['specialization']); ?></span>
                                        </div>
                                    </div>
                                    <?php if ($is_avail): ?>
                                        <span class="badge badge-available-green">
                                            <span class="status-dot-green" style="width:7px;height:7px;box-shadow:none;"></span>Available
                                        </span>
                                    <?php else: ?>
                                        <span class="badge badge-soft-rose">
                                            <span class="status-dot-red" style="width:7px;height:7px;"></span>Unavailable
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <div class="small text-muted mb-3">
                                    <div><i class="fas fa-phone-alt me-2"></i><?php echo e($doc['contact_number']); ?></div>
                                    <?php if (!empty($doc['email'])): ?>
                                        <div><i class="fas fa-envelope me-2"></i><?php echo e($doc['email']); ?></div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php if ($is_avail): ?>
                                <button type="button" class="btn btn-success btn-sm w-100 select-doctor-btn"
                                        data-doctor-id="<?php echo (int)$doc['doctor_id']; ?>">
                                    <i class="fas fa-calendar-plus me-1"></i>Book with Dr. <?php echo e($doc['last_name']); ?>
                                </button>
                            <?php else: ?>
                                <button type="button" class="btn btn-light btn-sm w-100" disabled>Currently Unavailable</button>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="text-muted text-center mb-0 py-3">No doctors found.</p>
        <?php endif; ?>
    </div>
</div>

<!-- Book Appointment + My Appointments -->
<div class="row g-4">
    <div class="col-lg-5" id="book-appointment">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title"><i class="fas fa-calendar-plus text-success me-2"></i>Book New Appointment</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="" class="needs-validation" novalidate>
                    <input type="hidden" name="book_appointment" value="1">
                    <div class="mb-3">
                        <label for="doctor_id" class="form-label">Select Available Doctor *</label>
                        <select class="form-select" id="doctor_id" name="doctor_id" required>
                            <option value="">Choose a doctor...</option>
                            <?php foreach ($available_doctors as $doc): ?>
                                <option value="<?php echo (int)$doc['doctor_id']; ?>">
                                    Dr. <?php echo e($doc['first_name'] . ' ' . $doc['last_name'] . ' — ' . $doc['specialization']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label for="appointment_date" class="form-label">Date *</label>
                            <input type="date" class="form-control" id="appointment_date" name="appointment_date" min="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        <div class="col-6">
                            <label for="appointment_time" class="form-label">Time *</label>
                            <input type="time" class="form-control" id="appointment_time" name="appointment_time" min="09:00" max="17:00" required>
                        </div>
                        <small class="text-muted">Clinic hours: 9:00 AM – 5:00 PM</small>
                    </div>
                    <div class="mb-3">
                        <label for="reason" class="form-label">Reason for Visit *</label>
                        <textarea class="form-control" id="reason" name="reason" rows="3" placeholder="Describe your symptoms or consultation need..." required></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-calendar-check me-1"></i>Submit Appointment Request
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-7" id="my-appointments">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title"><i class="fas fa-calendar-check text-primary me-2"></i>My Appointments</h5>
                <span class="badge badge-soft-teal"><?php echo count($my_appointments); ?> total</span>
            </div>
            <div class="card-body p-0">
                <?php if (count($my_appointments) > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Doctor</th>
                                    <th>Date & Time</th>
                                    <th>Reason</th>
                                    <th>Status</th>
                                    <th class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($my_appointments as $appt): ?>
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
                                            <div class="fw-semibold">Dr. <?php echo e($appt['d_fname'] . ' ' . $appt['d_lname']); ?></div>
                                            <small class="text-muted"><?php echo e($appt['specialization']); ?></small>
                                        </td>
                                        <td>
                                            <div class="fw-medium"><?php echo date('M j, Y', strtotime($appt['appointment_date'])); ?></div>
                                            <small class="text-muted"><?php echo date('g:i A', strtotime($appt['appointment_time'])); ?></small>
                                        </td>
                                        <td class="small text-muted"><?php echo e($appt['reason']); ?></td>
                                        <td><span class="badge <?php echo $badge_cls; ?>"><?php echo e($appt['status']); ?></span></td>
                                        <td class="text-end">
                                            <?php if ($appt['status'] === 'Pending'): ?>
                                                <a href="?cancel_id=<?php echo (int)$appt['appointment_id']; ?>"
                                                   class="btn btn-sm btn-outline-danger"
                                                   onclick="return confirm('Cancel this appointment?');">Cancel</a>
                                            <?php else: ?>
                                                <span class="text-muted small">—</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center py-5">
                        <i class="fas fa-calendar-times fa-2x text-muted opacity-50 mb-2"></i>
                        <p class="text-muted mb-0">You have not booked any appointments yet.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.select-doctor-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var docSelect = document.getElementById('doctor_id');
            if (docSelect) {
                docSelect.value = this.dataset.doctorId;
                document.getElementById('book-appointment').scrollIntoView({ behavior: 'smooth' });
                docSelect.focus();
            }
        });
    });
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
