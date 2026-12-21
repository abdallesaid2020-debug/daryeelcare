<?php
require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';
require_role('admin');

$doctors = $pdo->query("
    SELECT d.id, u.full_name
    FROM doctors d
    JOIN users u ON u.id = d.user_id
    ORDER BY u.full_name
")->fetchAll();

$days = [
    1 => 'Monday',
    2 => 'Tuesday',
    3 => 'Wednesday',
    4 => 'Thursday',
    5 => 'Friday',
    6 => 'Saturday',
    7 => 'Sunday'
];

$errors = [];

$old = [
    'doctor_id' => '',
    'day_of_week' => '',
    'start_time' => '',
    'end_time' => '',
    'slot_minutes' => '20'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    foreach ($old as $key => $value) {
        $old[$key] = trim($_POST[$key] ?? '');
    }

    if (!in_array((int)$old['doctor_id'], array_column($doctors, 'id'))) {
        $errors[] = 'Please choose a doctor.';
    }

    if (!isset($days[(int)$old['day_of_week']])) {
        $errors[] = 'Please choose a working day.';
    }

    if ($old['start_time'] === '' || $old['end_time'] === '') {
        $errors[] = 'Enter the starting and ending times.';
    } elseif ($old['start_time'] >= $old['end_time']) {
        $errors[] = 'End time must be later than start time.';
    }

    if (!in_array((int)$old['slot_minutes'], [10, 15, 20, 30, 60])) {
        $errors[] = 'Choose a valid appointment duration.';
    }

    if (!$errors) {
        $check = $pdo->prepare("
            SELECT id FROM doctor_schedules
            WHERE doctor_id = ? AND day_of_week = ?
        ");
        $check->execute([
            $old['doctor_id'],
            $old['day_of_week']
        ]);

        if ($check->fetch()) {
            $errors[] = 'This doctor already has a schedule for that day.';
        }
    }

    if (!$errors) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO doctor_schedules
                (doctor_id, day_of_week, start_time, end_time, slot_minutes)
                VALUES (?, ?, ?, ?, ?)
            ");

            $stmt->execute([
                $old['doctor_id'],
                $old['day_of_week'],
                $old['start_time'],
                $old['end_time'],
                $old['slot_minutes']
            ]);

            flash('success', 'Doctor schedule added successfully.');
            redirect('/pages/admin/schedules/index.php');

        } catch (PDOException $e) {
            $errors[] = 'Schedule could not be saved. Please try again.';
        }
    }
}

$pageTitle = 'Add schedule';
require __DIR__ . '/../../../includes/header.php';
?>

<div class="card form-card">
    <h1>Add Schedule</h1>

    <?php foreach ($errors as $error): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endforeach; ?>

    <form method="post">
        <?= csrf_field() ?>

        <label>Doctor
            <select name="doctor_id" required>
                <option value="">Choose doctor</option>
                <?php foreach ($doctors as $doctor): ?>
                    <option value="<?= $doctor['id'] ?>"
                        <?= $old['doctor_id'] == $doctor['id'] ? 'selected' : '' ?>>
                        <?= e($doctor['full_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>Working Day
            <select name="day_of_week" required>
                <option value="">Choose day</option>
                <?php foreach ($days as $number => $day): ?>
                    <option value="<?= $number ?>"
                        <?= $old['day_of_week'] == $number ? 'selected' : '' ?>>
                        <?= e($day) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <div class="grid2">
            <label>Start Time
                <input type="time" name="start_time"
                    value="<?= e($old['start_time']) ?>" required>
            </label>

            <label>End Time
                <input type="time" name="end_time"
                    value="<?= e($old['end_time']) ?>" required>
            </label>
        </div>

        <label>Appointment Duration
            <select name="slot_minutes" required>
                <?php foreach ([10, 15, 20, 30, 60] as $minutes): ?>
                    <option value="<?= $minutes ?>"
                        <?= $old['slot_minutes'] == $minutes ? 'selected' : '' ?>>
                        <?= $minutes ?> minutes
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <button type="submit" class="btn btn-primary">
            Save Schedule
        </button>

        <a href="index.php" class="btn btn-light">Cancel</a>
    </form>
</div>

<?php require __DIR__ . '/../../../includes/footer.php'; ?>