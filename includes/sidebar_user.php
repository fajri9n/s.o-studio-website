<?php
declare(strict_types=1);

$currentUserPage = basename($_SERVER['SCRIPT_NAME'] ?? 'dashboard.php');
$u = currentUser();

$userMenu = [
    ['file' => 'dashboard.php',    'icon' => 'bi-speedometer2',       'label' => 'Dashboard'],
    ['file' => 'booking.php',      'icon' => 'bi-calendar-plus',      'label' => 'Booking Baru'],
    ['file' => 'bookings.php',     'icon' => 'bi-clock-history',      'label' => 'Riwayat'],
    ['file' => 'testimonials.php', 'icon' => 'bi-chat-square-quote',  'label' => 'Testimoni'],
    ['file' => 'profile.php',      'icon' => 'bi-person-gear',        'label' => 'Profil'],
];
?>
<!-- Navigasi Ringkas Mobile (<992px) -->
<div class="d-lg-none mb-2">
  <div class="ob-card p-3 mb-2">
    <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
      <div class="d-flex align-items-center gap-2 min-w-0">
        <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold flex-shrink-0"
             style="width: 38px; height: 38px; background: var(--so-chrome-grad); color: #08090c; font-size: 0.95rem;">
          <?= e(strtoupper(substr($u['name'] ?? 'U', 0, 1))) ?>
        </div>
        <div class="min-w-0">
          <div class="fw-bold small text-truncate"><?= e($u['name'] ?? '') ?></div>
          <div class="text-muted text-truncate" style="font-size: 0.74rem;"><?= e($u['email'] ?? '') ?></div>
        </div>
      </div>
      <a href="<?= e(baseUrl('auth/logout.php')) ?>" class="btn btn-outline-danger btn-sm py-1 px-2 flex-shrink-0" title="Logout">
        <i class="bi bi-box-arrow-right"></i>
      </a>
    </div>

    <nav class="so-user-mobile-tabs">
      <?php foreach ($userMenu as $m): ?>
        <?php $active = ($currentUserPage === $m['file'] || ($m['file'] === 'bookings.php' && $currentUserPage === 'payment.php')); ?>
        <a class="nav-link <?= $active ? 'active' : '' ?>" href="<?= e(baseUrl('user/' . $m['file'])) ?>">
          <i class="bi <?= e($m['icon']) ?> me-1"></i><?= e($m['label']) ?>
        </a>
      <?php endforeach; ?>
    </nav>
  </div>
</div>

<!-- Sidebar Desktop (>=992px) -->
<div class="ob-card p-3 mb-4 d-none d-lg-block">
  <div class="d-flex align-items-center gap-3 pb-3 mb-3 border-bottom">
    <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold flex-shrink-0"
         style="width: 48px; height: 48px; background: var(--so-chrome-grad); color: #08090c; font-size: 1.15rem;">
      <?= e(strtoupper(substr($u['name'] ?? 'U', 0, 1))) ?>
    </div>
    <div class="min-w-0">
      <div class="fw-bold text-truncate"><?= e($u['name'] ?? '') ?></div>
      <div class="small text-muted text-truncate"><?= e($u['email'] ?? '') ?></div>
    </div>
  </div>

  <nav class="nav flex-column ob-user-nav gap-1">
    <a class="nav-link <?= $currentUserPage === 'dashboard.php' ? 'active' : '' ?>" href="<?= e(baseUrl('user/dashboard.php')) ?>">
      <i class="bi bi-speedometer2"></i> Dashboard
    </a>
    <a class="nav-link <?= $currentUserPage === 'booking.php' ? 'active' : '' ?>" href="<?= e(baseUrl('user/booking.php')) ?>">
      <i class="bi bi-calendar-plus"></i> Buat Booking Baru
    </a>
    <a class="nav-link <?= $currentUserPage === 'bookings.php' || $currentUserPage === 'payment.php' ? 'active' : '' ?>" href="<?= e(baseUrl('user/bookings.php')) ?>">
      <i class="bi bi-clock-history"></i> Riwayat &amp; Status Booking
    </a>
    <a class="nav-link <?= $currentUserPage === 'testimonials.php' ? 'active' : '' ?>" href="<?= e(baseUrl('user/testimonials.php')) ?>">
      <i class="bi bi-chat-square-quote"></i> Tulis Testimoni
    </a>
    <a class="nav-link <?= $currentUserPage === 'profile.php' ? 'active' : '' ?>" href="<?= e(baseUrl('user/profile.php')) ?>">
      <i class="bi bi-person-gear"></i> Profil &amp; Password
    </a>
    <hr class="my-2">
    <a class="nav-link text-danger" href="<?= e(baseUrl('auth/logout.php')) ?>">
      <i class="bi bi-box-arrow-right"></i> Logout
    </a>
  </nav>
</div>