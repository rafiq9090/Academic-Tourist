<?php
declare(strict_types=1);

require __DIR__ . '/db.php';
start_session();

$user = $_SESSION['user'] ?? null;
if (!$user) {
    header('Location: login.html?msg=' . urlencode('Please log in to access the dashboard.') . '&type=error');
    exit;
}
$isAdmin = is_user_admin((int)$user['id']);
// CSRF token for actions
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>User Dashboard</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="style.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.0/css/all.min.css" integrity="sha512-DxV+EoADOkOygM4IR9yXP8Sb2qwgidEmeqAEmDKIOfPRQZOWbXCzLC6vjbZyy0vPisbH2SyW27+ddLVCN+OMzQ==" crossorigin="anonymous" referrerpolicy="no-referrer" />
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-light bg-white py-3 shadow-sm">
  <div class="container">
    <a class="navbar-brand d-flex align-items-center" href="#">
      <i class="fa-solid fa-location-dot me-2 text-success fs-4"></i>
      <span class="fw-bold fs-4 text-success">Tourist</span>
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarContent">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarContent">
      <ul class="navbar-nav ms-auto mb-2 mb-lg-0 align-items-lg-center">
        <li class="nav-item">
          <a class="nav-link" href="Index.html">Home</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="about.html">About</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="services.html">Services</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="packages.html">Packages</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="contact.html">Contact</a>
        </li>
         <?php if ($isAdmin): ?>
         <li class="nav-item">
           <a class="nav-link" href="admin.php">Admin</a>
         </li>
         <?php endif; ?>
        <li class="nav-item ms-lg-3">
          <a class="btn btn-outline-danger rounded-pill px-4 fw-semibold" href="logout.php">Logout</a>
        </li>
      </ul>
    </div>
  </div>
  </nav>

<section class="py-5">
  <div class="container">
    <div class="row">
      <div class="col-md-5 col-lg-4 mb-4">
        <div class="card shadow-sm h-100">
          <div class="card-body">
            <h3 class="fw-bold mb-3">Welcome, <?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>!</h3>
            <p class="text-muted">You are logged in as <strong><?php echo htmlspecialchars($user['email']); ?></strong>.</p>
            <div class="mt-4">
              <a class="btn btn-success me-2" href="packages.html">Browse Packages</a>
              <?php if ($isAdmin): ?><a class="btn btn-outline-success mt-2" href="admin.php">Go to Admin</a><?php endif; ?>
              <a class="btn btn-outline-danger mt-2" href="logout.php">Logout</a>
            </div>
          </div>
        </div>
      </div>

      <div class="col-md-7 col-lg-8">
        <div class="card shadow-sm">
          <div class="card-body">
            <h4 class="fw-bold mb-3">My Bookings</h4>
            <?php
              try {
                $db = get_db();
                $stmt = $db->prepare('SELECT b.id, b.num_people, b.start_date, b.status, b.created_at, p.title, p.location, p.duration_days, p.price
                                       FROM bookings b
                                       JOIN packages p ON p.id = b.package_id
                                       WHERE b.user_id = :uid
                                       ORDER BY b.id DESC');
                $stmt->execute([':uid' => (int)$user['id']]);
                $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
              } catch (Throwable $e) {
                $bookings = [];
              }
            ?>
            <?php if (!$bookings): ?>
              <p class="text-muted mb-0">No bookings yet.</p>
            <?php else: ?>
              <div class="table-responsive">
                <table class="table table-bordered align-middle">
                  <thead class="table-light">
                    <tr>
                      <th>#</th>
                      <th>Package</th>
                      <th>Details</th>
                      <th>Status</th>
                      <th>Booked At</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($bookings as $bk): ?>
                      <tr>
                        <td><?= (int)$bk['id'] ?></td>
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
                        <td class="small">
                          <div><?= htmlspecialchars((string)$bk['created_at']) ?></div>
                          <?php if ($bk['status'] !== 'cancelled'): ?>
                            <form method="post" action="booking_cancel.php" class="mt-2" onsubmit="return confirm('Cancel this booking?');">
                              <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                              <input type="hidden" name="booking_id" value="<?= (int)$bk['id'] ?>">
                              <button class="btn btn-sm btn-outline-danger">Cancel</button>
                            </form>
                          <?php endif; ?>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<button class="theme-toggle-button btn btn-outline-secondary rounded-circle shadow" id="theme-toggle" onclick="toggleTheme()">
  <i class="fa-solid fa-moon" id="theme-icon"></i>
</button>

<script>
  function toggleTheme() {
    const body = document.body;
    const themeIcon = document.getElementById('theme-icon');
    const currentTheme = body.getAttribute('data-theme');
    if (currentTheme === 'dark') {
      body.setAttribute('data-theme', 'light');
      themeIcon.className = 'fa-solid fa-moon';
      localStorage.setItem('theme', 'light');
    } else {
      body.setAttribute('data-theme', 'dark');
      themeIcon.className = 'fa-solid fa-sun';
      localStorage.setItem('theme', 'dark');
    }
  }
  document.addEventListener('DOMContentLoaded', function() {
    const savedTheme = localStorage.getItem('theme') || 'light';
    const themeIcon = document.getElementById('theme-icon');
    document.body.setAttribute('data-theme', savedTheme);
    themeIcon.className = savedTheme === 'dark' ? 'fa-solid fa-sun' : 'fa-solid fa-moon';
  });
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

