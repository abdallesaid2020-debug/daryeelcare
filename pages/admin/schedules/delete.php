<?php
require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';

require_role('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/pages/admin/schedules/index.php');
}

check_csrf();

$id = (int)($_POST['id'] ?? 0);

if ($id > 0) {
    $stmt = $pdo->prepare("DELETE FROM doctor_schedules WHERE id = ?");
    $stmt->execute([$id]);

    flash('success', 'Schedule deleted successfully.');
}

redirect('/pages/admin/schedules/index.php');