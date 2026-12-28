<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
requireCustomer();

$pdo = getDB();
$userId = (int) currentUser()['id'];

// Proses pembatalan booking oleh pelanggan sebelum waktu jadwal
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel') {
    verifyCsrf();
    $bookingId = (int) ($_POST['booking_id'] ?? 0);

    $stmt = $pdo->prepare(
        "SELECT b.*, p.id AS payment_id, p.status AS payment_status
         FROM bookings b
         LEFT JOIN payments p ON p.booking_id = b.id
         WHERE b.id = ? AND b.user_id = ? LIMIT 1"
    );
    $stmt->execute([$bookingId, $userId]);
    $booking = $stmt->fetch();

    if (!$booking) {
        setFlash('danger', 'Booking tidak ditemukan.');
    } elseif (!in_array($booking['status'], ['Menunggu', 'Dikonfirmasi'], true)) {
        setFlash('warning', 'Booking dengan status ini tidak dapat dibatalkan.');
    } elseif (strtotime($booking['booking_date'] . ' ' . $booking['start_time']) <= time()) {
        setFlash('danger', 'Booking tidak dapat dibatalkan karena waktu jadwal sudah tiba atau terlewat.');
    } else {
        $pdo->beginTransaction();
        $upd = $pdo->prepare("UPDATE bookings SET status = 'Dibatalkan', cancelled_at = NOW() WHERE id = ? AND user_id = ?");
        $upd->execute([$bookingId, $userId]);

        if (($booking['payment_status'] ?? '') === 'Lunas' && !empty($booking['payment_id'])) {
            $updPay = $pdo->prepare("UPDATE payments SET status = 'Dikembalikan', admin_note = 'Dibatalkan pelanggan sebelum jadwal' WHERE id = ?");
            $updPay->execute([$booking['payment_id']]);
        }
        $pdo->commit();

        setFlash('success', 'Booking ' . $booking['booking_code'] . ' berhasil dibatalkan dan slot jadwal kembali tersedia.');
    }
    redirect('user/bookings.php');
}

$filterStatus = trim((string) ($_GET['status'] ?? ''));
$allowedStatuses = ['Menunggu', 'Dikonfirmasi', 'Selesai', 'Ditolak', 'Dibatalkan'];

$sql = "SELECT b.*, s.name AS service_name, s.duration_minutes, br.name AS barber_name,
               p.method AS payment_method, p.status AS payment_status, p.proof_image
        FROM bookings b
        JOIN services s ON s.id = b.service_id
        JOIN barbers br ON br.id = b.barber_id
        LEFT JOIN payments p ON p.booking_id = b.id
        WHERE b.user_id = ?";
$params = [$userId];

if (in_array($filterStatus, $allowedStatuses, true)) {
    $sql .= " AND b.status = ?";
    $params[] = $filterStatus;
} else {
    $filterStatus = '';
}
$sql .= " ORDER BY b.booking_date DESC, b.start_time DESC, b.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$bookings = $stmt->fetchAll();

