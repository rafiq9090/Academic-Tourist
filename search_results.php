<?php
declare(strict_types=1);

require __DIR__ . '/db.php';

$db = get_db();
$q = isset($_GET['q']) ? trim((string)$_GET['q']) : '';
if ($q === '') {
    header('Location: packages.html');
    exit;
}

$sql = 'SELECT id, title, location, duration_days, group_size, price, image_path, description
        FROM packages WHERE is_active = 1 AND (title LIKE :q OR location LIKE :q OR description LIKE :q)
        ORDER BY id DESC';
$stmt = $db->prepare($sql);
$stmt->execute([':q' => '%' . $q . '%']);
$packages = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Search Results</title>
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
        <li class="nav-item ms-lg-3">
          <a class="btn btn-success rounded-pill px-4 fw-semibold" href="account.php">My Account</a>
        </li>
      </ul>
    </div>
  </div>
</nav>

<section class="py-5 bg-light">
  <div class="container">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <div>
        <h2 class="fw-bold mb-1">Search Results</h2>
        <div class="text-muted">Query: "<?= htmlspecialchars($q) ?>"</div>
      </div>
      <form class="d-flex" method="get" action="search_results.php">
        <input type="text" class="form-control me-2" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="Search packages...">
        <button class="btn btn-success" type="submit"><i class="fa-solid fa-search me-2"></i>Search</button>
      </form>
    </div>

    <div class="row g-4">
      <?php if (!$packages): ?>
        <div class="col-12 text-center text-muted">No packages found.</div>
      <?php else: ?>
        <?php foreach ($packages as $p): ?>
          <div class="col-md-6 col-lg-4">
            <div class="package-box bg-white shadow-sm rounded overflow-hidden">
              <img src="<?= htmlspecialchars((string)($p['image_path'] ?: 'images/package1.jpg')) ?>" class="img-fluid w-100" alt="<?= htmlspecialchars((string)($p['location'] ?: 'Package')) ?>">
              <div class="d-flex border-top border-bottom text-center">
                <div class="flex-fill py-2"><i class="fa-solid fa-location-dot text-success me-1"></i> <?= htmlspecialchars((string)$p['location']) ?></div>
                <div class="flex-fill py-2 border-start border-end"><i class="fa-solid fa-calendar-days text-success me-1"></i> <?= (int)$p['duration_days'] ?> days</div>
                <div class="flex-fill py-2"><i class="fa-solid fa-user text-success me-1"></i> <?= (int)$p['group_size'] ?> Person</div>
              </div>
              <div class="p-4 text-center">
                <h4 class="fw-bold mb-2">৳<?= number_format((float)$p['price'], 0) ?></h4>
                <div class="text-success mb-2">
                  <i class="fa-solid fa-star"></i>
                  <i class="fa-solid fa-star"></i>
                  <i class="fa-solid fa-star"></i>
                  <i class="fa-solid fa-star"></i>
                  <i class="fa-solid fa-star"></i>
                </div>
                <p class="text-muted"><?php $d=(string)($p['description']??''); echo htmlspecialchars(mb_strlen($d)>140?mb_substr($d,0,140).'…':$d); ?></p>
                <div class="d-flex justify-content-center gap-2">
                  <a href="#" class="btn btn-sm btn-success">Read More</a>
                  <a href="booking.php?package_id=<?= (int)$p['id'] ?>" class="btn btn-sm btn-success">Book Now</a>
                </div>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</section>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

