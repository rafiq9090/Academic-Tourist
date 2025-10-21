<?php
declare(strict_types=1);

require __DIR__ . '/db.php';
start_session();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.html');
    exit;
}

function redirect_with_message(string $location, string $message, string $type = 'error'): void {
    $sep = strpos($location, '?') === false ? '?' : '&';
    header('Location: ' . $location . $sep . 'msg=' . urlencode($message) . '&type=' . urlencode($type));
    exit;
}

$email = trim($_POST['email'] ?? '');
$password = (string)($_POST['password'] ?? '');

if ($email === '' || $password === '') {
    redirect_with_message('login.html', 'Please fill in all fields.');
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    redirect_with_message('login.html', 'Please enter a valid email address.');
}

try {
    $db = get_db();
    $stmt = $db->prepare('SELECT id, first_name, last_name, email, password_hash FROM users WHERE email = :email LIMIT 1');
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user || !password_verify($password, $user['password_hash'])) {
        redirect_with_message('login.html', 'Invalid email or password.');
    }

    // Regenerate session ID on successful login to prevent fixation and refresh cookie
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }

    $_SESSION['user'] = [
        'id' => (int)$user['id'],
        'first_name' => $user['first_name'],
        'last_name' => $user['last_name'],
        'email' => $user['email']
    ];
    
    // Redirect admins directly to admin dashboard
    try {
        if (is_user_admin((int)$user['id'])) {
            redirect_with_message('admin.php', 'Welcome, admin.', 'success');
        }
    } catch (Throwable $e) {
        // fall through to user redirect
    }

    redirect_with_message('dashboard.php', 'Logged in successfully.', 'success');
} catch (Throwable $e) {
    redirect_with_message('login.html', 'Server error: ' . $e->getMessage());
}

