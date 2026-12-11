<?php
require_once __DIR__ . '/includes/auth_check.php';
require_role(['admin', 'doctor', 'nurse', 'receptionist']);
require_once __DIR__ . '/config/database.php';

$page_title = 'Dashboard';

// KPI counts
$patient_count = (int)$pdo->query("SELECT COUNT(*) FROM patients")->fetchColumn();
$doctor_count = (int)$pdo->query("SELECT COUNT(*) FROM doctors WHERE availability = 'Available'")->fetchColumn();
$total_doctors = (int)$pdo->query("SELECT COUNT(*) FROM doctors")->fetchColumn();
$appointment_count = (int)$pdo->query("SELECT COUNT(*) FROM appointments")->fetchColumn();
$today_appointments = (int)$pdo->query("SELECT COUNT(*) FROM appointments WHERE appointment_date = CURDATE()")->fetchColumn();

// Appointments Overview chart data (grouped by date)
$chart_rows = $pdo->query("
    SELECT DATE_FORMAT(appointment_date, '%b %d') as label, COUNT(*) as total
    FROM appointments
    GROUP BY appointment_date
    ORDER BY appointment_date ASC
    LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);

$chart_labels = array_column($chart_rows, 'label');
$chart_values = array_map('intval', array_column($chart_rows, 'total'));
if (empty($chart_labels)) {
    $chart_labels = ['Today'];
    $chart_values = [0];
}

// Top Specializations / Departments donut data
$dept_rows = $pdo->query("
    SELECT specialization, COUNT(*) as total
    FROM doctors
    GROUP BY specialization
    ORDER BY total DESC
    LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);
$dept_labels = array_column($dept_rows, 'specialization');
$dept_values = array_map('intval', array_column($dept_rows, 'total'));
$dept_total = max(1, array_sum($dept_values));
$dept_colors = ['#2563eb', '#06b6d4', '#f59e0b', '#8b5cf6', '#10b981'];

