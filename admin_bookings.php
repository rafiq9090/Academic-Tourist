<?php
declare(strict_types=1);

require __DIR__ . '/db.php';
start_session();

$user = $_SESSION['user'] ?? null;
if (!$user) {
    header('Location: login.html?msg=' . urlencode('Please log in to access admin.') . '&type=error');
    exit;
}
if (!is_user_admin((int)$user['id'])) {
    header('Location: dashboard.php?msg=' . urlencode('You are not authorized to access admin.') . '&type=error');
    exit;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];

$db = get_db();

// Handle status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !hash_equals($csrfToken, (string)$_POST['csrf_token'])) {
        header('Location: admin_bookings.php?msg=' . urlencode('Invalid CSRF token.') . '&type=error');
        exit;
    }
    $bookingId = (int)($_POST['booking_id'] ?? 0);
    $status = (string)($_POST['status'] ?? '');
    if ($bookingId > 0 && in_array($status, ['pending','confirmed','cancelled'], true)) {
        $stmt = $db->prepare('UPDATE bookings SET status = :status WHERE id = :id');
        $stmt->execute([':status' => $status, ':id' => $bookingId]);
        header('Location: admin_bookings.php?msg=' . urlencode('Booking status updated.') . '&type=success');
        exit;
    }
    header('Location: admin_bookings.php?msg=' . urlencode('Invalid request.') . '&type=error');
    exit;
}

// Filters
$q = isset($_GET['q']) ? trim((string)$_GET['q']) : '';
$statusFilter = isset($_GET['s']) ? trim((string)$_GET['s']) : '';

$sql = 'SELECT b.id, b.user_id, b.package_id, b.num_people, b.start_date, b.status, b.created_at,
               u.first_name, u.last_name, u.email,
               p.title, p.location, p.duration_days, p.price
        FROM bookings b
        JOIN users u ON u.id = b.user_id
        JOIN packages p ON p.id = b.package_id';
$where = [];
$params = [];
if ($q !== '') {
    $where[] = '(u.first_name LIKE :q OR u.last_name LIKE :q OR u.email LIKE :q OR p.title LIKE :q)';
    $params[':q'] = '%' . $q . '%';
}
if ($statusFilter !== '' && in_array($statusFilter, ['pending','confirmed','cancelled'], true)) {
    $where[] = 'b.status = :s';
    $params[':s'] = $statusFilter;
}
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY b.id DESC';

$stmt = $db->prepare($sql);
$stmt->execute($params);
$bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Manage Bookings - Admin</title>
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
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarContent">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarContent">
      <ul class="navbar-nav ms-auto mb-2 mb-lg-0 align-items-lg-center">
        <li class="nav-item"><a class="nav-link" href="admin.php">Admin</a></li>
        <li class="nav-item ms-lg-3"><a class="btn btn-outline-danger rounded-pill px-4 fw-semibold" href="logout.php">Logout</a></li>
      </ul>
    </div>
  </div>
</nav>

<section class="py-5">
  <div class="container">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
      <h2 class="fw-bold mb-0">Manage Bookings</h2>
      <form class="d-flex" method="get" action="admin_bookings.php">
        <input type="text" name="q" class="form-control me-2" placeholder="Search user or package" value="<?=htmlspecialchars($q)?>">
        <select name="s" class="form-select me-2">
          <option value="">All Status</option>
          <option value="pending" <?= $statusFilter==='pending'?'selected':'' ?>>Pending</option>
          <option value="confirmed" <?= $statusFilter==='confirmed'?'selected':'' ?>>Confirmed</option>
          <option value="cancelled" <?= $statusFilter==='cancelled'?'selected':'' ?>>Cancelled</option>
        </select>
        <button class="btn btn-success" type="submit">Filter</button>
      </form>
    </div>

    <?php if (!empty($_GET['msg'])): ?>
      <div class="alert alert-<?=(($_GET['type'] ?? 'success') === 'error' ? 'danger' : 'success')?> alert-dismissible fade show" role="alert">
        <?=htmlspecialchars((string)$_GET['msg'])?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
    <?php endif; ?>

    <div class="card shadow-sm">
      <div class="card-body">
        <div class="table-responsive">
          <table class="table table-bordered align-middle">
            <thead class="table-light">
              <tr>
                <th>#</th>
                <th>User</th>
                <th>Package</th>
                <th>Details</th>
                <th>Status</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php if (!$bookings): ?>
                <tr><td colspan="6" class="text-center text-muted">No bookings found.</td></tr>
              <?php else: ?>
                <?php foreach ($bookings as $bk): ?>
                  <tr>
                    <td><?= (int)$bk['id'] ?></td>
                    <td>
                      <div class="fw-semibold"><?= htmlspecialchars(trim((string)$bk['first_name'] . ' ' . (string)$bk['last_name'])) ?></div>
                      <div class="text-muted small"><?= htmlspecialchars((string)$bk['email']) ?></div>
                    </td>
                    <td>
                      <div class="fw-semibold"><?= htmlspecialchars((string)$bk['title']) ?></div>
                      <div class="text-muted small"><?= htmlspecialchars((string)$bk['location']) ?></div>
                    </td>
                    <td class="small">
                      <?= (int)$bk['num_people'] ?> person(s) · <?= (int)$bk['duration_days'] ?> days
                      <?php if (!empty($bk['start_date'])): ?>
                        <div>Start: <?= htmlspecialchars((string)$bk['start_date']) ?></div>
                      <?php endif; ?>
                      <div>Price: ৳<?= number_format((float)$bk['price'], 2) ?></div>
                      <div class="text-muted">Booked: <?= htmlspecialchars((string)$bk['created_at']) ?></div>
                    </td>
                    <td>
                      <?php if ($bk['status'] === 'confirmed'): ?>
                        <span class="badge bg-success">Confirmed</span>
                      <?php elseif ($bk['status'] === 'cancelled'): ?>
                        <span class="badge bg-secondary">Cancelled</span>
                      <?php else: ?>
                        <span class="badge bg-warning text-dark">Pending</span>
                      <?php endif; ?>
                    </td>
                    <td>
                      <form method="post" action="admin_bookings.php" class="d-flex gap-2 align-items-center">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                        <input type="hidden" name="booking_id" value="<?= (int)$bk['id'] ?>">
                        <select name="status" class="form-select form-select-sm" style="width:auto">
                          <option value="pending" <?= $bk['status']==='pending'?'selected':'' ?>>Pending</option>
                          <option value="confirmed" <?= $bk['status']==='confirmed'?'selected':'' ?>>Confirm</option>
                          <option value="cancelled" <?= $bk['status']==='cancelled'?'selected':'' ?>>Cancel</option>
                        </select>
                        <button class="btn btn-sm btn-success" type="submit">Update</button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</section>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

