```php
<?php
// pages/admin/appointments/lab-results.php

require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';

require_role('admin');

$visitId = (int)($_GET['visit'] ?? 0);

if ($visitId <= 0) {
    redirect(BASE_URL . '/pages/admin/appointments/index.php');
}

// Get visit and patient information
$stmt = $pdo->prepare("
    SELECT
        v.id AS visit_id,
        v.diagnosis,
        v.prescription,
        v.created_at AS visit_date,
        patient.full_name AS patient_name,
        doctor.full_name AS doctor_name,
        a.appointment_date
    FROM visits v
    JOIN appointments a ON a.id = v.appointment_id
    JOIN patients p ON p.id = a.patient_id
    JOIN users patient ON patient.id = p.user_id
    JOIN doctors d ON d.id = a.doctor_id
    JOIN users doctor ON doctor.id = d.user_id
    WHERE v.id = ?
");

$stmt->execute([$visitId]);
$visit = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$visit) {
    redirect(BASE_URL . '/pages/admin/appointments/index.php');
}

// Get lab results
$stmt = $pdo->prepare("
    SELECT id, test_name, result, file_path, created_at
    FROM lab_results
    WHERE visit_id = ?
    ORDER BY created_at DESC
");

$stmt->execute([$visitId]);
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Lab Results';

require_once __DIR__ . '/../../../includes/header.php';
?>

<div class="container">

    <h2>Lab Results</h2>

    <div class="card mb-3">
        <div class="card-body">
            <h4>Patient Information</h4>

            <p><strong>Patient:</strong>
                <?= e($visit['patient_name']) ?>
            </p>

            <p><strong>Doctor:</strong>
                <?= e($visit['doctor_name']) ?>
            </p>

            <p><strong>Appointment Date:</strong>
                <?= e($visit['appointment_date']) ?>
            </p>

            <p><strong>Diagnosis:</strong>
                <?= e($visit['diagnosis']) ?>
            </p>

            <p><strong>Prescription:</strong>
                <?= nl2br(e($visit['prescription'])) ?>
            </p>
        </div>
    </div>

    <h4>Laboratory Test Results</h4>

    <?php if (empty($results)): ?>

        <div class="alert alert-info">
            No lab results available for this visit yet.
        </div>

    <?php else: ?>

        <?php foreach ($results as $result): ?>

            <div class="card mb-3">
                <div class="card-body">

                    <h5><?= e($result['test_name']) ?></h5>

                    <p>
                        <strong>Result:</strong><br>
                        <?= nl2br(e($result['result'])) ?>
                    </p>

                    <p>
                        <strong>Date:</strong>
                        <?= e($result['created_at']) ?>
                    </p>

                    <?php if (!empty($result['file_path'])): ?>

                        <a class="btn btn-success btn-sm"
                           href="<?= BASE_URL ?>/<?= e($result['file_path']) ?>"
                           target="_blank">
                            View Uploaded File
                        </a>

                    <?php endif; ?>

                </div>
            </div>

        <?php endforeach; ?>

    <?php endif; ?>

    <a class="btn btn-secondary"
       href="<?= BASE_URL ?>/pages/admin/appointments/view.php?id=<?= (int)$visitId ?>">
        Back
    </a>

</div>

<?php require_once __DIR__ . '/../../../includes/footer.php'; ?>
```