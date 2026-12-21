<?php
require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';
require_role('admin');

$schedules = $pdo->query(
    'SELECT s.id, s.day_of_week, s.start_time, s.end_time,
            s.slot_minutes, u.full_name
     FROM doctor_schedules s
     JOIN doctors d ON d.id = s.doctor_id
     JOIN users u ON u.id = d.user_id
     ORDER BY u.full_name, s.day_of_week'
)->fetchAll();

$days = [
    1 => 'Monday',
    2 => 'Tuesday',
    3 => 'Wednesday',
    4 => 'Thursday',
    5 => 'Friday',
    6 => 'Saturday',
    7 => 'Sunday'
];

$pageTitle = 'Doctor schedules';
require __DIR__ . '/../../../includes/header.php';
?>

<div class="page-head">
    <h1>Doctor schedules</h1>
    <a class="btn btn-primary" href="create.php">+ Add schedule</a>
</div>

<table class="table">
    <tr>
        <th>Doctor</th>
        <th>Day</th>
        <th>Start time</th>
        <th>End time</th>
        <th>Slot minutes</th>
        <th>Actions</th>
    </tr>

    <?php foreach ($schedules as $s): ?>
    <tr>
        <td><b><?= e($s['full_name']) ?></b></td>
        <td><?= e($days[$s['day_of_week']] ?? 'Unknown') ?></td>
        <td><?= e($s['start_time']) ?></td>
        <td><?= e($s['end_time']) ?></td>
        <td><?= e($s['slot_minutes']) ?> minutes</td>
        <td class="row-actions">
            <a class="btn btn-light btn-sm"
               href="edit.php?id=<?= $s['id'] ?>">Edit</a>

            <form method="post" action="delete.php"
                  class="inline"
                  onsubmit="return confirm('Delete this schedule?')">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= $s['id'] ?>">
                <button class="btn btn-light btn-sm">Delete</button>
            </form>
        </td>
    </tr>
    <?php endforeach; ?>

    <?php if (!$schedules): ?>
    <tr>
        <td colspan="6" class="muted">No schedules have been added yet.</td>
    </tr>
    <?php endif; ?>
</table>

<?php require __DIR__ . '/../../../includes/footer.php'; ?>