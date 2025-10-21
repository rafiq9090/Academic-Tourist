<?php
declare(strict_types=1);

require __DIR__ . '/db.php';
start_session();

header('Content-Type: application/json; charset=utf-8');

$user = $_SESSION['user'] ?? null;
if (!$user) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Not logged in']);
    exit;
}

// Accept JSON or form-encoded
$raw = file_get_contents('php://input');
$data = [];
if ($raw) {
    $decoded = json_decode($raw, true);
    if (is_array($decoded)) {
        $data = $decoded;
    }
}
if (!$data) {
    $data = $_POST;
}

$locationOrTitle = trim((string)($data['location'] ?? ''));
$startDateRaw = trim((string)($data['start_date'] ?? ''));
$numPeople = max(1, (int)($data['num_people'] ?? 1));
$packageId = (int)($data['package_id'] ?? 0);

if ($packageId <= 0 && $locationOrTitle === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Missing package reference']);
    exit;
}

try {
    $db = get_db();

    if ($packageId <= 0) {
        $stmt = $db->prepare('SELECT id, title, location FROM packages WHERE is_active = 1 AND (location LIKE :q OR title LIKE :q) ORDER BY id DESC LIMIT 1');
        $stmt->execute([':q' => '%' . $locationOrTitle . '%']);
        $pkg = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$pkg) {
            http_response_code(404);
            echo json_encode(['success' => false, 'error' => 'Package not found']);
            exit;
        }
        $packageId = (int)$pkg['id'];
    }

    $startDate = null;
    if ($startDateRaw !== '') {
        $ts = strtotime($startDateRaw);
        if ($ts !== false) {
            $startDate = date('Y-m-d', $ts);
        }
    }

    $ins = $db->prepare('INSERT INTO bookings (user_id, package_id, num_people, start_date) VALUES (:uid, :pid, :num, :start)');
    $ins->execute([
        ':uid' => (int)$user['id'],
        ':pid' => $packageId,
        ':num' => $numPeople,
        ':start' => $startDate,
    ]);

    echo json_encode(['success' => true, 'booking_id' => (int)$db->lastInsertId()]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Server error creating booking']);
}

