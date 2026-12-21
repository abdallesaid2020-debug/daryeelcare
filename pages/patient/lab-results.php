<?php
// pages/patient/lab-results.php

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';

require_role('patient');

$user = current_user();

// Find the logged-in patient's lab results only
$stmt = $pdo->prepare("
    SELECT
        lr.id,
        lr.test_name,
        lr.result,
        lr.file_path,
        lr.created_at,
        v.diagnosis,
        a.appointment_date,
        du.full_name AS doctor_name
    FROM lab_results lr
    INNER JOIN visits v ON v.id = lr.visit_id
    INNER JOIN appointments a ON a.id = v.appointment_id
    INNER JOIN patients p ON p.id = a.patient_id
    INNER JOIN doctors d ON d.id = a.doctor_id
    INNER JOIN users du ON du.id = d.user_id
    WHERE p.user_id = ?
    ORDER BY lr.created_at DESC
");

$stmt->execute([$user['id']]);
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'My Lab Results';

require __DIR__ . '/../../includes/header.php';
?>

<section class="card">
    <h2>My Laboratory Results</h2>
    <p>View your laboratory tests and results.</p>

    <?php if (!$results): ?>

        <p>No laboratory results available yet.</p>

    <?php else: ?>

        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Test Name</th>
                        <th>Result</th>
                        <th>Doctor</th>
                        <th>Appointment Date</th>
                        <th>Date Added</th>
                        <th>Attachment</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($results as $result): ?>
                        <tr>
                            <td><?= e($result['test_name']) ?></td>

                            <td><?= nl2br(e($result['result'])) ?></td>

                            <td><?= e($result['doctor_name']) ?></td>

                            <td><?= e($result['appointment_date']) ?></td>

                            <td><?= e($result['created_at']) ?></td>

                            <td>
                                <?php if (!empty($result['file_path'])): ?>
                                    <a href="<?= BASE_URL ?>/<?= e(ltrim($result['file_path'], '/')) ?>"
                                       target="_blank"
                                       rel="noopener">
                                        View File
                                    </a>
                                <?php else: ?>
                                    No file
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    <?php endif; ?>
</section>

<p>
    <a href="<?= BASE_URL ?>/pages/patient/dashboard.php">
        Back to Dashboard
    </a>
</p>

<?php require __DIR__ . '/../../includes/footer.php'; ?>