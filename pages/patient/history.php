
<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';

require_role('patient');

$userId = $_SESSION['user_id'];

// Get patient ID
$stmt = $pdo->prepare("SELECT id FROM patients WHERE user_id = ?");
$stmt->execute([$userId]);
$patient = $stmt->fetch(PDO::FETCH_ASSOC);

$visits = [];

if ($patient) {
    $stmt = $pdo->prepare("
        SELECT
            v.id AS visit_id,
            v.diagnosis,
            v.prescription,
            v.notes,
            v.created_at,
            a.appointment_date,
            u.full_name AS doctor_name,
            d.specialization
        FROM visits v
        JOIN appointments a ON a.id = v.appointment_id
        JOIN doctors d ON d.id = a.doctor_id
        JOIN users u ON u.id = d.user_id
        WHERE a.patient_id = ?
        ORDER BY v.created_at DESC
    ");

    $stmt->execute([$patient['id']]);
    $visits = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Get lab results for each visit
$labStmt = $pdo->prepare("
    SELECT id, test_name, result, file_path, created_at
    FROM lab_results
    WHERE visit_id = ?
    ORDER BY created_at DESC
");

$pageTitle = 'My history';
require __DIR__ . '/../../includes/header.php';
?>

<div class="page-head">
    <h1>My Medical History</h1>
</div>

<div class="card">
    <h2>Past Visits</h2>

    <?php if (!$patient): ?>

        <p>Patient profile not found.</p>

    <?php elseif (empty($visits)): ?>

        <p>No medical history available yet.</p>

    <?php else: ?>

        <?php foreach ($visits as $visit): ?>

            <div class="card">
                <h3><?= e($visit['doctor_name']) ?></h3>

                <p>
                    <strong>Specialization:</strong>
                    <?= e($visit['specialization']) ?>
                </p>

                <p>
                    <strong>Date:</strong>
                    <?= e($visit['appointment_date']) ?>
                </p>

                <p>
                    <strong>Diagnosis:</strong>
                    <?= e($visit['diagnosis'] ?? '') ?>
                </p>

                <p>
                    <strong>Prescription:</strong>
                    <?= e($visit['prescription'] ?? '') ?>
                </p>

                <p>
                    <strong>Notes:</strong>
                    <?= e($visit['notes'] ?? '') ?>
                </p>

                <h4>Lab Results</h4>

                <?php
                $labStmt->execute([$visit['visit_id']]);
                $labResults = $labStmt->fetchAll(PDO::FETCH_ASSOC);
                ?>

                <?php if (empty($labResults)): ?>

                    <p>No lab results available.</p>

                <?php else: ?>

                    <table>
                        <thead>
                            <tr>
                                <th>Test Name</th>
                                <th>Result</th>
                                <th>Date</th>
                                <th>File</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php foreach ($labResults as $lab): ?>
                                <tr>
                                    <td><?= e($lab['test_name']) ?></td>
                                    <td><?= e($lab['result']) ?></td>
                                    <td><?= e($lab['created_at']) ?></td>
                                    <td>
                                        <?php if (!empty($lab['file_path'])): ?>
                                            <a href="<?= BASE_URL . '/' . ltrim($lab['file_path'], '/') ?>"
                                               target="_blank">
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

                <?php endif; ?>

            </div>

        <?php endforeach; ?>

    <?php endif; ?>
</div>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
