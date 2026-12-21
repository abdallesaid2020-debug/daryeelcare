```php
<?php
// pages/admin/appointments/today.php

require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';

require_role('admin');

$today = date('Y-m-d');

// Total appointments today
$stmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM appointments
    WHERE appointment_date = ?
");
$stmt->execute([$today]);
$totalAppointments = (int)$stmt->fetchColumn();

// Completed appointments today
$stmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM appointments
    WHERE appointment_date = ?
    AND status = 'completed'
");
$stmt->execute([$today]);
$completed = (int)$stmt->fetchColumn();

// Cancelled appointments today
$stmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM appointments
    WHERE appointment_date = ?
    AND status = 'cancelled'
");
$stmt->execute([$today]);
$cancelled = (int)$stmt->fetchColumn();

// No-show appointments today
$stmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM appointments
    WHERE appointment_date = ?
    AND status = 'no_show'
");
$stmt->execute([$today]);
$noShows = (int)$stmt->fetchColumn();

// Today's appointment list
$stmt = $pdo->prepare("
    SELECT
        a.id,
        a.appointment_time,
        a.status,
        patient.full_name AS patient_name,
        doctor.full_name AS doctor_name
    FROM appointments a
    JOIN patients p ON p.id = a.patient_id
    JOIN users patient ON patient.id = p.user_id
    JOIN doctors d ON d.id = a.doctor_id
    JOIN users doctor ON doctor.id = d.user_id
    WHERE a.appointment_date = ?
    ORDER BY a.appointment_time ASC
");
$stmt->execute([$today]);
$appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Today in Numbers';

require_once __DIR__ . '/../../../includes/header.php';
?>

<div class="container">

    <h2>Today in Numbers</h2>

    <p>
        Appointment statistics for
        <strong><?= e($today) ?></strong>
    </p>

    <div class="tiles">

        <div class="tile">
            <b>Today's Appointments</b>
            <h2><?= $totalAppointments ?></h2>
        </div>

        <div class="tile">
            <b>Completed Visits</b>
            <h2><?= $completed ?></h2>
        </div>

        <div class="tile">
            <b>Cancelled Appointments</b>
            <h2><?= $cancelled ?></h2>
        </div>

        <div class="tile">
            <b>No-shows</b>
            <h2><?= $noShows ?></h2>
        </div>

    </div>

    <h3>Today's Appointment List</h3>

    <?php if (empty($appointments)): ?>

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
                        <th>Doctor</th>
                        <th>Time</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($appointments as $appointment): ?>

                        <tr>
                            <td><?= e($appointment['id']) ?></td>
                            <td><?= e($appointment['patient_name']) ?></td>
                            <td><?= e($appointment['doctor_name']) ?></td>
                            <td><?= e($appointment['appointment_time']) ?></td>
                            <td><?= e(ucfirst($appointment['status'])) ?></td>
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