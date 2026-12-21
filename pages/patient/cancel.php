
<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';

require_role('patient');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/pages/patient/my-appointments.php');
}

check_csrf();

$patientStmt = $pdo->prepare(
    "SELECT id FROM patients WHERE user_id = ?"
);
$patientStmt->execute([$_SESSION['user_id']]);
$patient = $patientStmt->fetch(PDO::FETCH_ASSOC);

$appointmentId = (int)($_POST['appointment_id'] ?? 0);
$cancelReason = trim($_POST['cancel_reason'] ?? '');

if (!$patient || $appointmentId <= 0 || $cancelReason === '') {
    flash('error', 'Invalid cancellation request.');
    redirect('/pages/patient/my-appointments.php');
}

$stmt = $pdo->prepare("
    UPDATE appointments
    SET status = 'cancelled',
        cancel_reason = ?,
        slot_active = NULL
    WHERE id = ?
      AND patient_id = ?
      AND appointment_date >= CURDATE()
      AND status = 'booked'
");

$stmt->execute([
    $cancelReason,
    $appointmentId,
    $patient['id']
]);

if ($stmt->rowCount() > 0) {
    flash('success', 'Appointment cancelled successfully.');
} else {
    flash('error', 'Appointment could not be cancelled.');
}

redirect('/pages/patient/my-appointments.php');