$pageTitle = 'Riwayat & Status Booking';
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
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mb-3">
          <h1 class="h3 fw-bold mb-0">Riwayat &amp; Status Booking</h1>
          <a href="<?= e(baseUrl('user/booking.php')) ?>" class="btn btn-gold btn-sm">
            <i class="bi bi-plus-circle me-1"></i> Booking Baru
          </a>
        </div>

        <div class="d-flex flex-wrap gap-2 mb-4">
          <a href="<?= e(baseUrl('user/bookings.php')) ?>" class="btn btn-sm <?= $filterStatus === '' ? 'btn-charcoal' : 'btn-outline-secondary' ?> rounded-pill px-3">Semua</a>
          <?php foreach ($allowedStatuses as $st): ?>
            <a href="<?= e(baseUrl('user/bookings.php?status=' . urlencode($st))) ?>" class="btn btn-sm <?= $filterStatus === $st ? 'btn-charcoal' : 'btn-outline-secondary' ?> rounded-pill px-3">
              <?= e($st) ?>
            </a>
          <?php endforeach; ?>
        </div>

        <?php if (empty($bookings)): ?>
          <div class="ob-card p-5 text-center text-muted">
            <i class="bi bi-calendar2-x fs-1 d-block mb-2"></i>
            <p class="mb-3">Belum ada data booking ditemukan.</p>
            <a href="<?= e(baseUrl('user/booking.php')) ?>" class="btn btn-gold btn-sm">Buat Booking Sekarang</a>
          </div>
        <?php else: ?>
          <div class="d-grid gap-3">
            <?php foreach ($bookings as $b): ?>
              <?php
                $canCancel = in_array($b['status'], ['Menunggu', 'Dikonfirmasi'], true)
                    && strtotime($b['booking_date'] . ' ' . $b['start_time']) > time();
                $canPay = ($b['payment_method'] ?? '') !== 'Tunai'
                    && !in_array($b['status'], ['Dibatalkan', 'Ditolak'], true)
                    && in_array($b['payment_status'] ?? 'Belum Dibayar', ['Belum Dibayar', 'Ditolak', 'Menunggu Verifikasi'], true);
              ?>
              <div class="ob-card p-4">
                <div class="d-flex flex-column flex-md-row justify-content-between gap-3">
                  <div>
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                      <span class="fw-bold"><?= e($b['booking_code']) ?></span>
                      <span class="badge <?= e(bookingStatusBadge($b['status'])) ?>"><?= e($b['status']) ?></span>
                      <span class="badge <?= e(paymentStatusBadge($b['payment_status'] ?? 'Belum Dibayar')) ?>">
                        <?= e($b['payment_method'] ?? 'Tunai') ?> &bull; <?= e($b['payment_status'] ?? 'Belum Dibayar') ?>
                      </span>
                    </div>

                    <h2 class="h5 fw-bold mb-1"><?= e($b['service_name']) ?></h2>
                    <div class="small text-muted mb-1">
                      <i class="bi bi-person-badge me-1"></i>Artist / Barber: <strong><?= e($b['barber_name']) ?></strong>
                      &bull; <i class="bi bi-clock ms-1 me-1"></i><?= (int) $b['duration_minutes'] ?> menit
                    </div>
                    <div class="small text-muted">
                      <i class="bi bi-calendar-event me-1"></i><?= e(formatTanggalIndo($b['booking_date'])) ?>
                      &bull; Jam <strong><?= e(substr($b['start_time'], 0, 5)) ?> - <?= e(substr($b['end_time'], 0, 5)) ?> WIB</strong>
                    </div>

                    <?php if (!empty($b['notes'])): ?>
                      <div class="small text-muted mt-2"><i class="bi bi-chat-left-text me-1"></i>Catatan Anda: <?= e($b['notes']) ?></div>
                    <?php endif; ?>
                    <?php if (!empty($b['admin_note'])): ?>
                      <div class="small text-danger mt-1"><i class="bi bi-info-circle me-1"></i>Info Admin: <?= e($b['admin_note']) ?></div>
                    <?php endif; ?>
                  </div>

                  <div class="d-flex flex-column align-items-md-end justify-content-between gap-2">
                    <div class="so-price fs-5"><?= formatRupiah($b['total_price']) ?></div>

                    <div class="d-flex flex-wrap gap-2">
                      <?php if ($canPay): ?>
                        <a href="<?= e(baseUrl('user/payment.php?booking_id=' . (int) $b['id'])) ?>" class="btn btn-gold btn-sm">
                          <i class="bi bi-credit-card me-1"></i>
                          <?= !empty($b['proof_image']) ? 'Lihat / Ganti Bukti' : 'Bayar &amp; Unggah Bukti' ?>
                        </a>
                      <?php elseif (($b['payment_method'] ?? '') !== 'Tunai'): ?>
                        <a href="<?= e(baseUrl('user/payment.php?booking_id=' . (int) $b['id'])) ?>" class="btn btn-outline-secondary btn-sm">
                          Detail Pembayaran
                        </a>
                      <?php endif; ?>

                      <?php if ($canCancel): ?>
                        <form method="POST" class="d-inline">
                          <?= csrfField() ?>
                          <input type="hidden" name="action" value="cancel">
                          <input type="hidden" name="booking_id" value="<?= (int) $b['id'] ?>">
                          <button type="submit" class="btn btn-outline-danger btn-sm" data-confirm="Batalkan booking <?= e($b['booking_code']) ?>?">
                            <i class="bi bi-x-circle me-1"></i> Batalkan
                          </button>
                        </form>
                      <?php endif; ?>
                    </div>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
