<?php
// pages/register.php — a new patient creates an account

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

if (is_logged_in()) {
    redirect(dashboard_path($_SESSION['role']));
}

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

    // 1. Read and clean input
    foreach ($old as $key => $value) {
        $old[$key] = trim($_POST[$key] ?? '');
    }

    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    // 2. Validate input
    if (mb_strlen($old['full_name']) < 3) {
        $errors[] = 'Enter your full name (at least 3 letters).';
    }

    if (!preg_match('/^0[0-9]{9}$/', $old['phone'])) {
        $errors[] = 'Enter a phone number of 10 digits, starting with 0.';
    }

    if (!in_array($old['gender'], ['male', 'female'], true)) {
        $errors[] = 'Choose your gender.';
    }

    if (strlen($password) < 8) {
        $errors[] = 'The password must have at least 8 characters.';
    }

    if ($password !== $confirm) {
        $errors[] = 'The two passwords are not the same.';
    }

    // 3. Validate date of birth
    if ($old['date_of_birth'] !== '') {
        $dob = DateTime::createFromFormat('!Y-m-d', $old['date_of_birth']);

        if (
            !$dob ||
            $dob->format('Y-m-d') !== $old['date_of_birth'] ||
            $dob > new DateTime('today')
        ) {
            $errors[] = 'Enter a valid date of birth.';
        }
    }

    // 4. Check duplicate phone number
    if (!$errors) {
        $stmt = $pdo->prepare(
            'SELECT id FROM users WHERE phone = ?'
        );

        $stmt->execute([$old['phone']]);

        if ($stmt->fetch()) {
            $errors[] = 'This phone number already has an account. Please log in.';
        }
    }

    // 5. Save user and patient together
    if (!$errors) {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare(
                'INSERT INTO users (full_name, phone, password_hash, role)
                 VALUES (?, ?, ?, ?)'
            );

            $stmt->execute([
                $old['full_name'],
                $old['phone'],
                password_hash($password, PASSWORD_DEFAULT),
                'patient'
            ]);

            $userId = $pdo->lastInsertId();

            $stmt = $pdo->prepare(
                'INSERT INTO patients (user