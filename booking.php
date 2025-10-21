<?php
declare(strict_types=1);

require __DIR__ . '/db.php';
start_session();

$user = $_SESSION['user'] ?? null;
if (!$user) {
    header('Location: login.html?msg=' . urlencode('Please log in to book a package.') . '&type=error');
    exit;
}

$db = get_db();

// Get package
$packageId = isset($_GET['package_id']) ? (int)$_GET['package_id'] : 0;
if ($packageId <= 0) {
    header('Location: packages.html?msg=' . urlencode('Invalid package.') . '&type=error');
    exit;
}

$stmt = $db->prepare('SELECT * FROM packages WHERE id = :id AND is_active = 1');
$stmt->execute([':id' => $packageId]);
$pkg = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$pkg) {
    header('Location: packages.html?msg=' . urlencode('Package not found or inactive.') . '&type=error');
    exit;
}

// CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];

// Handle submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !hash_equals($csrfToken, (string)$_POST['csrf_token'])) {
        header('Location: booking.php?package_id=' . $packageId . '&msg=' . urlencode('Invalid request.') . '&type=error');
        exit;
    }
    $numPeople = max(1, (int)($_POST['num_people'] ?? 1));
    $startDate = trim((string)($_POST['start_date'] ?? ''));
    $startDate = $startDate !== '' ? $startDate : null;

    $ins = $db->prepare('INSERT INTO bookings (user_id, package_id, num_people, start_date) VALUES (:uid, :pid, :num, :start)');
    $ins->execute([
        ':uid' => (int)$user['id'],
        ':pid' => $packageId,
        ':num' => $numPeople,
        ':start' => $startDate,
    ]);

    header('Location: dashboard.php?msg=' . urlencode('Booking submitted!') . '&type=success');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Book Package</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="style.css">
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-light bg-white py-3 shadow-sm">
  <div class="container">
    <a class="navbar-brand d-flex align-items-center" href="Index.html">
      <i class="fa-solid fa-location-dot me-2 text-success fs-4"></i>
      <span class="fw-bold fs-4 text-success">Tourist</span>
    </a>
  </div>
</nav>

<section class="py-5">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-md-8">
        <div class="card shadow-sm">
          <div class="card-body">
            <h3 class="fw-bold mb-3">Book: <?= htmlspecialchars((string)$pkg['title']) ?></h3>
            <p class="text-muted mb-4">
              <strong>Location:</strong> <?= htmlspecialchars((string)$pkg['location']) ?> ·
              <strong>Duration:</strong> <?= (int)$pkg['duration_days'] ?> days ·
              <strong>Group:</strong> <?= (int)$pkg['group_size'] ?>
            </p>
            <form method="post" action="booking.php?package_id=<?= (int)$pkg['id'] ?>">
              <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
              <div class="row">
                <div class="col-md-6 mb-3">
                  <label class="form-label">Number of People</label>
                  <input type="number" min="1" class="form-control" name="num_people" value="1" required>
                </div>
                <div class="col-md-6 mb-3">
                  <label class="form-label">Start Date (optional)</label>
                  <input type="date" class="form-control" name="start_date">
                </div>
              </div>
              <div class="d-flex gap-2">
                <button class="btn btn-success" type="submit">Confirm Booking</button>
                <a class="btn btn-outline-secondary" href="packages.html">Cancel</a>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

