<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
requireCustomer();

$pdo = getDB();
$userId = (int) currentUser()['id'];

$statsStmt = $pdo->prepare(
    "SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN status IN ('Menunggu', 'Dikonfirmasi') THEN 1 ELSE 0 END) AS aktif,
        SUM(CASE WHEN status = 'Selesai' THEN 1 ELSE 0 END) AS selesai
     FROM bookings WHERE user_id = ?"
);
$statsStmt->execute([$userId]);
$stats = $statsStmt->fetch() ?: ['total' => 0, 'aktif' => 0, 'selesai' => 0];

$upcomingStmt = $pdo->prepare(
    "SELECT b.*, s.name AS service_name, br.name AS barber_name, p.method AS payment_method, p.status AS payment_status
     FROM bookings b
     JOIN services s ON s.id = b.service_id
     JOIN barbers br ON br.id = b.barber_id
     LEFT JOIN payments p ON p.booking_id = b.id
     WHERE b.user_id = ? AND b.status IN ('Menunggu', 'Dikonfirmasi')
       AND CONCAT(b.booking_date, ' ', b.start_time) >= NOW()
     ORDER BY b.booking_date ASC, b.start_time ASC
     LIMIT 1"
);
$upcomingStmt->execute([$userId]);
$upcoming = $upcomingStmt->fetch();

$recentStmt = $pdo->prepare(
    "SELECT b.*, s.name AS service_name, br.name AS barber_name, p.method AS payment_method, p.status AS payment_status
     FROM bookings b
     JOIN services s ON s.id = b.service_id
     JOIN barbers br ON br.id = b.barber_id
     LEFT JOIN payments p ON p.booking_id = b.id
     WHERE b.user_id = ?
     ORDER BY b.created_at DESC
     LIMIT 5"
);
$recentStmt->execute([$userId]);
$recentBookings = $recentStmt->fetchAll();

$pageTitle = 'Dashboard Pelanggan';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<section class="py-4 py-lg-5">
  <div class="container">
    <div class="row g-4">
      <div class="col-lg-3">
        <?php require_once __DIR__ . '/../includes/sidebar_user.php'; ?>
      </div>

      <div class="col-lg-9">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mb-4">
          <div>
            <h1 class="h3 fw-bold mb-1">Halo, <?= e(currentUser()['name']) ?></h1>
            <p class="text-muted small mb-0">Kelola reservasi Barbershop &amp; Tattoo Anda serta pantau status pembayaran di sini.</p>
          </div>
          <div class="d-flex flex-wrap gap-2">
            <a href="<?= e(baseUrl('user/testimonials.php')) ?>" class="btn btn-outline-gold">
              <i class="bi bi-star me-1"></i> Tulis Testimoni
            </a>
            <a href="<?= e(baseUrl('user/booking.php')) ?>" class="btn btn-gold">
              <i class="bi bi-calendar-plus me-1"></i> Booking Baru
            </a>
          </div>
        </div>

        <!-- Ringkasan -->
        <div class="row g-3 mb-4">
          <div class="col-4">
            <div class="ob-stat-card h-100">
              <div class="small text-muted mb-1">Total Booking</div>
              <div class="h3 fw-bold mb-0"><?= (int) $stats['total'] ?></div>
            </div>
          </div>
          <div class="col-4">
            <div class="ob-stat-card h-100">
              <div class="small text-muted mb-1">Sedang Aktif</div>
              <div class="h3 fw-bold mb-0 text-primary"><?= (int) $stats['aktif'] ?></div>
            </div>
          </div>
          <div class="col-4">
            <div class="ob-stat-card h-100">
              <div class="small text-muted mb-1">Selesai</div>
              <div class="h3 fw-bold mb-0 text-success"><?= (int) $stats['selesai'] ?></div>
            </div>
          </div>
        </div>

        <!-- Jadwal Terdekat -->
        <?php if ($upcoming): ?>
          <div class="ob-card p-4 mb-4 border-warning border-opacity-50">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
              <div>
                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle mb-2">
                  <i class="bi bi-bell me-1"></i> Jadwal Terdekat Anda
                </span>
                <h2 class="h5 fw-bold mb-1"><?= e($upcoming['service_name']) ?> &mdash; <?= e($upcoming['barber_name']) ?></h2>
                <div class="small text-muted">
                  <i class="bi bi-calendar-event me-1"></i><?= e(formatTanggalIndo($upcoming['booking_date'])) ?>
                  &bull; <i class="bi bi-clock ms-1 me-1"></i><?= e(substr($upcoming['start_time'], 0, 5)) ?> - <?= e(substr($upcoming['end_time'], 0, 5)) ?> WIB
                </div>
                <div class="mt-2 d-flex flex-wrap gap-2">
                  <span class="badge <?= e(bookingStatusBadge($upcoming['status'])) ?>">Booking: <?= e($upcoming['status']) ?></span>
                  <span class="badge <?= e(paymentStatusBadge($upcoming['payment_status'] ?? 'Belum Dibayar')) ?>">
                    <?= e($upcoming['payment_method'] ?? '-') ?>: <?= e($upcoming['payment_status'] ?? 'Belum Dibayar') ?>
                  </span>
                </div>
              </div>
              <div class="d-flex flex-wrap gap-2">
                <?php if (($upcoming['payment_method'] ?? '') !== 'Tunai' && in_array($upcoming['payment_status'] ?? '', ['Belum Dibayar', 'Ditolak'], true)): ?>
                  <a href="<?= e(baseUrl('user/payment.php?booking_id=' . (int) $upcoming['id'])) ?>" class="btn btn-gold btn-sm">
                    <i class="bi bi-upload me-1"></i> Unggah Bukti Bayar
                  </a>
                <?php endif; ?>
                <a href="<?= e(baseUrl('user/bookings.php')) ?>" class="btn btn-outline-dark btn-sm">Detail</a>
              </div>
            </div>
          </div>
        <?php endif; ?>

        <!-- Riwayat Terbaru -->
        <div class="ob-card p-3 p-sm-4">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="h5 fw-bold mb-0">Booking Terbaru</h2>
            <a href="<?= e(baseUrl('user/bookings.php')) ?>" class="small fw-semibold so-accent-gold">Lihat Semua &rarr;</a>
          </div>

          <?php if (empty($recentBookings)): ?>
            <div class="text-center py-4 text-muted">
              <i class="bi bi-calendar-x fs-1 d-block mb-2"></i>
              <p class="mb-3">Anda belum memiliki riwayat booking.</p>
              <a href="<?= e(baseUrl('user/booking.php')) ?>" class="btn btn-gold btn-sm">Buat Booking Pertama</a>
            </div>
          <?php else: ?>
            <div class="table-responsive">
              <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                  <tr class="small">
                    <th>Kode</th>
                    <th>Layanan &amp; Barber</th>
                    <th>Jadwal</th>
                    <th>Status</th>
                    <th>Pembayaran</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($recentBookings as $b): ?>
                    <tr>
                      <td class="fw-semibold small"><?= e($b['booking_code']) ?></td>
                      <td>
                        <div class="fw-semibold small"><?= e($b['service_name']) ?></div>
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
                          <?= e($b['payment_status'] ?? 'Belum Dibayar') ?>
                        </span>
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
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
