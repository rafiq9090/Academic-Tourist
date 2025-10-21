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

// CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];

$db = get_db();

function redirect_with(string $msg, string $type = 'success'): void {
    header('Location: admin_packages.php?msg=' . urlencode($msg) . '&type=' . urlencode($type));
    exit;
}

// Helpers
function post(string $key, $default = null) {
    return $_POST[$key] ?? $default;
}

function validate_csrf(): void {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'] ?? '', (string)$_POST['csrf_token'])) {
        redirect_with('Invalid CSRF token.', 'error');
    }
}

// CRUD Handlers
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validate_csrf();

    $action = (string)($_POST['action'] ?? '');

    if ($action === 'create') {
        $title = trim((string)post('title', ''));
        $location = trim((string)post('location', ''));
        $durationDays = max(1, (int)post('duration_days', 1));
        $groupSize = max(1, (int)post('group_size', 1));
        $price = (float)post('price', 0);
        $imagePath = trim((string)post('image_path', '')) ?: null;
        $description = trim((string)post('description', '')) ?: null;
        $isActive = (int)((post('is_active') === '1') ? 1 : 0);

        if ($title === '' || $location === '') {
            redirect_with('Title and Location are required.', 'error');
        }

        $stmt = $db->prepare('INSERT INTO packages (title, location, duration_days, group_size, price, image_path, description, is_active) VALUES (:title, :location, :duration_days, :group_size, :price, :image_path, :description, :is_active)');
        $stmt->execute([
            ':title' => $title,
            ':location' => $location,
            ':duration_days' => $durationDays,
            ':group_size' => $groupSize,
            ':price' => $price,
            ':image_path' => $imagePath,
            ':description' => $description,
            ':is_active' => $isActive,
        ]);
        redirect_with('Package created successfully.');
    }

    if ($action === 'update') {
        $id = (int)post('id', 0);
        if ($id <= 0) {
            redirect_with('Invalid package ID.', 'error');
        }
        $title = trim((string)post('title', ''));
        $location = trim((string)post('location', ''));
        $durationDays = max(1, (int)post('duration_days', 1));
        $groupSize = max(1, (int)post('group_size', 1));
        $price = (float)post('price', 0);
        $imagePath = trim((string)post('image_path', '')) ?: null;
        $description = trim((string)post('description', '')) ?: null;
        $isActive = (int)((post('is_active') === '1') ? 1 : 0);

        if ($title === '' || $location === '') {
            redirect_with('Title and Location are required.', 'error');
        }

        $stmt = $db->prepare('UPDATE packages SET title = :title, location = :location, duration_days = :duration_days, group_size = :group_size, price = :price, image_path = :image_path, description = :description, is_active = :is_active WHERE id = :id');
        $stmt->execute([
            ':title' => $title,
            ':location' => $location,
            ':duration_days' => $durationDays,
            ':group_size' => $groupSize,
            ':price' => $price,
            ':image_path' => $imagePath,
            ':description' => $description,
            ':is_active' => $isActive,
            ':id' => $id,
        ]);
        redirect_with('Package updated successfully.');
    }

    if ($action === 'delete') {
        $id = (int)post('id', 0);
        if ($id <= 0) {
            redirect_with('Invalid package ID.', 'error');
        }
        $stmt = $db->prepare('DELETE FROM packages WHERE id = :id');
        $stmt->execute([':id' => $id]);
        redirect_with('Package deleted successfully.');
    }

    redirect_with('Unknown action.', 'error');
}

