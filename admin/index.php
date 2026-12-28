<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
requireAdmin();

$pdo     = getDB();
$isSuper = isSuperAdmin();

$totalPelanggan  = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'customer'")->fetchColumn();
$totalBooking    = (int) $pdo->query("SELECT COUNT(*) FROM bookings")->fetchColumn();
$bookingMenunggu = (int) $pdo->query("SELECT COUNT(*) FROM bookings WHERE status = 'Menunggu'")->fetchColumn();
$bookingKonfirm  = (int) $pdo->query("SELECT COUNT(*) FROM bookings WHERE status = 'Dikonfirmasi'")->fetchColumn();
$totalLayanan    = (int) $pdo->query("SELECT COUNT(*) FROM services WHERE is_active = 1")->fetchColumn();
$totalGaleri     = (int) $pdo->query("SELECT COUNT(*) FROM gallery WHERE is_active = 1")->fetchColumn();
$totalTransaksi  = $isSuper ? (float) $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status = 'Lunas'")->fetchColumn() : 0.0;
$pendingVerify   = $isSuper ? (int) $pdo->query("SELECT COUNT(*) FROM payments WHERE status = 'Menunggu Verifikasi'")->fetchColumn() : 0;

$latestBookings = $pdo->query(
    "SELECT b.*, u.name AS customer_name, u.phone AS customer_phone,
            s.name AS service_name, br.name AS barber_name,
            p.method AS payment_method, p.status AS payment_status
     FROM bookings b
     JOIN users u ON u.id = b.user_id
     JOIN services s ON s.id = b.service_id
     JOIN barbers br ON br.id = b.barber_id
     LEFT JOIN payments p ON p.booking_id = b.id
     ORDER BY b.created_at DESC
     LIMIT 8"
)->fetchAll();

$adminPageTitle = $isSuper ? 'Dashboard Super Admin' : 'Dashboard Admin';
require_once __DIR__ . '/../includes/admin_layout_top.php';
?>

<?php if ($isSuper && $pendingVerify > 0): ?>
  <div class="alert alert-warning border-0 shadow-sm d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mb-4">
    <div>
      <i class="bi bi-exclamation-triangle-fill me-2"></i>
      Terdapat <strong><?= $pendingVerify ?> pembayaran</strong> yang menunggu verifikasi Anda.
    </div>
    <a href="<?= e(baseUrl('admin/payments.php?status=Menunggu+Verifikasi')) ?>" class="btn btn-dark btn-sm">Verifikasi Sekarang</a>
  </div>
<?php endif; ?>

<?php if (!$isSuper): ?>
  <div class="alert alert-info border-0 shadow-sm d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
      <div class="fw-bold"><i class="bi bi-shield-check me-1"></i> Hak Akses Role Admin</div>
      <div class="small">Anda dapat mengelola <strong>ubah harga &amp; layanan</strong>, <strong>tambah layanan baru</strong>, <strong>batalkan booking</strong>, dan <strong>tambah foto galeri</strong>.</div>
    </div>
    <div class="d-flex flex-wrap gap-2 flex-shrink-0">
      <a href="<?= e(baseUrl('admin/services.php')) ?>" class="btn btn-dark btn-sm">Layanan &amp; Harga</a>
      <a href="<?= e(baseUrl('admin/bookings.php')) ?>" class="btn btn-outline-dark btn-sm">Batalkan Booking</a>
      <a href="<?= e(baseUrl('admin/gallery.php')) ?>" class="btn btn-outline-dark btn-sm">Tambah Foto Galeri</a>
    </div>
  </div>
<?php endif; ?>

