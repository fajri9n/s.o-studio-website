<?php
declare(strict_types=1);

$currentPath = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php');
$user = currentUser();
$shopName = setting('shop_name', 'S.O Barbershop & Tattoo');
$flash = getFlash();
?>
<nav class="navbar navbar-expand-lg navbar-dark ob-navbar sticky-top">
  <div class="container flex-nowrap">
    <a class="ob-brand me-2" href="<?= e(baseUrl('index.php')) ?>">
      <img src="<?= e(baseUrl('assets/images/logo-so.jpg')) ?>" alt="Logo <?= e($shopName) ?>" class="so-logo-mark">
      <span class="so-brand-meta">
        <span class="so-brand-title">S.O STUDIO</span>
        <span class="so-brand-sub">Barbershop &amp; Tattoo</span>
      </span>
    </a>

    <div class="d-flex align-items-center gap-2 d-lg-none flex-shrink-0 ms-auto">
      <?php if ($user): ?>
        <?php $dashLink = isAdminRole($user['role'] ?? '') ? 'admin/index.php' : 'user/dashboard.php'; ?>
        <a href="<?= e(baseUrl($dashLink)) ?>" class="btn btn-outline-gold btn-sm px-2" aria-label="Akun">
          <i class="bi bi-person-circle"></i>
        </a>
      <?php endif; ?>
      <a href="<?= e(baseUrl('user/booking.php')) ?>" class="btn btn-gold btn-sm px-2 px-sm-3">Booking</a>
      <button class="navbar-toggler border-0 p-1" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileMainNav" aria-controls="mobileMainNav" aria-label="Menu Navigasi">
        <span class="navbar-toggler-icon"></span>
      </button>
    </div>

    <div class="collapse navbar-collapse" id="desktopMainNav">
      <ul class="navbar-nav mx-auto mb-2 mb-lg-0 gap-lg-1">
        <li class="nav-item"><a class="nav-link <?= $currentPath === 'index.php' ? 'active' : '' ?>" href="<?= e(baseUrl('index.php')) ?>">Beranda</a></li>
        <li class="nav-item"><a class="nav-link <?= $currentPath === 'about.php' ? 'active' : '' ?>" href="<?= e(baseUrl('about.php')) ?>">Tentang Kami</a></li>
        <li class="nav-item"><a class="nav-link <?= $currentPath === 'services.php' ? 'active' : '' ?>" href="<?= e(baseUrl('services.php')) ?>">Layanan</a></li>
        <li class="nav-item"><a class="nav-link <?= $currentPath === 'barbers.php' ? 'active' : '' ?>" href="<?= e(baseUrl('barbers.php')) ?>">Barber &amp; Artist</a></li>
        <li class="nav-item"><a class="nav-link <?= $currentPath === 'gallery.php' ? 'active' : '' ?>" href="<?= e(baseUrl('gallery.php')) ?>">Galeri</a></li>
        <li class="nav-item"><a class="nav-link <?= $currentPath === 'contact.php' ? 'active' : '' ?>" href="<?= e(baseUrl('contact.php')) ?>">Kontak</a></li>
      </ul>

      <div class="d-flex align-items-center gap-2">
        <?php if ($user): ?>
          <?php $dashLink = isAdminRole($user['role'] ?? '') ? 'admin/index.php' : 'user/dashboard.php'; ?>
          <a href="<?= e(baseUrl($dashLink)) ?>" class="btn btn-outline-gold btn-sm">
            <i class="bi bi-person-circle me-1"></i> <?= e(explode(' ', $user['name'])[0]) ?>
          </a>
        <?php else: ?>
          <a href="<?= e(baseUrl('auth/login.php')) ?>" class="btn btn-outline-gold btn-sm">Masuk</a>
        <?php endif; ?>
        <a href="<?= e(baseUrl('user/booking.php')) ?>" class="btn btn-gold btn-sm">
          <i class="bi bi-calendar-check me-1"></i> Booking Sekarang
        </a>
      </div>
    </div>
  </div>
</nav>