// Load data for listing and optional editing
$editingId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$editing = null;
if ($editingId > 0) {
    $stmt = $db->prepare('SELECT * FROM packages WHERE id = :id');
    $stmt->execute([':id' => $editingId]);
    $editing = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

$packages = $db->query('SELECT * FROM packages ORDER BY id DESC')->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Manage Packages - Admin</title>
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
    <div class="d-flex justify-content-between align-items-center mb-4">
      <h2 class="fw-bold mb-0">Manage Packages</h2>
      <a href="admin_packages.php" class="btn btn-outline-secondary btn-sm">Reset</a>
    </div>

    <?php if (!empty($_GET['msg'])): ?>
      <div class="alert alert-<?=(($_GET['type'] ?? 'success') === 'error' ? 'danger' : 'success')?> alert-dismissible fade show" role="alert">
        <?=htmlspecialchars((string)$_GET['msg'])?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
    <?php endif; ?>

    <div class="row g-4">
      <div class="col-lg-4">
        <div class="card shadow-sm">
          <div class="card-body">
            <h5 class="card-title mb-3"><?= $editing ? 'Edit Package' : 'Create Package' ?></h5>
            <form method="post" action="admin_packages.php" novalidate>
              <input type="hidden" name="csrf_token" value="<?=htmlspecialchars($csrfToken)?>">
              <?php if ($editing): ?>
                <input type="hidden" name="id" value="<?= (int)$editing['id'] ?>">
                <input type="hidden" name="action" value="update">
              <?php else: ?>
                <input type="hidden" name="action" value="create">
              <?php endif; ?>

              <div class="mb-2">
                <label class="form-label">Title</label>
                <input type="text" name="title" class="form-control" required value="<?= htmlspecialchars((string)($editing['title'] ?? '')) ?>">
              </div>
              <div class="mb-2">
                <label class="form-label">Location</label>
                <input type="text" name="location" class="form-control" required value="<?= htmlspecialchars((string)($editing['location'] ?? '')) ?>">
              </div>
              <div class="row">
                <div class="col-6 mb-2">
                  <label class="form-label">Duration (days)</label>
                  <input type="number" min="1" name="duration_days" class="form-control" value="<?= htmlspecialchars((string)($editing['duration_days'] ?? '1')) ?>">
                </div>
                <div class="col-6 mb-2">
                  <label class="form-label">Group Size</label>
                  <input type="number" min="1" name="group_size" class="form-control" value="<?= htmlspecialchars((string)($editing['group_size'] ?? '1')) ?>">
                </div>
              </div>
              <div class="mb-2">
                <label class="form-label">Price</label>
                <input type="number" step="0.01" min="0" name="price" class="form-control" value="<?= htmlspecialchars((string)($editing['price'] ?? '0')) ?>">
              </div>
              <div class="mb-2">
                <label class="form-label">Image Path (e.g., images/package1.jpg)</label>
                <input type="text" name="image_path" class="form-control" value="<?= htmlspecialchars((string)($editing['image_path'] ?? '')) ?>">
              </div>
              <div class="mb-2">
                <label class="form-label">Description</label>
                <textarea name="description" class="form-control" rows="3"><?= htmlspecialchars((string)($editing['description'] ?? '')) ?></textarea>
              </div>
              <div class="form-check form-switch mb-3">
                <input class="form-check-input" type="checkbox" name="is_active" value="1" id="is_active" <?= ((int)($editing['is_active'] ?? 1) === 1 ? 'checked' : '') ?>>
                <label class="form-check-label" for="is_active">Active</label>
              </div>

              <div class="d-flex gap-2">
                <button type="submit" class="btn btn-success"><?= $editing ? 'Update' : 'Create' ?></button>
                <?php if ($editing): ?>
                  <a href="admin_packages.php" class="btn btn-outline-secondary">Cancel</a>
                <?php endif; ?>
              </div>
            </form>
          </div>
        </div>
      </div>

      <div class="col-lg-8">
        <div class="card shadow-sm">
          <div class="card-body">
            <h5 class="card-title mb-3">Packages</h5>
            <div class="table-responsive">
              <table class="table table-bordered align-middle">
                <thead class="table-light">
                  <tr>
                    <th>ID</th>
                    <th>Title</th>
                    <th>Location</th>
                    <th>Duration</th>
                    <th>Group</th>
                    <th>Price</th>
                    <th>Active</th>
                    <th>Image</th>
                    <th style="width: 140px;">Actions</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (!$packages): ?>
                    <tr><td colspan="9" class="text-center text-muted">No packages yet.</td></tr>
                  <?php else: ?>
                    <?php foreach ($packages as $pkg): ?>
                      <tr>
                        <td><?= (int)$pkg['id'] ?></td>
                        <td><?= htmlspecialchars((string)$pkg['title']) ?></td>
                        <td><?= htmlspecialchars((string)$pkg['location']) ?></td>
                        <td><?= (int)$pkg['duration_days'] ?> d</td>
                        <td><?= (int)$pkg['group_size'] ?></td>
                        <td>৳<?= number_format((float)$pkg['price'], 2) ?></td>
                        <td>
                          <?php if ((int)$pkg['is_active'] === 1): ?>
                            <span class="badge bg-success">Yes</span>
                          <?php else: ?>
                            <span class="badge bg-secondary">No</span>
                          <?php endif; ?>
                        </td>
                        <td>
                          <?php if (!empty($pkg['image_path'])): ?>
                            <img src="<?= htmlspecialchars((string)$pkg['image_path']) ?>" alt="img" style="width:48px;height:32px;object-fit:cover;">
                          <?php else: ?>
                            <span class="text-muted">—</span>
                          <?php endif; ?>
                        </td>
                        <td>
                          <a href="admin_packages.php?edit=<?= (int)$pkg['id'] ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                          <form method="post" action="admin_packages.php" class="d-inline" onsubmit="return confirm('Delete this package?');">
                            <input type="hidden" name="csrf_token" value="<?=htmlspecialchars($csrfToken)?>">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= (int)$pkg['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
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
    </div>
  </div>
</section>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

