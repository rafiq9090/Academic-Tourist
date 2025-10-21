<?php
declare(strict_types=1);

require __DIR__ . '/db.php';
start_session();

if (!empty($_SESSION['user'])) {
    $user = $_SESSION['user'];
    if (is_user_admin((int)$user['id'])) {
        header('Location: admin.php');
        exit;
    }
    header('Location: dashboard.php');
    exit;
}

header('Location: login.html');
exit;

