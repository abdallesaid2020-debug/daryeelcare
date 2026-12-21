<?php
// pages/receptionist/register-patient.php

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';

require_role('receptionist');

$errors = [];

$old = [
    'full_name' => '',
    'phone' => '',
    'gender' => '',
    'date_of_birth' => '',
    'address' => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    foreach ($old as $key => $value) {
        $old[$key] = trim($_POST[$key] ?? '');
    }

    $password = $_POST['password'] ?? '';

    if (mb_strlen($old['full_name']) < 3) {
        $errors[] = 'Enter the patient full name.';
    }

    if (!preg_match('/^0[0-9]{9}$/', $old['phone'])) {
        $errors[] = 'Phone number must contain 10 digits and start with 0.';
    }

    if (!in_array($old['gender'], ['male', 'female'], true)) {
        $errors[] = 'Choose the patient gender.';
    }

    if (strlen($password) < 8) {
        $errors[] = 'Password must contain at least 8 characters.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE phone = ?");
        $stmt->execute([$old['phone']]);

        if ($stmt->fetch()) {
            $errors[] = 'This phone number is already registered.';
        }
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("
                INSERT INTO users
                    (full_name, phone, password_hash, role)
                VALUES (?, ?, ?, 'patient')
            ");

            $stmt->execute([
                $old['full_name'],
                $old['phone'],
                password_hash($password, PASSWORD_DEFAULT)
            ]);

            $userId = $pdo->lastInsertId();

            $stmt = $pdo->prepare("
                INSERT INTO patients
                    (user_id, gender, date_of_birth, address)
                VALUES (?, ?, ?, ?)
            ");

            $stmt->execute([
                $userId,
                $old['gender'],
                $old['date_of_birth'] ?: null,
                $old['address'] ?: null
            ]);

            $pdo->commit();

            flash('success', 'Patient registered successfully.');
            redirect('/pages/receptionist/register-patient.php');

        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $errors[] = 'Registration failed. Please try again.';
        }
    }
}

$pageTitle = 'Register Patient';
require __DIR__ . '/../../includes/header.php';
?>

<section class="card">
    <h2>Register New Patient</h2>
    <p>Enter the patient's information below.</p>

    <?php if ($errors): ?>
        <div class="alert alert-error">
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post">
        <?= csrf_field() ?>

        <label>Full Name</label>
        <input
            type="text"
            name="full_name"
            value="<?= e($old['full_name']) ?>"
            required
        >

        <label>Phone Number</label>
        <input
            type="tel"
            name="phone"
            value="<?= e($old['phone']) ?>"
            placeholder="0907000000"
            required
        >

        <label>Gender</label>
        <select name="gender" required>
            <option value="">Choose Gender</option>
            <option value="male" <?= $old['gender'] === 'male' ? 'selected' : '' ?>>Male</option>
            <option value="female" <?= $old['gender'] === 'female' ? 'selected' : '' ?>>Female</option>
        </select>

        <label>Date of Birth</label>
        <input
            type="date"
            name="date_of_birth"
            value="<?= e($old['date_of_birth']) ?>"
        >

        <label>Address</label>
        <input
            type="text"
            name="address"
            value="<?= e($old['address']) ?>"
        >

        <label>Initial Password</label>
        <input
            type="password"
            name="password"
            minlength="8"
            required
        >

        <button type="submit" class="btn btn-primary">
            Register Patient
        </button>
    </form>

    <p>
        <a href="<?= BASE_URL ?>/pages/receptionist/dashboard.php">
            Back to Dashboard
        </a>
    </p>
</section>

<?php require __DIR__ . '/../../includes/footer.php'; ?>