// Recent / Upcoming appointments
$recent_stmt = $pdo->query("
    SELECT a.*, p.first_name as p_fname, p.last_name as p_lname,
           d.first_name as d_fname, d.last_name as d_lname, d.specialization
    FROM appointments a
    JOIN patients p ON a.patient_id = p.patient_id
    JOIN doctors d ON a.doctor_id = d.doctor_id
    ORDER BY a.appointment_date DESC, a.appointment_time DESC
    LIMIT 6
");
$recent_appointments = $recent_stmt->fetchAll(PDO::FETCH_ASSOC);

include __DIR__ . '/includes/header.php';
?>

<?php if (isset($_SESSION['error'])): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="fas fa-exclamation-triangle me-2"></i><?php echo e($_SESSION['error']); unset($_SESSION['error']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- 4 Clean White KPI Cards -->
<div class="row g-3 mb-4">
    <div class="col-xl-3 col-sm-6">
        <a href="<?php echo url('modules/patients/view_patients.php'); ?>" class="text-decoration-none">
            <div class="stat-card">
                <div class="d-flex align-items-center gap-3">
                    <div class="stat-icon-box stat-icon-blue">
                        <i class="fas fa-users"></i>
                    </div>
                    <div>
                        <div class="stat-label">Total Patients</div>
                        <div class="stat-value"><?php echo number_format($patient_count); ?></div>
                    </div>
                </div>
                <div class="stat-trend text-success">
                    <i class="fas fa-arrow-up"></i>
                    <span>Active patient directory</span>
                </div>
            </div>
        </a>
    </div>

    <div class="col-xl-3 col-sm-6">
        <a href="<?php echo url('modules/appointments/view_appointments.php'); ?>" class="text-decoration-none">
            <div class="stat-card">
                <div class="d-flex align-items-center gap-3">
                    <div class="stat-icon-box stat-icon-amber">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                    <div>
                        <div class="stat-label">Appointments</div>
                        <div class="stat-value"><?php echo number_format($appointment_count); ?></div>
                    </div>
                </div>
                <div class="stat-trend text-primary">
                    <i class="fas fa-calendar-alt"></i>
                    <span>All scheduled visits</span>
                </div>
            </div>
        </a>
    </div>

    <div class="col-xl-3 col-sm-6">
        <a href="<?php echo in_array($_SESSION['role'], ['admin', 'receptionist'], true) ? url('modules/doctors/view_doctors.php') : url('modules/appointments/make_appointment.php'); ?>" class="text-decoration-none">
            <div class="stat-card">
                <div class="d-flex align-items-center gap-3">
                    <div class="stat-icon-box stat-icon-teal">
                        <i class="fas fa-user-md"></i>
                    </div>
                    <div>
                        <div class="stat-label">Available Doctors</div>
                        <div class="stat-value"><?php echo $doctor_count; ?> <span class="fs-6 fw-normal text-muted">/ <?php echo $total_doctors; ?></span></div>
                    </div>
                </div>
                <div class="stat-trend text-success">
                    <i class="fas fa-check-circle"></i>
                    <span>Ready for consultations</span>
                </div>
            </div>
        </a>
    </div>

    <div class="col-xl-3 col-sm-6">
        <a href="<?php echo url('modules/appointments/view_appointments.php?filter=today'); ?>" class="text-decoration-none">
            <div class="stat-card">
                <div class="d-flex align-items-center gap-3">
                    <div class="stat-icon-box stat-icon-emerald">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div>
                        <div class="stat-label">Today's Visits</div>
                        <div class="stat-value"><?php echo number_format($today_appointments); ?></div>
                    </div>
                </div>
                <div class="stat-trend text-success">
                    <i class="fas fa-calendar-day"></i>
                    <span><?php echo date('M j, Y'); ?></span>
                </div>
            </div>
        </a>
    </div>
</div>

<!-- Charts Row -->
<div class="row g-4 mb-4">
    <div class="col-lg-7">
        <div class="card h-100 mb-0">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title">Appointments Overview</h5>
                <span class="badge badge-soft-teal">Timeline</span>
            </div>
            <div class="card-body">
                <div style="height: 240px;">
                    <canvas id="appointmentsOverviewChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card h-100 mb-0">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title">Top Departments</h5>
                <span class="badge badge-soft-indigo">Doctors</span>
            </div>
            <div class="card-body d-flex align-items-center">
                <div class="row w-100 align-items-center">
                    <div class="col-6">
                        <div style="height: 190px;">
                            <canvas id="departmentsDonutChart"></canvas>
                        </div>
                    </div>
                    <div class="col-6">
                        <?php foreach ($dept_rows as $idx => $d): ?>
                            <?php $pct = round(($d['total'] / $dept_total) * 100); ?>
                            <div class="d-flex justify-content-between align-items-center mb-2 small">
                                <span class="d-flex align-items-center gap-2 text-truncate">
                                    <span style="width:9px;height:9px;border-radius:50%;background:<?php echo $dept_colors[$idx % count($dept_colors)]; ?>;flex-shrink:0;"></span>
                                    <span class="text-truncate"><?php echo e($d['specialization']); ?></span>
                                </span>
                                <span class="fw-bold"><?php echo $pct; ?>%</span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Recent / Upcoming Appointments Table -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="card-title">Recent Appointments</h5>
        <a href="<?php echo url('modules/appointments/view_appointments.php'); ?>" class="small fw-semibold text-decoration-none" style="color: var(--hms-primary);">
            View All <i class="fas fa-arrow-right ms-1"></i>
        </a>
    </div>
    <div class="card-body p-0">
        <?php if (count($recent_appointments) > 0): ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Patient</th>
                            <th>Doctor</th>
                            <th>Department</th>
                            <th>Date & Time</th>
                            <th>Status</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_appointments as $appt): ?>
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
                                        <span class="fw-semibold"><?php echo e($appt['p_fname'] . ' ' . $appt['p_lname']); ?></span>
                                    </div>
                                </td>
                                <td>Dr. <?php echo e($appt['d_fname'] . ' ' . $appt['d_lname']); ?></td>
                                <td class="text-muted"><?php echo e($appt['specialization']); ?></td>
                                <td><?php echo date('d M Y, g:i A', strtotime($appt['appointment_date'] . ' ' . $appt['appointment_time'])); ?></td>
                                <td><span class="badge <?php echo $badge_cls; ?>"><?php echo e($appt['status']); ?></span></td>
                                <td class="text-end">
                                    <a href="<?php echo url('modules/appointments/update_appointment.php?id=' . (int)$appt['appointment_id']); ?>" class="btn btn-sm btn-light" title="Manage">
                                        <i class="fas fa-edit text-primary"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="text-center py-5 text-muted">No appointments recorded yet.</div>
        <?php endif; ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var lineCtx = document.getElementById('appointmentsOverviewChart');
    if (lineCtx) {
        var ctx2d = lineCtx.getContext('2d');
        var gradient = ctx2d.createLinearGradient(0, 0, 0, 220);
        gradient.addColorStop(0, 'rgba(37, 99, 235, 0.28)');
        gradient.addColorStop(1, 'rgba(37, 99, 235, 0.0)');

        new Chart(lineCtx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($chart_labels); ?>,
                datasets: [{
                    label: 'Appointments',
                    data: <?php echo json_encode($chart_values); ?>,
                    borderColor: '#2563eb',
                    backgroundColor: gradient,
                    borderWidth: 2.5,
                    tension: 0.4,
                    fill: true,
                    pointBackgroundColor: '#ffffff',
                    pointBorderColor: '#2563eb',
                    pointBorderWidth: 2,
                    pointRadius: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, ticks: { stepSize: 1, color: '#64748b' }, grid: { color: 'rgba(148,163,184,0.15)' } },
                    x: { ticks: { color: '#64748b' }, grid: { display: false } }
                }
            }
        });
    }

    var donutCtx = document.getElementById('departmentsDonutChart');
    if (donutCtx) {
        new Chart(donutCtx, {
            type: 'doughnut',
            data: {
                labels: <?php echo json_encode($dept_labels); ?>,
                datasets: [{
                    data: <?php echo json_encode($dept_values); ?>,
                    backgroundColor: <?php echo json_encode(array_slice($dept_colors, 0, max(1, count($dept_labels)))); ?>,
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '65%',
                plugins: { legend: { display: false } }
            }
        });
    }
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
