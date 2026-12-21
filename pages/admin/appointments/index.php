```php
<?php
// pages/admin/appointments/index.php

require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';

require_role('admin');

$stmt = $pdo->query("
    SELECT
        a.id,
        a.appointment_date,
        a.appointment_time,
        a.reason,
        a.status,
        patient.full_name AS patient_name,
        doctor.full_name AS doctor_name,
        dep.name AS department_name
    FROM appointments a
    JOIN patients p ON p.id = a.patient_id
    JOIN users patient ON patient.id = p.user_id
    JOIN doctors d ON d.id = a.doctor_id
    JOIN users doctor ON doctor.id = d.user_id
    JOIN departments dep ON dep.id = d.department_id
    ORDER BY a.appointment_date DESC, a.appointment_time DESC
");

$appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Manage Appointments';

require_once __DIR__ . '/../../../includes/header.php';
?>

<div class="container">

    <h2>Manage Appointments</h2>
    <p>View all patient appointments.</p>

    <?php if (empty($appointments)): ?>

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
                        <th>Doctor</th>
                        <th>Department</th>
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
                            <td><?= e($appointment['doctor_name']) ?></td>
                            <td><?= e($appointment['department_name']) ?></td>
                            <td><?= e($appointment['appointment_date']) ?></td>
                            <td><?= e($appointment['appointment_time']) ?></td>
                            <td><?= e($appointment['reason'] ?? '') ?></td>
                            <td><?= e(ucfirst($appointment['status'])) ?></td>

                            <td>
                                <a class="btn btn-primary btn-sm"
                                   href="<?= BASE_URL ?>/pages/admin/appointments/view.php?id=<?= (int)$appointment['id'] ?>">
                                    View Details
                                </a>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    <?php endif; ?>

    <a class="btn btn-secondary"
       href="<?= BASE_URL ?>/pages/admin/dashboard.php">
        Back to Dashboard
    </a>

</div>

<?php require_once __DIR__ . '/../../../includes/footer.php'; ?>
```