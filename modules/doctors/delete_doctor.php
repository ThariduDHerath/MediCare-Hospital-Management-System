<?php
require_once '../../includes/auth_check.php';
require_once '../../config/database.php';

if (!isset($_GET['id'])) {
    header("Location: view_doctors.php");
    exit();
}

$id = $_GET['id'];

// Get user_id before deleting
$stmt = $pdo->prepare("SELECT user_id FROM doctors WHERE doctor_id = ?");
$stmt->execute([$id]);
$doctor = $stmt->fetch();
$user_id = $doctor['user_id'];

// Check if doctor has appointments
$appt_stmt = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE doctor_id = ?");
$appt_stmt->execute([$id]);
$appointment_count = $appt_stmt->fetchColumn();

if ($appointment_count > 0) {
    $_SESSION['error'] = "Cannot delete doctor. There are appointments associated with this doctor.";
} else {
    // Delete doctor
    $stmt = $pdo->prepare("DELETE FROM doctors WHERE doctor_id = ?");
    if ($stmt->execute([$id])) {
        // Delete user account
        $user_stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $user_stmt->execute([$user_id]);
        
        $_SESSION['success'] = "Doctor deleted successfully";
    } else {
        $_SESSION['error'] = "Failed to delete doctor";
    }
}

header("Location: view_doctors.php");
exit();
?>