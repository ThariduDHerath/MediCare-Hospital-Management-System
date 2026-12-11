<?php
require_once __DIR__ . '/config/app.php';

if (isset($_SESSION['user_id'])) {
    $dest = ($_SESSION['role'] ?? '') === 'patient' ? 'patient_portal.php' : 'dashboard.php';
    header("Location: " . url($dest));
    exit();
}

header("Location: " . url('login.php'));
exit();
?>
