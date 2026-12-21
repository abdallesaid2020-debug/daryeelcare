```php
<?php
// pages/doctor/lab-result.php

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';

require_role('doctor');

$visitId = (int)($_GET['visit'] ?? $_POST['visit_id'] ?? 0);
$error = '';
$success = '';

if ($visitId <= 0) {
    redirect('/pages/doctor/today.php');
}

// Find logged-in doctor
$doctorStmt = $pdo->prepare("
    SELECT id FROM doctors WHERE user_id = ?
");
$doctorStmt->execute([$_SESSION['user_id']]);
$doctor = $doctorStmt->fetch(PDO::FETCH_ASSOC);

if (!$doctor) {
    redirect('/pages/doctor/today.php');
}

// Confirm this visit belongs to this doctor
$stmt = $pdo->prepare("
    SELECT
        v.id,
        u.full_name AS patient_name
    FROM visits v
    JOIN appointments a ON a.id = v.appointment_id
    JOIN patients p ON p.id = a.patient_id
    JOIN users u ON u.id = p.user_id
    WHERE v.id = ?
      AND a.doctor_id = ?
");
$stmt->execute([$visitId, $doctor['id']]);
$visit = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$visit) {
    redirect('/pages/doctor/today.php');
}

// Process form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    check_csrf();

    $testName = trim($_POST['test_name'] ?? '');
    $result = trim($_POST['result'] ?? '');
    $filePath = null;

    if ($testName === '' || $result === '') {

        $error = 'Test name and result are required.';

    } else {

        try {

            // Optional file upload
            if (isset($_FILES['lab_file']) &&
                $_FILES['lab_file']['error'] !== UPLOAD_ERR_NO_FILE) {

                $file = $_FILES['lab_file'];

                // 1. Check upload error
                if ($file['error'] !== UPLOAD_ERR_OK) {
                    throw new Exception('File upload failed.');
                }

                // 2. Check file size (maximum 5 MB)
                if ($file['size'] > 5 * 1024 * 1024) {
                    throw new Exception('File must not exceed 5 MB.');
                }

                // 3. Check real file type
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime = $finfo->file($file['tmp_name']);

                $allowedTypes = [
                    'application/pdf' => 'pdf',
                    'image/jpeg' => 'jpg',
                    'image/png' => 'png'
                ];

                if (!isset($allowedTypes[$mime])) {
                    throw new Exception('Only PDF, JPG and PNG files are allowed.');
                }

                // 4. Generate a random filename
                $newName = bin2hex(random_bytes(16))
                    . '.' . $allowedTypes[$mime];

                // 5. Ensure uploads folder exists
                $uploadDir = __DIR__ . '/../../uploads/lab-results/';

                if (!is_dir($uploadDir)) {
                    if (!mkdir($uploadDir, 0755, true)) {
                        throw new Exception('Could not create upload folder.');
                    }
                }

                if (!is_writable($uploadDir)) {
                    throw new Exception('Upload folder is not writable.');
                }

                $destination = $uploadDir . $newName;

                if (!move_uploaded_file($file['tmp_name'], $destination)) {
                    throw new Exception('Could not save uploaded file.');
                }

                $filePath = 'uploads/lab-results/' . $newName;
            }

            // Save lab result
            $insert = $pdo->prepare("
                INSERT INTO lab_results
                    (visit_id, test_name, result, file_path)
                VALUES (?, ?, ?, ?)
            ");

            $insert->execute([
                $visitId,
                $testName,
                $result,
                $filePath
            ]);

            $success = 'Lab result saved successfully.';

        } catch (Throwable $e) {

            // Remove uploaded file if database save fails
            if ($filePath !== null) {
                $savedFile = __DIR__ . '/../../' . $filePath;

                if (is_file($savedFile)) {
                    unlink($savedFile);
                }
            }

            $error = $e->getMessage();
        }
    }
}

$pageTitle = 'Add Lab Result';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="container">

    <h2>Add Lab Result</h2>

    <div class="card p-3">

        <h4>Patient: <?= e($visit['patient_name']) ?></h4>

        <?php if ($error): ?>
            <div class="alert alert-danger">
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success">
                <?= e($success) ?>
            </div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">

            <?= csrf_field() ?>

            <input
                type="hidden"
                name="visit_id"
                value="<?= (int)$visitId ?>"
            >

            <div class="mb-3">
                <label class="form-label">Test Name</label>

                <input
                    type="text"
                    name="test_name"
                    class="form-control"
                    required
                    value="<?= e($_POST['test_name'] ?? '') ?>"
                >
            </div>

            <div class="mb-3">
                <label class="form-label">Result</label>

                <textarea
                    name="result"
                    class="form-control"
                    rows="4"
                    required
                ><?= e($_POST['result'] ?? '') ?></textarea>
            </div>

            <div class="mb-3">
                <label class="form-label">
                    Upload PDF or Photo (Optional)
                </label>

                <input
                    type="file"
                    name="lab_file"
                    class="form-control"
                    accept=".pdf,.jpg,.jpeg,.png"
                >

                <small class="text-muted">
                    Maximum size: 5 MB. Allowed: PDF, JPG, PNG.
                </small>
            </div>

            <button type="submit" class="btn btn-primary">
                Save Lab Result
            </button>

            <a
                href="<?= BASE_URL ?>/pages/doctor/today.php"
                class="btn btn-secondary"
            >
                Back
            </a>

        </form>

    </div>

</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
```