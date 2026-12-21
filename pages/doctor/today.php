```php
<?php
// pages/doctor/today.php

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
            u.phone AS patient_phone
        FROM appointments a
        JOIN patients p ON p.id = a.patient_id
        JOIN users u ON u.id = p.user_id
        WHERE a.doctor_id = ?
          AND a.appointment_date = CURDATE()
        ORDER BY a.appointment_time ASC
    ");

    $stmt->execute([$doctor['id']]);
    $appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$pageTitle = "Today's Appointments";
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="container">

    <h2>Today's Appointments</h2>

    <p>
        Date: <?= e(date('Y-m-d')) ?>
    </p>

    <?php if (!$doctor): ?>

        <div class="alert alert-warning">
            Your doctor account was not found.
        </div>

    <?php elseif (empty($appointments)): ?>

        <div class="alert alert-info">
            No appointments scheduled for today.
        </div>

    <?php else: ?>

        <div class="table-responsive">

            <table class="table table-bordered table-striped">

                <thead>
                    <tr>
                        <th>#</th>
                        <th>Patient</th>
                        <th>Phone</th>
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

                            <td><?= e($appointment['appointment_time']) ?></td>

                            <td><?= e($appointment['reason'] ?? '') ?></td>

                            <td><?= e(ucfirst($appointment['status'])) ?></td>

                            <td>
                                <?php if ($appointment['status'] === 'booked'): ?>

                                    <a
                                        class="btn btn-primary btn-sm"
                                        href="<?= BASE_URL ?>/pages/doctor/visit.php?appointment=<?= (int)$appointment['id'] ?>"
                                    >
                                        Record
                                    </a>

                                <?php else: ?>

                                    <span class="text-muted">
                                        Completed
                                    </span>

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