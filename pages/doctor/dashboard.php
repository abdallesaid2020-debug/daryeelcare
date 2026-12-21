<?php
require_once __DIR__ . '/../../includes/auth.php';
require_role('doctor');

$user = current_user();
$pageTitle = 'Doctor dashboard';

require __DIR__ . '/../../includes/header.php';
?>

<section class="welcome">
    <div>
        <p class="eyebrow">Doctor dashboard</p>
        <h1>Welcome, <?= e($user['name']) ?></h1>
        <p>You are logged in as <b>doctor</b>. Your pages are listed below.</p>
    </div>
    <span class="chip">
        <i class="icon ic-calendar"></i>
        <?= date('l, j F Y') ?>
    </span>
</section>

<div class="section section-head">
    <h2>My work</h2>
</div>

<div class="tiles">

    <a class="tile" href="<?= BASE_URL ?>/pages/doctor/today.php">
        <span class="icon-box"><i class="icon ic-clock"></i></span>
        <b>Today</b>
        <span>Today's appointments in time order</span>
        <em>Your task</em>
    </a>

    <a class="tile" href="<?= BASE_URL ?>/pages/doctor/appointments.php">
        <span class="icon-box"><i class="icon ic-clipboard"></i></span>
        <b>My Appointments</b>
        <span>View appointments and record visits</span>
        <em>Your task</em>
    </a>

    <a class="tile" href="<?= BASE_URL ?>/pages/doctor/appointments.php">
        <span class="icon-box"><i class="icon ic-file"></i></span>
        <b>Lab Results</b>
        <span>Add test results and files to visits</span>
        <em>Your task</em>
    </a>

    <a class="tile" href="<?= BASE_URL ?>/pages/doctor/schedule.php">
        <span class="icon-box"><i class="icon ic-calendar"></i></span>
        <b>My Schedule</b>
        <span>View your working days and hours</span>
        <em>Your task</em>
    </a>

</div>

<?php require __DIR__ . '/../../includes/footer.php'; ?>