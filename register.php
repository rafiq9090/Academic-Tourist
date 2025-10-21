<?php
declare(strict_types=1);

require __DIR__ . '/db.php';
start_session();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: register.html');
    exit;
}

function redirect_with_message(string $location, string $message, string $type = 'error'): void {
    $sep = strpos($location, '?') === false ? '?' : '&';
    header('Location: ' . $location . $sep . 'msg=' . urlencode($message) . '&type=' . urlencode($type));
    exit;
}

$firstName = trim($_POST['firstName'] ?? '');
$lastName = trim($_POST['lastName'] ?? '');
$email = trim($_POST['email'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$password = (string)($_POST['password'] ?? '');
$confirmPassword = (string)($_POST['confirmPassword'] ?? '');
$dateOfBirth = trim($_POST['dateOfBirth'] ?? '');
$country = trim($_POST['country'] ?? '');

if ($firstName === '' || $lastName === '' || $email === '' || $password === '' || $confirmPassword === '' || $dateOfBirth === '' || $country === '') {
    redirect_with_message('register.html', 'Please fill in all required fields.');
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    redirect_with_message('register.html', 'Please enter a valid email address.');
}

if ($password !== $confirmPassword) {
    redirect_with_message('register.html', 'Passwords do not match.');
}

if (strlen($password) < 8) {
    redirect_with_message('register.html', 'Password must be at least 8 characters long.');
}

try {
    $db = get_db();

    // Check existing user
    $stmt = $db->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
    $stmt->execute([':email' => $email]);
    if ($stmt->fetch()) {
        redirect_with_message('register.html', 'An account with this email already exists.');
    }

    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    $insert = $db->prepare('INSERT INTO users (first_name, last_name, email, phone, password_hash, date_of_birth, country, created_at)
                            VALUES (:first_name, :last_name, :email, :phone, :password_hash, :date_of_birth, :country, :created_at)');
    $insert->execute([
        ':first_name' => $firstName,
        ':last_name' => $lastName,
        ':email' => $email,
        ':phone' => $phone,
        ':password_hash' => $passwordHash,
        ':date_of_birth' => $dateOfBirth,
        ':country' => $country,
        ':created_at' => date('c')
    ]);

    $_SESSION['user'] = [
        'id' => (int)$db->lastInsertId(),
        'first_name' => $firstName,
        'last_name' => $lastName,
        'email' => $email
    ];

    redirect_with_message('dashboard.php', 'Account created successfully. You are now logged in.', 'success');
} catch (Throwable $e) {
    redirect_with_message('register.html', 'Server error: ' . $e->getMessage());
}