<!-- Statistik -->
<div class="row g-3 mb-4">
  <?php if ($isSuper): ?>
    <div class="col-6 col-xl">
      <div class="ob-stat-card h-100">
        <div class="d-flex justify-content-between align-items-start mb-2">
          <span class="small text-muted">Total Pelanggan</span>
          <span class="ob-stat-icon bg-primary-subtle text-primary"><i class="bi bi-people"></i></span>
        </div>
        <div class="h3 fw-bold mb-0"><?= $totalPelanggan ?></div>
      </div>
    </div>
  <?php endif; ?>

  <div class="col-6 col-xl">
    <div class="ob-stat-card h-100">
      <div class="d-flex justify-content-between align-items-start mb-2">
        <span class="small text-muted">Total Booking</span>
        <span class="ob-stat-icon bg-dark-subtle text-dark"><i class="bi bi-calendar-check"></i></span>
      </div>
      <div class="h3 fw-bold mb-0"><?= $totalBooking ?></div>
    </div>
  </div>

  <div class="col-6 col-xl">
    <div class="ob-stat-card h-100">
      <div class="d-flex justify-content-between align-items-start mb-2">
        <span class="small text-muted">Booking Menunggu</span>
        <span class="ob-stat-icon bg-warning-subtle text-warning-emphasis"><i class="bi bi-hourglass-split"></i></span>
      </div>
      <div class="h3 fw-bold mb-0 text-warning-emphasis"><?= $bookingMenunggu ?></div>
    </div>
  </div>

  <div class="col-6 col-xl">
    <div class="ob-stat-card h-100">
      <div class="d-flex justify-content-between align-items-start mb-2">
        <span class="small text-muted">Dikonfirmasi</span>
        <span class="ob-stat-icon bg-info-subtle text-info-emphasis"><i class="bi bi-check2-circle"></i></span>
      </div>
      <div class="h3 fw-bold mb-0 text-primary"><?= $bookingKonfirm ?></div>
    </div>
  </div>

  <?php if ($isSuper): ?>
    <div class="col-12 col-xl">
      <div class="ob-stat-card h-100" style="background: linear-gradient(135deg, #090a0d, #1c202a); color: #fff;">
        <div class="d-flex justify-content-between align-items-start mb-2">
          <span class="small text-white-50">Total Transaksi (Lunas)</span>
          <span class="ob-stat-icon" style="background: rgba(212,180,117,0.2); color: var(--ob-gold);"><i class="bi bi-wallet2"></i></span>
        </div>
        <div class="h4 fw-bold mb-0 text-warning"><?= formatRupiah($totalTransaksi) ?></div>
      </div>
    </div>
  <?php else: ?>
    <div class="col-6 col-xl">
      <div class="ob-stat-card h-100">
        <div class="d-flex justify-content-between align-items-start mb-2">
          <span class="small text-muted">Layanan &amp; Galeri</span>
          <span class="ob-stat-icon bg-success-subtle text-success"><i class="bi bi-grid"></i></span>
        </div>
        <div class="h5 fw-bold mb-0"><?= $totalLayanan ?> Layanan &bull; <?= $totalGaleri ?> Foto</div>
      </div>
    </div>
  <?php endif; ?>
</div>

<!-- Booking Terbaru -->
<div class="ob-card p-4">
  <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mb-3">
    <h2 class="h5 fw-bold mb-0">Booking Terbaru</h2>
    <a href="<?= e(baseUrl('admin/bookings.php')) ?>" class="btn btn-gold btn-sm">
      <?= $isSuper ? 'Kelola Semua Booking' : 'Lihat &amp; Batalkan Booking' ?>
    </a>
  </div>

  <?php if (empty($latestBookings)): ?>
    <div class="text-center py-4 text-muted">Belum ada booking masuk.</div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light small">
          <tr>
            <th>Kode</th>
            <th>Pelanggan</th>
            <th>Layanan &amp; Barber/Artist</th>
            <th>Jadwal</th>
            <th>Status Booking</th>
            <th>Pembayaran</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($latestBookings as $b): ?>
            <tr>
              <td class="fw-semibold small"><?= e($b['booking_code']) ?></td>
              <td>
                <div class="fw-semibold small"><?= e($b['customer_name']) ?></div>
                <div class="text-muted" style="font-size: 0.78rem;"><?= e($b['customer_phone']) ?></div>
              </td>
              <td>
                <div class="small fw-semibold"><?= e($b['service_name']) ?></div>
                <div class="text-muted" style="font-size: 0.78rem;"><?= e($b['barber_name']) ?></div>
              </td>
              <td class="small">
                <div><?= e(date('d/m/Y', strtotime($b['booking_date']))) ?></div>
                <div class="text-muted"><?= e(substr($b['start_time'], 0, 5)) ?> WIB</div>
              </td>
              <td><span class="badge <?= e(bookingStatusBadge($b['status'])) ?>"><?= e($b['status']) ?></span></td>
              <td>
                <div class="small fw-semibold"><?= formatRupiah($b['total_price']) ?></div>
                <span class="badge <?= e(paymentStatusBadge($b['payment_status'] ?? 'Belum Dibayar')) ?>">
                  <?= e($b['payment_method'] ?? '-') ?> &bull; <?= e($b['payment_status'] ?? '-') ?>
                </span>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/admin_layout_bottom.php'; ?>