<?php
if (!isset($_SESSION['user_id'])) {
    header("Location: " . url('login.php'));
    exit();
}

$current_script = $_SERVER['SCRIPT_NAME'] ?? '';
$is_active = function (string $needle) use ($current_script): string {
    return strpos($current_script, $needle) !== false ? 'active' : '';
};
$is_patient = ($_SESSION['role'] ?? '') === 'patient';
$brand_home = $is_patient ? url('patient_portal.php') : url('dashboard.php');
?>
<aside class="hms-sidebar" id="hmsSidebar">
    <a class="hms-sidebar-brand" href="<?php echo $brand_home; ?>">
        <div class="hms-brand-icon">
            <i class="fas fa-heartbeat"></i>
        </div>
        <div>
            <div class="hms-brand-text">MediCare</div>
            <span class="hms-brand-sub"><?php echo $is_patient ? 'Patient Portal' : 'Hospital System'; ?></span>
        </div>
    </a>

    <nav class="hms-sidebar-nav">
        <?php if ($is_patient): ?>
            <div class="hms-nav-section">Patient Portal</div>
            <a class="hms-nav-link <?php echo $is_active('patient_portal.php'); ?>" href="<?php echo url('patient_portal.php'); ?>">
                <i class="fas fa-home"></i>
                <span>Portal Home</span>
            </a>
            <a class="hms-nav-link" href="<?php echo url('patient_portal.php#available-doctors'); ?>">
                <i class="fas fa-user-md"></i>
                <span>Available Doctors</span>
            </a>
            <a class="hms-nav-link" href="<?php echo url('patient_portal.php#book-appointment'); ?>">
                <i class="fas fa-calendar-plus"></i>
                <span>Book Appointment</span>
            </a>
            <a class="hms-nav-link" href="<?php echo url('patient_portal.php#my-appointments'); ?>">
                <i class="fas fa-calendar-check"></i>
                <span>My Appointments</span>
            </a>
        <?php else: ?>
            <div class="hms-nav-section">Overview</div>
            <a class="hms-nav-link <?php echo $is_active('dashboard.php'); ?>" href="<?php echo url('dashboard.php'); ?>">
                <i class="fas fa-chart-pie"></i>
                <span>Dashboard</span>
            </a>

            <div class="hms-nav-section">Clinical</div>
            <a class="hms-nav-link <?php echo $is_active('view_patients.php') ?: $is_active('edit_patient.php'); ?>" href="<?php echo url('modules/patients/view_patients.php'); ?>">
                <i class="fas fa-user-injured"></i>
                <span>Patients</span>
            </a>
            <a class="hms-nav-link <?php echo $is_active('add_patient.php'); ?>" href="<?php echo url('modules/patients/add_patient.php'); ?>">
                <i class="fas fa-user-plus"></i>
                <span>Register Patient</span>
            </a>
            <a class="hms-nav-link <?php echo $is_active('view_appointments.php') ?: $is_active('update_appointment.php'); ?>" href="<?php echo url('modules/appointments/view_appointments.php'); ?>">
                <i class="fas fa-calendar-check"></i>
                <span>Appointments</span>
            </a>
            <a class="hms-nav-link <?php echo $is_active('make_appointment.php'); ?>" href="<?php echo url('modules/appointments/make_appointment.php'); ?>">
                <i class="fas fa-calendar-plus"></i>
                <span>New Appointment</span>
            </a>

            <?php if (in_array($_SESSION['role'], ['admin', 'receptionist'], true)): ?>
            <div class="hms-nav-section">Staff Directory</div>
            <a class="hms-nav-link <?php echo $is_active('doctors/'); ?>" href="<?php echo url('modules/doctors/view_doctors.php'); ?>">
                <i class="fas fa-user-md"></i>
                <span>Doctors</span>
            </a>
            <a class="hms-nav-link <?php echo $is_active('nurses/'); ?>" href="<?php echo url('modules/nurses/view_nurses.php'); ?>">
                <i class="fas fa-user-nurse"></i>
                <span>Nurses</span>
            </a>
            <a class="hms-nav-link <?php echo $is_active('receptionists/'); ?>" href="<?php echo url('modules/receptionists/view_receptionists.php'); ?>">
                <i class="fas fa-headset"></i>
                <span>Receptionists</span>
            </a>
            <?php endif; ?>

            <?php if ($_SESSION['role'] === 'admin'): ?>
            <div class="hms-nav-section">Administration</div>
            <a class="hms-nav-link <?php echo $is_active('manage_users.php'); ?>" href="<?php echo url('modules/admin/manage_users.php'); ?>">
                <i class="fas fa-users-cog"></i>
                <span>Manage Users</span>
            </a>
            <a class="hms-nav-link <?php echo $is_active('add_user.php'); ?>" href="<?php echo url('modules/admin/add_user.php'); ?>">
                <i class="fas fa-user-shield"></i>
                <span>Add User</span>
            </a>
            <a class="hms-nav-link <?php echo $is_active('reports.php'); ?>" href="<?php echo url('modules/admin/reports.php'); ?>">
                <i class="fas fa-chart-bar"></i>
                <span>Reports & Analytics</span>
            </a>
            <a class="hms-nav-link <?php echo $is_active('settings.php'); ?>" href="<?php echo url('modules/admin/settings.php'); ?>">
                <i class="fas fa-sliders-h"></i>
                <span>System Settings</span>
            </a>
            <?php endif; ?>
        <?php endif; ?>
    </nav>

    <div class="hms-sidebar-footer">
        <div class="hms-user-pill">
            <div class="hms-avatar"><?php echo strtoupper(substr($_SESSION['username'], 0, 2)); ?></div>
            <div class="flex-grow-1 min-w-0">
                <div class="fw-semibold text-white text-truncate small"><?php echo e($_SESSION['username']); ?></div>
                <div class="text-secondary" style="font-size: 0.72rem; text-transform: capitalize;"><?php echo e($_SESSION['role']); ?></div>
            </div>
            <a href="<?php echo url('logout.php'); ?>" class="btn btn-sm btn-outline-light border-0" title="Logout">
                <i class="fas fa-sign-out-alt"></i>
            </a>
        </div>
    </div>
</aside>
