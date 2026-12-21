```php
<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';

require_role('patient');

$userId = $_SESSION['user_id'];

// Get Patient ID
$stmt = $pdo->prepare("SELECT id FROM patients WHERE user_id = ?");
$stmt->execute([$userId]);
$patient = $stmt->fetch(PDO::FETCH_ASSOC);

$appointments = [];

if ($patient) {
    $stmt = $pdo->prepare("
        SELECT
            a.id,
            a.appointment_date,
            a.appointment_time,
            a.status,
            a.reason,
            a.cancel_reason,
            u.full_name AS doctor_name,
            d.specialization
        FROM appointments a
        JOIN doctors d ON d.id = a.doctor_id
        JOIN users u ON u.id = d.user_id
        WHERE a.patient_id = ?
        ORDER BY a.appointment_date DESC, a.appointment_time DESC
    ");

    $stmt->execute([$patient['id']]);
    $appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$pageTitle = 'My appointments';
require __DIR__ . '/../../includes/header.php';
?>

<div class="page-head">
    <h1>My appointments</h1>

    <a href="<?= BASE_URL ?>/pages/patient/book.php"
       class="btn btn-primary">
        Book appointment
    </a>
</div>

<div class="card">
    <h2>My appointments</h2>

    <?php if (!$patient): ?>

        <p>Patient profile not found.</p>

    <?php elseif (empty($appointments)): ?>

        <p>You have no appointments yet.</p>

    <?php else: ?>

        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Doctor</th>
                        <th>Specialization</th>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($appointments as $appointment): ?>

                        <?php
                        $upcoming = $appointment['appointment_date'] >= date('Y-m-d');
                        $booked = strtolower($appointment['status']) === 'booked';
                        ?>

                        <tr>
                            <td><?= e($appointment['doctor_name']) ?></td>

                            <td><?= e($appointment['specialization']) ?></td>

                            <td><?= e($appointment['appointment_date']) ?></td>

                            <td><?= e($appointment['appointment_time']) ?></td>

                            <td><?= e(ucfirst($appointment['status'])) ?></td>

                            <td>
                                <?php if ($upcoming && $booked): ?>

                                    <form method="POST"
                                          action="<?= BASE_URL ?>/pages/patient/cancel.php">

                                        <?= csrf_field() ?>

                                        <input type="hidden"
                                               name="appointment_id"
                                               value="<?= e($appointment['id']) ?>">

                                        <input type="text"
                                               name="cancel_reason"
                                               placeholder="Reason for cancellation"
                                               required>

                                        <button type="submit"
                                                class="btn btn-danger"
                                                onclick="return confirm('Cancel this appointment?')">
                                            Cancel
                                        </button>

                                    </form>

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

<?php require __DIR__ . '/../../includes/footer.php'; ?>
```