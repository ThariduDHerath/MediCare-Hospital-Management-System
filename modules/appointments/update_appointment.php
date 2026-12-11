<?php
require_once '../../includes/auth_check.php';
require_once '../../config/database.php';

if (!isset($_GET['id'])) {
    header("Location: view_appointments.php");
    exit();
}

$id = (int)$_GET['id'];
$stmt = $pdo->prepare("
    SELECT a.*, p.first_name as p_fname, p.last_name as p_lname,
           d.first_name as d_fname, d.last_name as d_lname
    FROM appointments a
    JOIN patients p ON a.patient_id = p.patient_id
    JOIN doctors d ON a.doctor_id = d.doctor_id
    WHERE a.appointment_id = ?
");
$stmt->execute([$id]);
$appointment = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$appointment) {
    header("Location: view_appointments.php");
    exit();
}

$patients = $pdo->query("SELECT patient_id, first_name, last_name FROM patients ORDER BY first_name")->fetchAll(PDO::FETCH_ASSOC);
$doctors = $pdo->query("SELECT doctor_id, first_name, last_name, specialization FROM doctors ORDER BY first_name")->fetchAll(PDO::FETCH_ASSOC);

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $patient_id = (int)($_POST['patient_id'] ?? 0);
    $doctor_id = (int)($_POST['doctor_id'] ?? 0);
    $appointment_date = $_POST['appointment_date'] ?? '';
    $appointment_time = $_POST['appointment_time'] ?? '';
    $reason = trim($_POST['reason'] ?? '');
    $status = $_POST['status'] ?? 'Pending';

    $stmt = $pdo->prepare("SELECT appointment_id FROM appointments WHERE doctor_id = ? AND appointment_date = ? AND appointment_time = ? AND appointment_id != ? AND status != 'Cancelled'");
    $stmt->execute([$doctor_id, $appointment_date, $appointment_time, $id]);

    if ($stmt->rowCount() > 0) {
        $error = "Doctor is not available at the selected time. Please choose another time.";
    } else {
        $stmt = $pdo->prepare("UPDATE appointments SET patient_id = ?, doctor_id = ?, appointment_date = ?, appointment_time = ?, reason = ?, status = ? WHERE appointment_id = ?");
        if ($stmt->execute([$patient_id, $doctor_id, $appointment_date, $appointment_time, $reason, $status, $id])) {
            $_SESSION['success'] = "Appointment updated successfully.";
            header("Location: view_appointments.php");
            exit();
        } else {
            $error = "Failed to update appointment.";
        }
    }
}

$page_title = 'Update Appointment';
include '../../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Update Appointment #<?php echo $id; ?></h1>
        <p class="page-subtitle">Modify schedule, assigned doctor, or appointment status.</p>
    </div>
    <a href="view_appointments.php" class="btn btn-light"><i class="fas fa-arrow-left me-1"></i>Back to Appointments</a>
</div>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title"><i class="fas fa-edit text-primary me-2"></i>Appointment Details</h5>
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
                                <?php foreach ($patients as $patient): ?>
                                    <option value="<?php echo (int)$patient['patient_id']; ?>" <?php echo $patient['patient_id'] == $appointment['patient_id'] ? 'selected' : ''; ?>>
                                        <?php echo e($patient['first_name'] . ' ' . $patient['last_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="doctor_id" class="form-label">Doctor *</label>
                            <select class="form-select" id="doctor_id" name="doctor_id" required>
                                <?php foreach ($doctors as $doctor): ?>
                                    <option value="<?php echo (int)$doctor['doctor_id']; ?>" <?php echo $doctor['doctor_id'] == $appointment['doctor_id'] ? 'selected' : ''; ?>>
                                        Dr. <?php echo e($doctor['first_name'] . ' ' . $doctor['last_name'] . ' (' . $doctor['specialization'] . ')'); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="appointment_date" class="form-label">Date *</label>
                            <input type="date" class="form-control" id="appointment_date" name="appointment_date" data-allow-past="1"
                                   value="<?php echo e($appointment['appointment_date']); ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label for="appointment_time" class="form-label">Time *</label>
                            <input type="time" class="form-control" id="appointment_time" name="appointment_time"
                                   value="<?php echo e(substr($appointment['appointment_time'], 0, 5)); ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label for="status" class="form-label">Status *</label>
                            <select class="form-select" id="status" name="status" required>
                                <?php foreach (['Pending', 'Confirmed', 'Completed', 'Cancelled'] as $st): ?>
                                    <option value="<?php echo $st; ?>" <?php echo $appointment['status'] === $st ? 'selected' : ''; ?>><?php echo $st; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label for="reason" class="form-label">Reason for Visit *</label>
                            <textarea class="form-control" id="reason" name="reason" rows="3" required><?php echo e($appointment['reason']); ?></textarea>
                        </div>
                    </div>
                    <div class="mt-4 d-flex gap-2">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>Save Changes</button>
                        <a href="view_appointments.php" class="btn btn-light">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>
