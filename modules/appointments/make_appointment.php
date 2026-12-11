<?php
require_once '../../includes/auth_check.php';
require_once '../../config/database.php';

$patients = $pdo->query("SELECT patient_id, first_name, last_name FROM patients ORDER BY first_name")->fetchAll(PDO::FETCH_ASSOC);
$doctors = $pdo->query("SELECT doctor_id, first_name, last_name, specialization FROM doctors WHERE availability = 'Available' ORDER BY first_name")->fetchAll(PDO::FETCH_ASSOC);

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $patient_id = (int)($_POST['patient_id'] ?? 0);
    $doctor_id = (int)($_POST['doctor_id'] ?? 0);
    $appointment_date = $_POST['appointment_date'] ?? '';
    $appointment_time = $_POST['appointment_time'] ?? '';
    $reason = trim($_POST['reason'] ?? '');

    $stmt = $pdo->prepare("SELECT appointment_id FROM appointments WHERE doctor_id = ? AND appointment_date = ? AND appointment_time = ? AND status != 'Cancelled'");
    $stmt->execute([$doctor_id, $appointment_date, $appointment_time]);

    if ($stmt->rowCount() > 0) {
        $error = "Doctor is already booked at the selected date and time. Please choose another slot.";
    } else {
        $stmt = $pdo->prepare("INSERT INTO appointments (patient_id, doctor_id, appointment_date, appointment_time, reason, created_by) VALUES (?, ?, ?, ?, ?, ?)");
        if ($stmt->execute([$patient_id, $doctor_id, $appointment_date, $appointment_time, $reason, $_SESSION['user_id']])) {
            $_SESSION['success'] = "Appointment scheduled successfully.";
            header("Location: view_appointments.php");
            exit();
        } else {
            $error = "Failed to schedule appointment.";
        }
    }
}

$page_title = 'New Appointment';
include '../../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Schedule Appointment</h1>
        <p class="page-subtitle">Book a consultation between a registered patient and an available doctor.</p>
    </div>
    <a href="view_appointments.php" class="btn btn-light"><i class="fas fa-arrow-left me-1"></i>Back to Appointments</a>
</div>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title"><i class="fas fa-calendar-plus text-primary me-2"></i>Appointment Details</h5>
            </div>
            <div class="card-body">
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo e($error); ?></div>
                <?php endif; ?>

                <form method="POST" action="" class="needs-validation" novalidate>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="patient_id" class="form-label">Patient *</label>
                            <select class="form-select" id="patient_id" name="patient_id" required>
                                <option value="">Select Patient</option>
                                <?php foreach ($patients as $patient): ?>
                                    <option value="<?php echo (int)$patient['patient_id']; ?>">
                                        <?php echo e($patient['first_name'] . ' ' . $patient['last_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="doctor_id" class="form-label">Doctor *</label>
                            <select class="form-select" id="doctor_id" name="doctor_id" required>
                                <option value="">Select Available Doctor</option>
                                <?php foreach ($doctors as $doctor): ?>
                                    <option value="<?php echo (int)$doctor['doctor_id']; ?>">
                                        Dr. <?php echo e($doctor['first_name'] . ' ' . $doctor['last_name'] . ' (' . $doctor['specialization'] . ')'); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="appointment_date" class="form-label">Appointment Date *</label>
                            <input type="date" class="form-control" id="appointment_date" name="appointment_date" min="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="appointment_time" class="form-label">Appointment Time *</label>
                            <input type="time" class="form-control" id="appointment_time" name="appointment_time" min="09:00" max="17:00" required>
                            <small class="text-muted">Clinic hours: 9:00 AM – 5:00 PM</small>
                        </div>
                        <div class="col-12">
                            <label for="reason" class="form-label">Reason for Visit *</label>
                            <textarea class="form-control" id="reason" name="reason" rows="3" placeholder="Briefly describe symptoms or consultation purpose..." required></textarea>
                        </div>
                    </div>
                    <div class="mt-4 d-flex gap-2">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-calendar-check me-1"></i>Confirm Booking</button>
                        <a href="view_appointments.php" class="btn btn-light">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>
