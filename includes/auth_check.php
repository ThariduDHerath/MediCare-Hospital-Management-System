<?php
require_once __DIR__ . '/../config/app.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: " . url('login.php'));
    exit();
}

function require_role($allowed_roles) {
    if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], (array)$allowed_roles, true)) {
        $_SESSION['error'] = "You do not have permission to access that page.";
        $dest = ($_SESSION['role'] ?? '') === 'patient' ? 'patient_portal.php' : 'dashboard.php';
        header("Location: " . url($dest));
        exit();
    }
}
?>
