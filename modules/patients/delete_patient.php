<?php
require_once '../../includes/auth_check.php';
require_once '../../config/database.php';

if (!isset($_GET['id'])) {
    header("Location: view_patients.php");
    exit();
}

$id = $_GET['id'];

// Check if patient has appointments
$stmt = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE patient_id = ?");
$stmt->execute([$id]);
$appointment_count = $stmt->fetchColumn();

if ($appointment_count > 0) {
    $_SESSION['error'] = "Cannot delete patient. There are appointments associated with this patient.";
    header("Location: view_patients.php");
    exit();
}

$stmt = $pdo->prepare("DELETE FROM patients WHERE patient_id = ?");
if ($stmt->execute([$id])) {
    $_SESSION['success'] = "Patient deleted successfully";
} else {
    $_SESSION['error'] = "Failed to delete patient";
}

header("Location: view_patients.php");
exit();
?>