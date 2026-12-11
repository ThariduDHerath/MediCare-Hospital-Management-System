<?php
require_once '../../includes/auth_check.php';
require_once '../../config/database.php';

if (!isset($_GET['id'])) {
    header("Location: view_receptionists.php");
    exit();
}

$id = $_GET['id'];

// Get user_id before deleting
$stmt = $pdo->prepare("SELECT user_id FROM receptionists WHERE receptionist_id = ?");
$stmt->execute([$id]);
$receptionist = $stmt->fetch();
$user_id = $receptionist['user_id'];

// Check if receptionist has created appointments
$appt_stmt = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE created_by = ?");
$appt_stmt->execute([$id]);
$appointment_count = $appt_stmt->fetchColumn();

if ($appointment_count > 0) {
    $_SESSION['error'] = "Cannot delete receptionist. There are appointments created by this receptionist.";
} else {
    $stmt = $pdo->prepare("DELETE FROM receptionists WHERE receptionist_id = ?");
    if ($stmt->execute([$id])) {
        // Delete user account
        $user_stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $user_stmt->execute([$user_id]);
        
        $_SESSION['success'] = "Receptionist deleted successfully";
    } else {
        $_SESSION['error'] = "Failed to delete receptionist";
    }
}

header("Location: view_receptionists.php");
exit();
?>