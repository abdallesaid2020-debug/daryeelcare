<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_role('patient');

$departments = $pdo->query("
    SELECT id, name
    FROM departments
    WHERE is_active = 1
    ORDER BY name
")->fetchAll();

$doctors = $pdo->query("
    SELECT d.id, d.department_id, u.full_name
    FROM doctors d
    JOIN users u ON u.id = d.user_id
    WHERE u.is_active = 1
    ORDER BY u.full_name
")->fetchAll();

$errors = [];
$availableTimes = [];

$departmentId = (int)($_GET['department_id'] ?? $_POST['department_id'] ?? 0);
$doctorId = (int)($_GET['doctor_id'] ?? $_POST['doctor_id'] ?? 0);
$appointmentDate = $_GET['appointment_date'] ?? $_POST['appointment_date'] ?? '';
$reason = trim($_POST['reason'] ?? '');

$today = date('Y-m-d');
$lastDay = date('Y-m-d', strtotime('+30 days'));

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['show_times'])) {

    if (!$departmentId || !$doctorId || !$appointmentDate) {
        $errors[] = 'Choose a department, doctor and date.';
    } elseif ($appointmentDate < $today || $appointmentDate > $lastDay) {
        $errors[] = 'Choose a date within the next 30 days.';
    } else {
        $doctorCheck = $pdo->prepare("
            SELECT id FROM doctors
            WHERE id = ? AND department_id = ?
        ");
        $doctorCheck->execute([$doctorId, $departmentId]);

        if (!$doctorCheck->fetch()) {
            $errors[] = 'Please choose a valid doctor.';
        } else {
            $day = (int)date('N', strtotime($appointmentDate));

            $scheduleStmt = $pdo->prepare("
                SELECT start_time, end_time, slot_minutes
                FROM doctor_schedules
                WHERE doctor_id = ? AND day_of_week = ?
            ");
            $scheduleStmt->execute([$doctorId, $day]);
            $schedule = $scheduleStmt->fetch();

            if (!$schedule) {
                $errors[] = 'This doctor does not work on the selected day.';
            } else {
                $takenStmt = $pdo->prepare("
                    SELECT appointment_time
                    FROM appointments
                    WHERE doctor_id = ?
                      AND appointment_date = ?
                      AND slot_active = 1
                ");
                $takenStmt->execute([$doctorId, $appointmentDate]);

                $takenTimes = $takenStmt->fetchAll(PDO::FETCH_COLUMN);

                $start = strtotime($schedule['start_time']);
                $end = strtotime($schedule['end_time']);
                $duration = (int)$schedule['slot_minutes'] * 60;

                for ($time = $start; $time + $duration <= $end; $time += $duration) {
                    $slot = date('H:i:s', $time);

                    if (!in_array($slot, $takenTimes, true)) {
                        $availableTimes[] = $slot;
                    }
                }

                if (!$availableTimes) {
                    $errors[] = 'No free appointment times are available on this date.';
                }
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    $selectedTime = $_POST['appointment_time'] ?? '';

    if (!$departmentId || !$doctorId) {
        $errors[] = 'Choose a department and doctor.';
    }

    if ($appointmentDate < $today || $appointmentDate > $lastDay) {
        $errors[] = 'Choose a date within the next 30 days.';
    }

    if (strlen($reason) > 255) {
        $errors[] = 'The reason must not exceed 255 characters.';
    }

    if (!$selectedTime) {
        $errors[] = 'Choose an available time.';
    }

    $doctorCheck = $pdo->prepare("
        SELECT id FROM doctors
        WHERE id = ? AND department_id = ?
    ");
    $doctorCheck->execute([$doctorId, $departmentId]);

    if (!$doctorCheck->fetch()) {
        $errors[] = 'Invalid doctor selection.';
    }

    if (!$errors) {
        $day = (int)date('N', strtotime($appointmentDate));

        $scheduleStmt = $pdo->prepare("
            SELECT start_time, end_time, slot_minutes
            FROM doctor_schedules
            WHERE doctor_id = ? AND day_of_week = ?
        ");
        $scheduleStmt->execute([$doctorId, $day]);
        $schedule = $scheduleStmt->fetch();

        if (!$schedule) {
            $errors[] = 'The doctor does not work on this day.';
        } else {
            $start = strtotime($schedule['start_time']);
            $end = strtotime($schedule['end_time']);
            $duration = (int)$schedule['slot_minutes'] * 60;
            $validTimes = [];

            for ($time = $start; $time + $duration <= $end; $time += $duration) {
                $validTimes[] = date('H:i:s', $time);
            }

            if (!in_array($selectedTime, $validTimes, true)) {
                $errors[] = 'This time is outside the doctor working hours.';
            }
        }
    }

    if (!$errors) {
        $patientStmt = $pdo->prepare("
            SELECT id FROM patients WHERE user_id = ?
        ");
        $patientStmt->execute([$_SESSION['user_id']]);
        $patientId = $patientStmt->fetchColumn();

        if (!$patientId) {
            $errors[] = 'Patient profile was not found.';
        }
    }

    if (!$errors) {
        try {
            $insert = $pdo->prepare("
                INSERT INTO appointments
                (patient_id, doctor_id, appointment_date,
                 appointment_time, reason)
                VALUES (?, ?, ?, ?, ?)
            ");

            $insert->execute([
                $patientId,
                $doctorId,
                $appointmentDate,
                $selectedTime,
                $reason ?: null
            ]);

            flash('success', 'Your appointment has been booked successfully.');
            redirect('/pages/patient/my-appointments.php');

        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $errors[] = 'Sorry, this time has just been booked. Choose another time.';
            } else {
                $errors[] = 'Booking failed. Please try again.';
            }
        }
    }
}

$pageTitle = 'Book an appointment';
require __DIR__ . '/../../includes/header.php';
?>

<div class="page-head">
    <h1>Book an appointment</h1>
</div>

<div class="card form-card">

    <?php foreach ($errors as $error): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endforeach; ?>

    <form method="get">
        <label>Department
            <select name="department_id" id="department" required>
                <option value="">Choose department</option>
                <?php foreach ($departments as $dep): ?>
                    <option value="<?= $dep['id'] ?>"
                        <?= $departmentId == $dep['id'] ? 'selected' : '' ?>>
                        <?= e($dep['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>Doctor
            <select name="doctor_id" id="doctor" required>
                <option value="">Choose doctor</option>
                <?php foreach ($doctors as $doctor): ?>
                    <option
                        value="<?= $doctor['id'] ?>"
                        data-department="<?= $doctor['department_id'] ?>"
                        <?= $doctorId == $doctor['id'] ? 'selected' : '' ?>>
                        <?= e($doctor['full_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>Appointment Date
            <input type="date"
                   name="appointment_date"
                   value="<?= e($appointmentDate) ?>"
                   min="<?= $today ?>"
                   max="<?= $lastDay ?>"
                   required>
        </label>

        <button type="submit" name="show_times" value="1"
                class="btn btn-primary">
            Show free times
        </button>
    </form>

    <?php if ($availableTimes): ?>
        <hr>
        <h2>Available Times</h2>

        <form method="post">
            <?= csrf_field() ?>

            <input type="hidden" name="department_id" value="<?= $departmentId ?>">
            <input type="hidden" name="doctor_id" value="<?= $doctorId ?>">
            <input type="hidden" name="appointment_date" value="<?= e($appointmentDate) ?>">

            <?php foreach ($availableTimes as $time): ?>
                <label style="display:inline-block; margin:10px;">
                    <input type="radio"
                           name="appointment_time"
                           value="<?= e($time) ?>"
                           required>
                    <?= date('h:i A', strtotime($time)) ?>
                </label>
            <?php endforeach; ?>

            <label>Reason for Appointment
                <textarea name="reason" maxlength="255"
                          placeholder="Describe your reason..."><?= e($reason) ?></textarea>
            </label>

            <button type="submit" class="btn btn-primary">
                Confirm Appointment
            </button>
        </form>
    <?php endif; ?>

</div>

<script>
const department = document.getElementById('department');
const doctor = document.getElementById('doctor');

function filterDoctors() {
    const selectedDepartment = department.value;

    Array.from(doctor.options).forEach(option => {
        if (!option.value) return;

        option.hidden = option.dataset.department !== selectedDepartment;

        if (option.hidden && option.selected) {
            doctor.value = '';
        }
    });
}

department.addEventListener('change', filterDoctors);
filterDoctors();
</script>

<?php require __DIR__ . '/../../includes/footer.php'; ?>