<!-- Offcanvas Mobile Navigation -->
<div class="offcanvas offcanvas-end text-bg-dark" tabindex="-1" id="mobileMainNav" aria-labelledby="mobileMainNavLabel" style="background-color: #090a0d !important; border-left: 1px solid rgba(255,255,255,0.12); max-width: 85vw;">
  <div class="offcanvas-header border-bottom border-secondary border-opacity-25">
    <div class="d-flex align-items-center gap-2" id="mobileMainNavLabel">
      <img src="<?= e(baseUrl('assets/images/logo-so.jpg')) ?>" alt="Logo <?= e($shopName) ?>" style="height: 34px; mix-blend-mode: lighten;">
      <span class="offcanvas-title font-display text-white fw-bold"><?= e($shopName) ?></span>
    </div>
    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Tutup"></button>
  </div>
  <div class="offcanvas-body d-flex flex-column justify-content-between">
    <ul class="nav flex-column gap-1">
      <li class="nav-item"><a class="nav-link text-white <?= $currentPath === 'index.php' ? 'fw-bold so-accent-gold' : '' ?>" href="<?= e(baseUrl('index.php')) ?>"><i class="bi bi-house me-2"></i>Beranda</a></li>
      <li class="nav-item"><a class="nav-link text-white <?= $currentPath === 'about.php' ? 'fw-bold so-accent-gold' : '' ?>" href="<?= e(baseUrl('about.php')) ?>"><i class="bi bi-info-circle me-2"></i>Tentang Kami</a></li>
      <li class="nav-item"><a class="nav-link text-white <?= $currentPath === 'services.php' ? 'fw-bold so-accent-gold' : '' ?>" href="<?= e(baseUrl('services.php')) ?>"><i class="bi bi-card-list me-2"></i>Layanan</a></li>
      <li class="nav-item"><a class="nav-link text-white <?= $currentPath === 'barbers.php' ? 'fw-bold so-accent-gold' : '' ?>" href="<?= e(baseUrl('barbers.php')) ?>"><i class="bi bi-people me-2"></i>Barber &amp; Artist</a></li>
      <li class="nav-item"><a class="nav-link text-white <?= $currentPath === 'gallery.php' ? 'fw-bold so-accent-gold' : '' ?>" href="<?= e(baseUrl('gallery.php')) ?>"><i class="bi bi-images me-2"></i>Galeri</a></li>
      <li class="nav-item"><a class="nav-link text-white <?= $currentPath === 'contact.php' ? 'fw-bold so-accent-gold' : '' ?>" href="<?= e(baseUrl('contact.php')) ?>"><i class="bi bi-geo-alt me-2"></i>Kontak</a></li>
    </ul>

    <div class="pt-3 border-top border-secondary border-opacity-25 d-grid gap-2">
      <a href="<?= e(baseUrl('user/booking.php')) ?>" class="btn btn-gold"><i class="bi bi-calendar-check me-1"></i> Booking Sekarang</a>
      <?php if ($user): ?>
        <?php $dashLink = isAdminRole($user['role'] ?? '') ? 'admin/index.php' : 'user/dashboard.php'; ?>
        <a href="<?= e(baseUrl($dashLink)) ?>" class="btn btn-outline-gold"><i class="bi bi-speedometer2 me-1"></i> Dashboard (<?= e(explode(' ', $user['name'])[0]) ?>)</a>
        <?php if (!isAdminRole($user['role'] ?? '')): ?>
          <a href="<?= e(baseUrl('user/testimonials.php')) ?>" class="btn btn-outline-light btn-sm"><i class="bi bi-star me-1"></i> Tulis Testimoni</a>
        <?php endif; ?>
        <a href="<?= e(baseUrl('auth/logout.php')) ?>" class="btn btn-outline-danger btn-sm">Logout</a>
      <?php else: ?>
        <a href="<?= e(baseUrl('auth/login.php')) ?>" class="btn btn-outline-gold">Login</a>
        <a href="<?= e(baseUrl('auth/register.php')) ?>" class="btn btn-outline-light">Daftar Pelanggan</a>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php if ($flash): ?>
  <div class="container mt-3">
    <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show shadow-sm border-0" role="alert">
      <?= e($flash['message']) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
  </div>
<?php endif; ?>