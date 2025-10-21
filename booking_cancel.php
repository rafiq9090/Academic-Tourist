<?php
declare(strict_types=1);

require __DIR__ . '/db.php';
start_session();

$user = $_SESSION['user'] ?? null;
if (!$user) {
    header('Location: login.html?msg=' . urlencode('Please log in first.') . '&type=error');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: dashboard.php');
    exit;
}

if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'] ?? '', (string)$_POST['csrf_token'])) {
    header('Location: dashboard.php?msg=' . urlencode('Invalid request.') . '&type=error');
    exit;
}

$bookingId = (int)($_POST['booking_id'] ?? 0);
if ($bookingId <= 0) {
    header('Location: dashboard.php?msg=' . urlencode('Invalid booking.') . '&type=error');
    exit;
}

try {
    $db = get_db();
    // Ensure the booking belongs to the current user
    $stmt = $db->prepare('SELECT id FROM bookings WHERE id = :id AND user_id = :uid');
    $stmt->execute([':id' => $bookingId, ':uid' => (int)$user['id']]);
    $own = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$own) {
        header('Location: dashboard.php?msg=' . urlencode('Booking not found.') . '&type=error');
        exit;
    }

    // Delete booking (or set status cancelled)
    $db->prepare('DELETE FROM bookings WHERE id = :id AND user_id = :uid')->execute([':id' => $bookingId, ':uid' => (int)$user['id']]);

    header('Location: dashboard.php?msg=' . urlencode('Booking cancelled.') . '&type=success');
    exit;
} catch (Throwable $e) {
    header('Location: dashboard.php?msg=' . urlencode('Error cancelling booking.') . '&type=error');
    exit;
}

