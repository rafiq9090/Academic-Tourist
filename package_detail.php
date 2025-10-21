<?php
declare(strict_types=1);

require __DIR__ . '/db.php';

$db = get_db();
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    header('Location: packages.html');
    exit;
}

$stmt = $db->prepare('SELECT id, title, location, duration_days, group_size, price, image_path, description, is_active FROM packages WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $id]);
$pkg = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$pkg || (int)$pkg['is_active'] !== 1) {
    header('Location: packages.html?msg=' . urlencode('Package not found.') . '&type=error');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars((string)$pkg['title']) ?> - Package Details</title>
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
        <li class="nav-item"><a class="nav-link" href="Index.html">Home</a></li>
        <li class="nav-item"><a class="nav-link" href="about.html">About</a></li>
        <li class="nav-item"><a class="nav-link" href="services.html">Services</a></li>
        <li class="nav-item"><a class="nav-link" href="packages.html">Packages</a></li>
        <li class="nav-item"><a class="nav-link" href="contact.html">Contact</a></li>
        <li class="nav-item ms-lg-3"><a class="btn btn-success rounded-pill px-4 fw-semibold" href="account.php">My Account</a></li>
      </ul>
    </div>
  </div>
</nav>

<section class="py-5 bg-light">
  <div class="container">
    <div class="row g-4 align-items-start">
      <div class="col-lg-7">
        <div class="bg-white rounded shadow-sm overflow-hidden">
          <img src="<?= htmlspecialchars((string)($pkg['image_path'] ?: 'images/package1.jpg')) ?>" class="img-fluid w-100" alt="<?= htmlspecialchars((string)$pkg['location']) ?>">
        </div>
      </div>
      <div class="col-lg-5">
        <div class="card shadow-sm">
          <div class="card-body">
            <h2 class="fw-bold mb-2"><?= htmlspecialchars((string)$pkg['title']) ?></h2>
            <div class="mb-3 text-muted">
              <span class="me-3"><i class="fa-solid fa-location-dot text-success me-1"></i><?= htmlspecialchars((string)$pkg['location']) ?></span>
              <span class="me-3"><i class="fa-solid fa-calendar-days text-success me-1"></i><?= (int)$pkg['duration_days'] ?> days</span>
              <span class="me-3"><i class="fa-solid fa-user text-success me-1"></i><?= (int)$pkg['group_size'] ?> Person</span>
            </div>
            <h3 class="text-success fw-bold mb-3">৳<?= number_format((float)$pkg['price'], 0) ?></h3>
            <p class="text-muted"><?= nl2br(htmlspecialchars((string)($pkg['description'] ?? ''))) ?></p>
            <div class="d-flex gap-2 mt-3">
              <a href="booking.php?package_id=<?= (int)$pkg['id'] ?>" class="btn btn-success">Book Now</a>
              <a href="packages.html" class="btn btn-outline-secondary">Back to Packages</a>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<footer class="bg-dark text-white py-4">
  <div class="container">
    <div class="row">
      <div class="col-md-4">
        <h5>Company</h5>
        <ul class="list-unstyled">
          <li><a href="#" class="text-white">About Us</a></li>
          <li><a href="#" class="text-white">Contact Us</a></li>
          <li><a href="#" class="text-white">Privacy Policy</a></li>
          <li><a href="#" class="text-white">Terms & Condition</a></li>
        </ul>
      </div>
      <div class="col-md-4">
        <h5>Contact</h5>
        <p>SEU, Dhaka, Bangladesh</p>
        <p>+88016 36852859</p>
        <p>info@example.com</p>
      </div>

      <div class="col-md-4">
        <h5>Newsletter</h5>
        <input type="email" class="form-control mb-2" placeholder="Your email">
        <button class="btn btn-success w-100">Signup</button>
      </div>
    </div>
  </div>
  </footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

