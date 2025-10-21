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

$db = get_db();

// Simple search by name or email
$q = isset($_GET['q']) ? trim((string)$_GET['q']) : '';
if ($q !== '') {
    $stmt = $db->prepare('SELECT id, first_name, last_name, email, phone, country, created_at, is_admin FROM users 
                          WHERE first_name LIKE :q OR last_name LIKE :q OR email LIKE :q 
                          ORDER BY id DESC');
    $stmt->execute([':q' => '%' . $q . '%']);
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    $users = $db->query('SELECT id, first_name, last_name, email, phone, country, created_at, is_admin FROM users ORDER BY id DESC')
                ->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Manage Users - Admin</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="style.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.0/css/all.min.css" integrity="sha512-DxV+EoADOkOygM4IR9yXP8Sb2qwgidEmeqAEmDKIOfPRQZOWbXCzLC6vjbZyy0vPisbH2SyW27+ddLVCN+OMzQ==" crossorigin="anonymous" referrerpolicy="no-referrer" />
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
        <li class="nav-item"><a class="nav-link" href="Index.html">Home</a></li>
        <li class="nav-item"><a class="nav-link" href="admin.php">Admin</a></li>
        <li class="nav-item ms-lg-3"><a class="btn btn-outline-danger rounded-pill px-4 fw-semibold" href="logout.php">Logout</a></li>
      </ul>
    </div>
  </div>
</nav>

<section class="py-5">
  <div class="container">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
      <h2 class="fw-bold mb-0">Registered Users</h2>
      <form class="d-flex" method="get" action="admin_users.php">
        <input type="text" name="q" class="form-control me-2" placeholder="Search name or email" value="<?=htmlspecialchars($q)?>">
        <button class="btn btn-success" type="submit">Search</button>
      </form>
    </div>

    <div class="card shadow-sm">
      <div class="card-body">
        <div class="table-responsive">
          <table class="table table-bordered align-middle">
            <thead class="table-light">
              <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Country</th>
                <th>Registered</th>
                <th>Role</th>
              </tr>
            </thead>
            <tbody>
              <?php if (!$users): ?>
                <tr><td colspan="7" class="text-center text-muted">No users found.</td></tr>
              <?php else: ?>
                <?php foreach ($users as $u): ?>
                  <tr>
                    <td><?= (int)$u['id'] ?></td>
                    <td><?= htmlspecialchars(trim((string)$u['first_name'] . ' ' . (string)$u['last_name'])) ?></td>
                    <td><?= htmlspecialchars((string)$u['email']) ?></td>
                    <td><?= htmlspecialchars((string)($u['phone'] ?? '')) ?></td>
                    <td><?= htmlspecialchars((string)($u['country'] ?? '')) ?></td>
                    <td><?= htmlspecialchars((string)$u['created_at']) ?></td>
                    <td>
                      <?php if ((int)$u['is_admin'] === 1): ?>
                        <span class="badge bg-primary">Admin</span>
                      <?php else: ?>
                        <span class="badge bg-secondary">User</span>
                      <?php endif; ?>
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

