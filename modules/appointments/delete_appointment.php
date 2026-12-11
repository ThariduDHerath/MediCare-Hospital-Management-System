<?php
require_once '../../includes/auth_check.php';
require_once '../../config/database.php';

if (!isset($_GET['id'])) {
    header("Location: view_appointments.php");
    exit();
}

$id = $_GET['id'];
$stmt = $pdo->prepare("DELETE FROM appointments WHERE appointment_id = ?");
if ($stmt->execute([$id])) {
    $_SESSION['success'] = "Appointment deleted successfully";
} else {
    $_SESSION['error'] = "Failed to delete appointment";
}

header("Location: view_appointments.php");
exit();
?>