<?php
require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';
require_role('admin');

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);

$stmt = $pdo->prepare("SELECT * FROM doctor_schedules WHERE id = ?");
$stmt->execute([$id]);
$schedule = $stmt->fetch();

if (!$schedule) {
    flash('error', 'Schedule not found.');
    redirect('/pages/admin/schedules/index.php');
}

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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    $doctor_id = (int)($_POST['doctor_id'] ?? 0);
    $day = (int)($_POST['day_of_week'] ?? 0);
    $start = $_POST['start_time'] ?? '';
    $end = $_POST['end_time'] ?? '';
    $slot = (int)($_POST['slot_minutes'] ?? 0);

    if (!in_array($doctor_id, array_column($doctors, 'id'))) {
        $errors[] = 'Choose a valid doctor.';
    }

    if (!isset($days[$day])) {
        $errors[] = 'Choose a valid day.';
    }

    if (!$start || !$end || $start >= $end) {
        $errors[] = 'Check the start and end times.';
    }

    if (!in_array($slot, [10, 15, 20, 30, 60])) {
        $errors[] = 'Choose a valid appointment duration.';
    }

    if (!$errors) {
        $check = $pdo->prepare("
            SELECT id FROM doctor_schedules
            WHERE doctor_id = ? AND day_of_week = ? AND id != ?
        ");
        $check->execute([$doctor_id, $day, $id]);

        if ($check->fetch()) {
            $errors[] = 'This doctor already has a schedule for that day.';
        }
    }

    if (!$errors) {
        $update = $pdo->prepare("
            UPDATE doctor_schedules
            SET doctor_id = ?, day_of_week = ?, start_time = ?,
                end_time = ?, slot_minutes = ?
            WHERE id = ?
        ");

        $update->execute([
            $doctor_id, $day, $start, $end, $slot, $id
        ]);

        flash('success', 'Schedule updated successfully.');
        redirect('/pages/admin/schedules/index.php');
    }

    $schedule = [
        'doctor_id' => $doctor_id,
        'day_of_week' => $day,
        'start_time' => $start,
        'end_time' => $end,
        'slot_minutes' => $slot
    ];
}

$pageTitle = 'Edit schedule';
require __DIR__ . '/../../../includes/header.php';
?>

<div class="card form-card">
    <h1>Edit Schedule</h1>

    <?php foreach ($errors as $error): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endforeach; ?>

    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= $id ?>">

        <label>Doctor
            <select name="doctor_id" required>
                <?php foreach ($doctors as $doctor): ?>
                    <option value="<?= $doctor['id'] ?>"
                        <?= $schedule['doctor_id'] == $doctor['id'] ? 'selected' : '' ?>>
                        <?= e($doctor['full_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>Working Day
            <select name="day_of_week" required>
                <?php foreach ($days as $number => $day): ?>
                    <option value="<?= $number ?>"
                        <?= $schedule['day_of_week'] == $number ? 'selected' : '' ?>>
                        <?= e($day) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>Start Time
            <input type="time" name="start_time"
                value="<?= e($schedule['start_time']) ?>" required>
        </label>

        <label>End Time
            <input type="time" name="end_time"
                value="<?= e($schedule['end_time']) ?>" required>
        </label>

        <label>Appointment Duration
            <select name="slot_minutes" required>
                <?php foreach ([10, 15, 20, 30, 60] as $minutes): ?>
                    <option value="<?= $minutes ?>"
                        <?= $schedule['slot_minutes'] == $minutes ? 'selected' : '' ?>>
                        <?= $minutes ?> minutes
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <button type="submit" class="btn btn-primary">Update Schedule</button>
        <a href="index.php" class="btn btn-light">Cancel</a>
    </form>
</div>

<?php require __DIR__ . '/../../../includes/footer.php'; ?>