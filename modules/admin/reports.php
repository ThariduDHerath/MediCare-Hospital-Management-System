<?php
require_once '../../includes/auth_check.php';
require_role(['admin']);
require_once '../../config/database.php';

$page_title = 'Reports & Analytics';

$totals = [
    'patients' => (int)$pdo->query("SELECT COUNT(*) FROM patients")->fetchColumn(),
    'doctors' => (int)$pdo->query("SELECT COUNT(*) FROM doctors")->fetchColumn(),
    'nurses' => (int)$pdo->query("SELECT COUNT(*) FROM nurses")->fetchColumn(),
    'receptionists' => (int)$pdo->query("SELECT COUNT(*) FROM receptionists")->fetchColumn(),
    'appointments' => (int)$pdo->query("SELECT COUNT(*) FROM appointments")->fetchColumn(),
];

$trend_rows = $pdo->query("
    SELECT DATE_FORMAT(appointment_date, '%b %d') as label, COUNT(*) as total
    FROM appointments
    GROUP BY appointment_date
    ORDER BY appointment_date ASC
    LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);
$trend_labels = array_column($trend_rows, 'label') ?: ['Today'];
$trend_values = array_map('intval', array_column($trend_rows, 'total')) ?: [0];

$by_doctor = $pdo->query("
    SELECT CONCAT('Dr. ', d.last_name) as doc_name, d.first_name, d.last_name, d.specialization, COUNT(a.appointment_id) as total_appts
    FROM doctors d
    LEFT JOIN appointments a ON d.doctor_id = a.doctor_id
    GROUP BY d.doctor_id
    ORDER BY total_appts DESC
")->fetchAll(PDO::FETCH_ASSOC);

$doc_labels = array_column($by_doctor, 'doc_name');
$doc_values = array_map('intval', array_column($by_doctor, 'total_appts'));

include '../../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Reports & Analytics</h1>
        <p class="page-subtitle">Live operational metrics across patients, staff, and appointments.</p>
    </div>
    <button onclick="window.print()" class="btn btn-outline-primary">
        <i class="fas fa-print me-1"></i>Print Report
    </button>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-3 col-6">
        <div class="stat-card">
            <div class="d-flex align-items-center gap-3">
                <div class="stat-icon-box stat-icon-blue"><i class="fas fa-calendar-check"></i></div>
                <div>
                    <div class="stat-label">Total Appointments</div>
                    <div class="stat-value"><?php echo $totals['appointments']; ?></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="stat-card">
            <div class="d-flex align-items-center gap-3">
                <div class="stat-icon-box stat-icon-teal"><i class="fas fa-users"></i></div>
                <div>
                    <div class="stat-label">Total Patients</div>
                    <div class="stat-value"><?php echo $totals['patients']; ?></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="stat-card">
            <div class="d-flex align-items-center gap-3">
                <div class="stat-icon-box stat-icon-emerald"><i class="fas fa-user-md"></i></div>
                <div>
                    <div class="stat-label">Total Doctors</div>
                    <div class="stat-value"><?php echo $totals['doctors']; ?></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="stat-card">
            <div class="d-flex align-items-center gap-3">
                <div class="stat-icon-box stat-icon-amber"><i class="fas fa-user-nurse"></i></div>
                <div>
                    <div class="stat-label">Nurses & Desk</div>
                    <div class="stat-value"><?php echo $totals['nurses'] + $totals['receptionists']; ?></div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-6">
        <div class="card h-100 mb-0">
            <div class="card-header">
                <h5 class="card-title">Appointments Trend</h5>
            </div>
            <div class="card-body">
                <div style="height: 250px;">
                    <canvas id="reportsTrendChart"></canvas>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card h-100 mb-0">
            <div class="card-header">
                <h5 class="card-title">Doctor Workload Overview</h5>
            </div>
            <div class="card-body">
                <div style="height: 250px;">
                    <canvas id="reportsDoctorBarChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h5 class="card-title">Appointments by Doctor</h5>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Doctor</th>
                        <th>Specialization</th>
                        <th class="text-end">Total Visits</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($by_doctor as $row): ?>
                        <tr>
                            <td class="fw-semibold">Dr. <?php echo e($row['first_name'] . ' ' . $row['last_name']); ?></td>
                            <td><span class="badge badge-soft-indigo"><?php echo e($row['specialization']); ?></span></td>
                            <td class="text-end fw-bold"><?php echo (int)$row['total_appts']; ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var tCtx = document.getElementById('reportsTrendChart');
    if (tCtx) {
        new Chart(tCtx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($trend_labels); ?>,
                datasets: [{
                    label: 'Appointments',
                    data: <?php echo json_encode($trend_values); ?>,
                    borderColor: '#2563eb',
                    backgroundColor: 'rgba(37, 99, 235, 0.14)',
                    borderWidth: 2.5,
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }
            }
        });
    }

    var bCtx = document.getElementById('reportsDoctorBarChart');
    if (bCtx) {
        new Chart(bCtx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($doc_labels); ?>,
                datasets: [{
                    label: 'Visits',
                    data: <?php echo json_encode($doc_values); ?>,
                    backgroundColor: '#3b82f6',
                    borderRadius: 6,
                    barThickness: 28
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }
            }
        });
    }
});
</script>

<?php include '../../includes/footer.php'; ?>
