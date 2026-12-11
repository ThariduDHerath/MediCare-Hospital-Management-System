<?php
require_once __DIR__ . '/../config/app.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? e($page_title) . ' — ' : ''; ?>MediCare HMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo url('css/style.css') . '?v=' . filemtime(__DIR__ . '/../css/style.css'); ?>">
    <script>
        (function () {
            var saved = localStorage.getItem('hms_theme') || 'light';
            document.documentElement.setAttribute('data-theme', saved);
        })();
    </script>
</head>
<body>
<?php if (isset($_SESSION['user_id'])): ?>
<?php
$is_patient = ($_SESSION['role'] ?? '') === 'patient';
$home_url = $is_patient ? url('patient_portal.php') : url('dashboard.php');
$book_url = $is_patient ? url('patient_portal.php#book-appointment') : url('modules/appointments/make_appointment.php');
?>
<div class="hms-wrapper">
    <div class="sidebar-backdrop" id="sidebarBackdrop"></div>
    <?php include __DIR__ . '/navigation.php'; ?>
    <div class="hms-main">
        <header class="hms-topbar">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-light btn-sm d-lg-none" type="button" id="sidebarToggle" aria-label="Toggle Menu">
                    <i class="fas fa-bars"></i>
                </button>
                <div>
                    <span class="fw-bold text-dark fs-6"><?php echo isset($page_title) ? e($page_title) : 'Dashboard'; ?></span>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2 gap-md-3">
                <?php if (!$is_patient): ?>
                <form action="<?php echo url('modules/patients/view_patients.php'); ?>" method="GET" class="hms-topbar-search d-none d-lg-flex align-items-center">
                    <i class="fas fa-search"></i>
                    <input type="text" name="search" placeholder="Search patients..." value="<?php echo e($_GET['search'] ?? ''); ?>">
                    <button type="submit" class="btn btn-primary btn-sm ms-1 px-2 py-1" title="Search">
                        <i class="fas fa-arrow-right"></i>
                    </button>
                </form>
                <?php endif; ?>
                <button type="button" class="btn btn-light btn-sm d-flex align-items-center gap-1" id="themeToggle" title="Switch Light / Dark Theme">
                    <i class="fas fa-moon" id="themeIcon"></i>
                    <span class="d-none d-md-inline" id="themeLabel">Dark</span>
                </button>
                <a href="<?php echo $book_url; ?>" class="btn btn-primary btn-sm">
                    <i class="fas fa-plus me-1"></i><span class="d-none d-sm-inline">Book Appointment</span>
                </a>
                <div class="dropdown">
                    <button class="btn btn-light btn-sm dropdown-toggle d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown">
                        <span class="hms-avatar hms-avatar-sm"><?php echo strtoupper(substr($_SESSION['username'], 0, 2)); ?></span>
                        <span class="d-none d-md-inline fw-semibold"><?php echo e($_SESSION['username']); ?></span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                        <li class="px-3 py-2 border-bottom">
                            <div class="fw-bold small"><?php echo e($_SESSION['username']); ?></div>
                            <div class="text-muted" style="font-size: 0.75rem;">Role: <?php echo ucfirst(e($_SESSION['role'])); ?></div>
                        </li>
                        <li><a class="dropdown-item py-2" href="<?php echo $home_url; ?>"><i class="fas fa-tachometer-alt me-2 text-muted"></i><?php echo $is_patient ? 'Patient Portal' : 'Dashboard'; ?></a></li>
                        <li><hr class="dropdown-divider my-1"></li>
                        <li><a class="dropdown-item py-2 text-danger" href="<?php echo url('logout.php'); ?>"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                    </ul>
                </div>
            </div>
        </header>
        <main class="hms-content">
<?php else: ?>
<button type="button" class="btn btn-light btn-sm theme-toggle-floating shadow-sm d-flex align-items-center gap-1" id="themeToggle" title="Switch Light / Dark Theme">
    <i class="fas fa-moon" id="themeIcon"></i>
    <span id="themeLabel">Dark</span>
</button>
<?php endif; ?>
