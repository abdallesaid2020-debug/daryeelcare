```php
<?php
// pages/admin/appointments/view.php

require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';

require_role('admin');

$id = (int)($_GET['id'] ?? 0);

if ($id <= 0) {
    redirect(BASE_URL . '/pages/admin/appointments/index.php');
}

$stmt = $pdo->prepare("
    SELECT
        a.*,
        patient.full_name AS patient_name,
        patient.phone AS patient_phone,
        doctor.full_name AS doctor_name,
        d.specialization,
        dep.name AS department_name,
        v.id AS visit_id,
        v.diagnosis,
        v.prescription,
        v.notes,
        v.created_at AS visit_date
    FROM appointments a
    JOIN patients p ON p.id = a.patient_id
    JOIN users patient ON patient.id = p.user_id
    JOIN doctors d ON d.id = a.doctor_id
    JOIN users doctor ON doctor.id = d.user_id
    JOIN departments dep ON dep.id = d.department_id
    LEFT JOIN visits v ON v.appointment_id = a.id
    WHERE a.id = ?
");

$stmt->execute([$id]);
$appointment = $stmt->fetch(PDO::FETCH_ASSOC);

$pageTitle = 'Appointment Details';

require_once __DIR__ . '/../../../includes/header.php';
?>

<div class="container">

    <h2>Appointment Details</h2>

    <?php if (!$appointment): ?>

        <div class="alert alert-warning">
            Appointment not found.
        </div>

    <?php else: ?>

        <h4>Patient Information</h4>

        <p><strong>Name:</strong> <?= e($appointment['patient_name']) ?></p>
        <p><strong>Phone:</strong> <?= e($appointment['patient_phone'] ?? '') ?></p>

        <hr>

        <h4>Doctor Information</h4>

        <p><strong>Doctor:</strong> <?= e($appointment['doctor_name']) ?></p>
        <p><strong>Specialization:</strong> <?= e($appointment['specialization']) ?></p>
        <p><strong>Department:</strong> <?= e($appointment['department_name']) ?></p>

        <hr>

        <h4>Appointment Information</h4>

        <p><strong>Date:</strong> <?= e($appointment['appointment_date']) ?></p>
        <p><strong>Time:</strong> <?= e($appointment['appointment_time']) ?></p>
        <p><strong>Reason:</strong> <?= e($appointment['reason'] ?? '') ?></p>
        <p><strong>Status:</strong> <?= e(ucfirst($appointment['status'])) ?></p>

        <hr>

        <h4>Visit Information</h4>

        <?php if (!empty($appointment['visit_id'])): ?>

            <p><strong>Diagnosis:</strong> <?= e($appointment['diagnosis']) ?></p>
            <p><strong>Prescription:</strong> <?= e($appointment['prescription']) ?></p>
            <p><strong>Notes:</strong> <?= e($appointment['notes'] ?? '') ?></p>
            <p><strong>Visit Date:</strong> <?= e($appointment['visit_date']) ?></p>

            <a class="btn btn-success"
               href="<?= BASE_URL ?>/pages/admin/appointments/lab-results.php?visit=<?= (int)$appointment['visit_id'] ?>">
                View Lab Results
            </a>

        <?php else: ?>

            <div class="alert alert-info">
                No visit recorded yet.
            </div>

        <?php endif; ?>

    <?php endif; ?>

    <br><br>

    <a class="btn btn-secondary"
       href="<?= BASE_URL ?>/pages/admin/appointments/index.php">
        Back to Appointments
    </a>

</div>

<?php require_once __DIR__ . '/../../../includes/footer.php'; ?>
```