```php
<?php
// pages/doctor/visit.php

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';

require_role('doctor');

$appointmentId = (int)($_GET['appointment'] ?? $_POST['appointment_id'] ?? 0);
$error = '';
$appointment = null;

// Find logged-in doctor
$doctorStmt = $pdo->prepare("
    SELECT id
    FROM doctors
    WHERE user_id = ?
");
$doctorStmt->execute([$_SESSION['user_id']]);
$doctor = $doctorStmt->fetch(PDO::FETCH_ASSOC);

if (!$doctor || $appointmentId <= 0) {
    redirect('/pages/doctor/appointments.php');
}

// Get appointment
$stmt = $pdo->prepare("
    SELECT
        a.id,
        a.patient_id,
        a.appointment_date,
        a.appointment_time,
        a.reason,
        a.status,
        u.full_name AS patient_name
    FROM appointments a
    JOIN patients p ON p.id = a.patient_id
    JOIN users u ON u.id = p.user_id
    WHERE a.id = ?
      AND a.doctor_id = ?
");

$stmt->execute([$appointmentId, $doctor['id']]);
$appointment = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$appointment) {
    redirect('/pages/doctor/appointments.php');
}

// Check existing visit
$checkVisit = $pdo->prepare("
    SELECT id
    FROM visits
    WHERE appointment_id = ?
");
$checkVisit->execute([$appointmentId]);
$existingVisit = $checkVisit->fetch(PDO::FETCH_ASSOC);

// Process form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    check_csrf();

    $diagnosis = trim($_POST['diagnosis'] ?? '');
    $prescription = trim($_POST['prescription'] ?? '');
    $notes = trim($_POST['notes'] ?? '');

    if ($diagnosis === '' || $prescription === '') {

        $error = 'Diagnosis and prescription are required.';

    } elseif ($appointment['status'] !== 'booked' || $existingVisit) {

        $error = 'This appointment has already been completed or recorded.';

    } else {

        try {

            $pdo->beginTransaction();

            // Lock appointment
            $lock = $pdo->prepare("
                SELECT id, status
                FROM appointments
                WHERE id = ? AND doctor_id = ?
                FOR UPDATE
            ");

            $lock->execute([$appointmentId, $doctor['id']]);
            $lockedAppointment = $lock->fetch(PDO::FETCH_ASSOC);

            if (!$lockedAppointment || $lockedAppointment['status'] !== 'booked') {
                throw new Exception('Appointment is no longer available.');
            }

            // Check duplicate visit
            $duplicate = $pdo->prepare("
                SELECT id
                FROM visits
                WHERE appointment_id = ?
            ");

            $duplicate->execute([$appointmentId]);

            if ($duplicate->fetch()) {
                throw new Exception('A visit has already been recorded.');
            }

            // Insert visit
            $insert = $pdo->prepare("
                INSERT INTO visits
                    (appointment_id, diagnosis, prescription, notes)
                VALUES (?, ?, ?, ?)
            ");

            $insert->execute([
                $appointmentId,
                $diagnosis,
                $prescription,
                $notes
            ]);

            // Update appointment
            $update = $pdo->prepare("
                UPDATE appointments
                SET status = 'completed'
                WHERE id = ? AND doctor_id = ?
            ");

            $update->execute([$appointmentId, $doctor['id']]);

            $pdo->commit();

            flash('success', 'Visit recorded successfully.');
            redirect('/pages/doctor/appointments.php');

        } catch (Throwable $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $error = $e->getMessage();
        }
    }
}

$pageTitle = 'Record a visit';

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="container">

    <h2>Record a Visit</h2>

    <div class="card p-3">

        <h4>Patient Information</h4>

        <p>
            <strong>Patient:</strong>
            <?= e($appointment['patient_name']) ?>
        </p>

        <p>
            <strong>Date:</strong>
            <?= e($appointment['appointment_date']) ?>
        </p>

        <p>
            <strong>Time:</strong>
            <?= e($appointment['appointment_time']) ?>
        </p>

        <p>
            <strong>Reason:</strong>
            <?= e($appointment['reason'] ?? '') ?>
        </p>

        <?php if ($error): ?>
            <div class="alert alert-danger">
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <?php if ($existingVisit || $appointment['status'] !== 'booked'): ?>

            <div class="alert alert-warning">
                This appointment has already been completed or recorded.
            </div>

        <?php else: ?>

            <form method="POST">

                <?= csrf_field() ?>

                <input
                    type="hidden"
                    name="appointment_id"
                    value="<?= e($appointmentId) ?>"
                >

                <div class="mb-3">
                    <label class="form-label">Diagnosis</label>
                    <textarea
                        name="diagnosis"
                        class="form-control"
                        rows="3"
                        required
                    ><?= e($_POST['diagnosis'] ?? '') ?></textarea>
                </div>

                <div class="mb-3">
                    <label class="form-label">Prescription</label>
                    <textarea
                        name="prescription"
                        class="form-control"
                        rows="3"
                        required
                    ><?= e($_POST['prescription'] ?? '') ?></textarea>
                </div>

                <div class="mb-3">
                    <label class="form-label">Notes</label>
                    <textarea
                        name="notes"
                        class="form-control"
                        rows="3"
                    ><?= e($_POST['notes'] ?? '') ?></textarea>
                </div>

                <button type="submit" class="btn btn-primary">
                    Save Visit
                </button>

                <a
                    href="<?= BASE_URL ?>/pages/doctor/appointments.php"
                    class="btn btn-secondary"
                >
                    Back
                </a>

            </form>

        <?php endif; ?>

    </div>

</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
```