<?php
declare(strict_types=1);

$currentAdminPage = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php');
$shopName = setting('shop_name', 'S.O Barbershop & Tattoo');
$adminUser = currentUser();
$isSuper = isSuperAdmin();

if ($isSuper) {
    $adminMenu = [
        ['file' => 'index.php',     'icon' => 'bi-speedometer2',           'label' => 'Dashboard'],
        ['file' => 'bookings.php',  'icon' => 'bi-calendar-check',         'label' => 'Data Booking'],
        ['file' => 'customers.php', 'icon' => 'bi-people',                 'label' => 'Data Pelanggan'],
        ['file' => 'barbers.php',   'icon' => 'bi-person-badge',           'label' => 'Barber & Artist'],
        ['file' => 'schedules.php', 'icon' => 'bi-clock',                  'label' => 'Jadwal Tim'],
        ['file' => 'services.php',  'icon' => 'bi-scissors',               'label' => 'Layanan & Harga'],
        ['file' => 'gallery.php',   'icon' => 'bi-images',                 'label' => 'Galeri Foto'],
        ['file' => 'payments.php',  'icon' => 'bi-credit-card',            'label' => 'Pembayaran'],
        ['file' => 'reports.php',   'icon' => 'bi-file-earmark-bar-graph', 'label' => 'Laporan'],
        ['file' => 'admins.php',    'icon' => 'bi-shield-lock',            'label' => 'Kelola Admin'],
        ['file' => 'settings.php',  'icon' => 'bi-gear',                   'label' => 'Pengaturan Website'],
    ];
} else {
    $adminMenu = [
        ['file' => 'index.php',     'icon' => 'bi-speedometer2',           'label' => 'Dashboard'],
        ['file' => 'bookings.php',  'icon' => 'bi-calendar-x',             'label' => 'Batalkan Booking'],
        ['file' => 'barbers.php',   'icon' => 'bi-person-badge',           'label' => 'Barber & Artist'],
        ['file' => 'services.php',  'icon' => 'bi-scissors',               'label' => 'Layanan & Harga'],
        ['file' => 'gallery.php',   'icon' => 'bi-images',                 'label' => 'Galeri Foto'],
        ['file' => 'settings.php',  'icon' => 'bi-gear',                   'label' => 'Pengaturan Website'],
    ];
}
?>
<!-- Sidebar Desktop -->
<aside class="ob-admin-sidebar d-none d-lg-flex flex-column p-3 no-print">
  <a href="<?= e(baseUrl('admin/index.php')) ?>" class="ob-brand mb-4 px-2 pt-1">
    <img src="<?= e(baseUrl('assets/images/logo-so.jpg')) ?>" alt="Logo S.O" style="height: 40px; mix-blend-mode: lighten;">
    <div>
      <div style="font-size: 1rem; line-height: 1.15; font-weight: 700;"><?= e($shopName) ?></div>
      <div class="font-tech" style="color: var(--so-champagne); font-size: 0.68rem; letter-spacing: 0.14em;">
        <?= $isSuper ? 'SUPER ADMIN' : 'ADMIN OPERASIONAL' ?>
      </div>
    </div>
  </a>

  <nav class="nav flex-column flex-grow-1">
    <?php foreach ($adminMenu as $item): ?>
      <a class="nav-link <?= $currentAdminPage === $item['file'] ? 'active' : '' ?>" href="<?= e(baseUrl('admin/' . $item['file'])) ?>">
        <i class="bi <?= e($item['icon']) ?>"></i>
        <span><?= e($item['label']) ?></span>
      </a>
    <?php endforeach; ?>
  </nav>

  <div class="pt-3 border-top border-secondary border-opacity-25 mt-3">
    <a class="nav-link text-white-50 mb-1" href="<?= e(baseUrl('index.php')) ?>" target="_blank">
      <i class="bi bi-box-arrow-up-right"></i>
      <span>Lihat Website</span>
    </a>
    <a class="nav-link text-danger" href="<?= e(baseUrl('auth/logout.php')) ?>">
      <i class="bi bi-box-arrow-right"></i>
      <span>Logout</span>
    </a>
  </div>
</aside>

<!-- Sidebar Mobile Offcanvas -->
<div class="offcanvas offcanvas-start text-bg-dark d-lg-none no-print" tabindex="-1" id="adminSidebarMobile" style="background-color: #07080a !important; width: 270px;">
  <div class="offcanvas-header border-bottom border-secondary border-opacity-25">
    <h5 class="offcanvas-title font-display text-white d-flex align-items-center gap-2">
      <img src="<?= e(baseUrl('assets/images/logo-so.jpg')) ?>" alt="Logo S.O" style="height: 30px; mix-blend-mode: lighten;">
      <?= $isSuper ? 'Super Admin' : 'Admin Panel' ?>
    </h5>
    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Tutup"></button>
  </div>
  <div class="offcanvas-body d-flex flex-column ob-admin-sidebar w-100 border-0 p-2">
    <nav class="nav flex-column flex-grow-1">
      <?php foreach ($adminMenu as $item): ?>
        <a class="nav-link <?= $currentAdminPage === $item['file'] ? 'active' : '' ?>" href="<?= e(baseUrl('admin/' . $item['file'])) ?>">
          <i class="bi <?= e($item['icon']) ?>"></i>
          <span><?= e($item['label']) ?></span>
        </a>
      <?php endforeach; ?>
    </nav>
    <div class="pt-3 border-top border-secondary border-opacity-25 mt-3">
      <a class="nav-link text-white-50 mb-1" href="<?= e(baseUrl('index.php')) ?>">
        <i class="bi bi-box-arrow-up-right"></i>
        <span>Lihat Website</span>
      </a>
      <a class="nav-link text-danger" href="<?= e(baseUrl('auth/logout.php')) ?>">
        <i class="bi bi-box-arrow-right"></i>
        <span>Logout</span>
      </a>
    </div>
  </div>
</div>