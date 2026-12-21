```php
<?php
// pages/doctor/appointments.php

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';

require_role('doctor');

// Find logged-in doctor
$doctorStmt = $pdo->prepare("
    SELECT id
    FROM doctors
    WHERE user_id = ?
");

$doctorStmt->execute([$_SESSION['user_id']]);
$doctor = $doctorStmt->fetch(PDO::FETCH_ASSOC);

$appointments = [];

if ($doctor) {
    $stmt = $pdo->prepare("
        SELECT
            a.id,
            a.appointment_date,
            a.appointment_time,
            a.reason,
            a.status,
            u.full_name AS patient_name,
            u.phone AS patient_phone,
            v.id AS visit_id
        FROM appointments a
        JOIN patients p ON p.id = a.patient_id
        JOIN users u ON u.id = p.user_id
        LEFT JOIN visits v ON v.appointment_id = a.id
        WHERE a.doctor_id = ?
        ORDER BY a.appointment_date DESC,
                 a.appointment_time DESC
    ");

    $stmt->execute([$doctor['id']]);
    $appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$pageTitle = 'My Appointments';

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="container">

    <h2>My Appointments</h2>
    <p>View appointments booked with you.</p>

    <?php if (!$doctor): ?>

        <div class="alert alert-warning">
            Your doctor account was not found.
        </div>

    <?php elseif (empty($appointments)): ?>

        <div class="alert alert-info">
            No appointments available yet.
        </div>

    <?php else: ?>

        <div class="table-responsive">

            <table class="table table-bordered table-striped">

                <thead>
                    <tr>
                        <th>#</th>
                        <th>Patient</th>
                        <th>Phone</th>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Reason</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($appointments as $appointment): ?>

                        <tr>
                            <td><?= e($appointment['id']) ?></td>

                            <td><?= e($appointment['patient_name']) ?></td>

                            <td><?= e($appointment['patient_phone'] ?? '') ?></td>

                            <td><?= e($appointment['appointment_date']) ?></td>

                            <td><?= e($appointment['appointment_time']) ?></td>

                            <td><?= e($appointment['reason'] ?? '') ?></td>

                            <td><?= e(ucfirst($appointment['status'])) ?></td>

                            <td>
                                <?php if ($appointment['status'] === 'booked'): ?>

                                    <a class="btn btn-primary btn-sm"
                                       href="<?= BASE_URL ?>/pages/doctor/visit.php?appointment=<?= (int)$appointment['id'] ?>">
                                        Record
                                    </a>

                                <?php elseif (!empty($appointment['visit_id'])): ?>

                                    <a class="btn btn-success btn-sm"
                                       href="<?= BASE_URL ?>/pages/doctor/lab-result.php?visit=<?= (int)$appointment['visit_id'] ?>">
                                        Lab Results
                                    </a>

                                <?php else: ?>

                                    -

                                <?php endif; ?>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    <?php endif; ?>

</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
```