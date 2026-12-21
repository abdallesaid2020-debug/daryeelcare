\<?php // pages/receptionist/dashboard.php  require_once \_\_DIR\_\_ . '/../../includes/db.php'; require_once \_\_DIR\_\_ . '/../../includes/auth.php';  require_role('receptionist');  $user = current_user();  // Total patients $patientStmt = $pdo->query("SELECT COUNT(\*) FROM patients"); $totalPatients = (int) $patientStmt->fetchColumn();  // Today's appointments $todayStmt = $pdo->query("     SELECT COUNT(\*)     FROM appointments     WHERE appointment_date = CURDATE() "); $todayAppointments = (int) $todayStmt->fetchColumn();  // Waiting appointments $waitingStmt = $pdo->query("     SELECT COUNT(\*)     FROM appointments     WHERE appointment_date = CURDATE()     AND status = 'booked' "); $waitingAppointments = (int) $waitingStmt->fetchColumn();  // Recent appointments $recentStmt = $pdo->query("     SELECT         a.id,         a.appointment_date,         a.appointment_time,         a.status,         p.id AS patient_id,         u.full_name AS patient_name,         u.phone AS patient_phone,         d.specialization,         du.full_name AS doctor_name     FROM appointments a     JOIN patients p ON p.id = a.patient_id     JOIN users u ON u.id = p.user_id     JOIN doctors d ON d.id = a.doctor_id     JOIN users du ON du.id = d.user_id     ORDER BY a.appointment_date DESC, a.appointment_time DESC     LIMIT 10 ");  $appointments = $recentStmt->fetchAll(PDO::FETCH_ASSOC);  $pageTitle = 'Receptionist Dashboard';  require \_\_DIR\_\_ . '/../../includes/header.php'; ?>

\<section class="welcome">     \<div>         \<h2>Welcome, \<?= e($user['name']) ?>\</h2>         \<p>Receptionist Dashboard\</p>     \</div> \</section>

\<section class="stats-grid">

```
<div class="stat-card">
    <h3>Total Patients</h3>
    <p><?= $totalPatients ?></p>
</div>

<div class="stat-card">
    <h3>Today's Appointments</h3>
    <p><?= $todayAppointments ?></p>
</div>

<div class="stat-card">
    <h3>Waiting Patients</h3>
    <p><?= $waitingAppointments ?></p>
</div>
```

\</section>

\<section class="card">
&#x20;   \<h2>Receptionist Tasks\</h2>

```
<div class="dashboard-links">
    <a href="<?= BASE_URL ?>/pages/receptionist/register-patient.php">
        Register Patient
    </a>

    <a href="<?= BASE_URL ?>/pages/receptionist/appointments.php">
        Manage Appointments
    </a>

    <a href="<?= BASE_URL ?>/pages/receptionist/doctor-availability.php">
        Doctor Availability
    </a>
</div>
```

\</section>

\<section class="card">
&#x20;   \<h2>Recent Appointments\</h2>

```
<?php if (!$appointments): ?>
    <p>No appointments found.</p>
<?php else: ?>

    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Patient</th>
                    <th>Phone</th>
                    <th>Doctor</th>
                    <th>Date</th>
                    <th>Time</th>
                    <th>Status</th>
                </tr>
            </thead>

            <tbody>
                <?php foreach ($appointments as $appointment): ?>
                    <tr>
                        <td><?= e($appointment['patient_name']) ?></td>
                        <td><?= e($appointment['patient_phone']) ?></td>
                        <td><?= e($appointment['doctor_name']) ?></td>
                        <td><?= e($appointment['appointment_date']) ?></td>
                        <td><?= e($appointment['appointment_time']) ?></td>
                        <td><?= e($appointment['status']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

<?php endif; ?>
```

\</section>

\<?php require \_\_DIR\_\_ . '/../../includes/footer.php'; ?>
