<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/upload.php';
requireCustomer();

$pdo = getDB();
$userId = (int) currentUser()['id'];
$bookingId = (int) ($_GET['booking_id'] ?? $_POST['booking_id'] ?? 0);

$stmt = $pdo->prepare(
    "SELECT b.*, s.name AS service_name, br.name AS barber_name,
            p.id AS payment_id, p.method, p.amount, p.proof_image, p.sender_name, p.payment_note, p.status AS payment_status, p.admin_note AS payment_admin_note
     FROM bookings b
     JOIN services s ON s.id = b.service_id
     JOIN barbers br ON br.id = b.barber_id
     JOIN payments p ON p.booking_id = b.id
     WHERE b.id = ? AND b.user_id = ?
     LIMIT 1"
);
$stmt->execute([$bookingId, $userId]);
$booking = $stmt->fetch();

if (!$booking) {
    setFlash('danger', 'Data booking tidak ditemukan.');
    redirect('user/bookings.php');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    if ($booking['method'] === 'Tunai') {
        $errors[] = 'Pembayaran tunai dilakukan langsung di tempat, tidak memerlukan unggah bukti.';
    } elseif (in_array($booking['status'], ['Dibatalkan', 'Ditolak'], true)) {
        $errors[] = 'Booking sudah dibatalkan atau ditolak.';
    } elseif ($booking['payment_status'] === 'Lunas') {
        $errors[] = 'Pembayaran ini sudah diverifikasi Lunas.';
    } else {
        $senderName  = trim((string) ($_POST['sender_name'] ?? ''));
        $paymentNote = trim((string) ($_POST['payment_note'] ?? ''));

        if (mb_strlen($senderName) < 2) {
            $errors[] = 'Nama pengirim / pemilik akun wajib diisi.';
        }

        if (empty($errors)) {
            $upload = uploadImage($_FILES['proof_image'] ?? [], 'uploads/payments', 3145728);
            if (!$upload['success']) {
                $errors[] = $upload['error'];
            } else {
                if (!empty($booking['proof_image'])) {
                    deleteUploadedImage($booking['proof_image']);
                }
                $upd = $pdo->prepare(
                    "UPDATE payments
                     SET proof_image = ?, sender_name = ?, payment_note = ?, status = 'Menunggu Verifikasi', paid_at = NOW(), admin_note = NULL
                     WHERE id = ?"
                );
                $upd->execute([$upload['path'], $senderName, $paymentNote, $booking['payment_id']]);

                setFlash('success', 'Bukti pembayaran berhasil diunggah. Menunggu verifikasi dari admin.');
                redirect('user/payment.php?booking_id=' . $bookingId);
            }
        }
    }
}

$pageTitle = 'Pembayaran Booking';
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
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
          <a href="<?= e(baseUrl('user/bookings.php')) ?>" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Riwayat
          </a>
          <span class="badge <?= e(paymentStatusBadge($booking['payment_status'])) ?> fs-6 px-3 py-2">
            Status Pembayaran: <?= e($booking['payment_status']) ?>
          </span>
        </div>

        <div class="row g-4">
          <div class="col-lg-6">
            <div class="ob-card p-4 h-100">
              <h1 class="h4 fw-bold mb-3">Detail Tagihan</h1>
              <div class="bg-light rounded-3 p-3 mb-3 border d-flex justify-content-between align-items-center">
                <div>
                  <div class="small text-muted">Kode Booking</div>
                  <div class="fw-bold fs-5 font-tech"><?= e($booking['booking_code']) ?></div>
                </div>
                <span class="badge <?= e(bookingStatusBadge($booking['status'])) ?>"><?= e($booking['status']) ?></span>
              </div>

              <ul class="list-unstyled small d-grid gap-2 mb-4">
                <li class="d-flex justify-content-between">
                  <span class="text-muted">Layanan</span>
                  <span class="fw-semibold"><?= e($booking['service_name']) ?></span>
                </li>
                <li class="d-flex justify-content-between">
                  <span class="text-muted">Barber / Artist</span>
                  <span class="fw-semibold"><?= e($booking['barber_name']) ?></span>
                </li>
                <li class="d-flex justify-content-between">
                  <span class="text-muted">Jadwal</span>
                  <span class="fw-semibold"><?= e(formatTanggalIndo($booking['booking_date'])) ?> (<?= e(substr($booking['start_time'], 0, 5)) ?>)</span>
                </li>
                <li class="d-flex justify-content-between">
                  <span class="text-muted">Metode Pembayaran</span>
                  <span class="fw-semibold"><?= e($booking['method']) ?></span>
                </li>
                <li class="d-flex justify-content-between pt-2 border-top fs-6">
                  <span class="fw-bold">Nominal Pembayaran</span>
                  <span class="so-price"><?= formatRupiah($booking['amount']) ?></span>
                </li>
              </ul>

              <?php if ($booking['method'] === 'Transfer Bank'): ?>
                <div class="p-3 rounded-3 border bg-light">
                  <div class="fw-bold mb-2 so-accent-gold"><i class="bi bi-bank me-1"></i> Informasi Rekening Studio</div>
                  <div class="small">Bank: <strong><?= e(setting('bank_name')) ?></strong></div>
                  <div class="small">No. Rekening: <strong class="fs-6 font-tech"><?= e(setting('bank_account_number')) ?></strong></div>
                  <div class="small">Atas Nama: <strong><?= e(setting('bank_account_name')) ?></strong></div>
                </div>
              <?php elseif ($booking['method'] === 'QRIS'): ?>
                <div class="p-3 rounded-3 border bg-light text-center">
                  <div class="fw-bold mb-2 so-accent-gold"><i class="bi bi-qr-code-scan me-1"></i> Pembayaran QRIS <?= e(setting('shop_name', 'S.O Barbershop & Tattoo')) ?></div>
                  <img src="<?= e(baseUrl(setting('qris_image', 'assets/images/qris-placeholder.png'))) ?>" alt="QRIS Studio" class="img-fluid rounded-3 border bg-white p-2 mb-2" style="max-width: 220px;">
                  <div class="small text-muted"><?= e(setting('qris_note')) ?></div>
                </div>
              <?php else: ?>
                <div class="alert alert-info border-0 small mb-0">
                  Anda memilih pembayaran <strong>Tunai di tempat</strong>. Silakan melakukan pembayaran di kasir studio saat datang sesuai jadwal.
                </div>
              <?php endif; ?>
            </div>
          </div>

          <div class="col-lg-6">
            <div class="ob-card p-4 h-100">
              <h2 class="h4 fw-bold mb-3">Unggah Bukti Pembayaran</h2>

              <?php if (!empty($booking['payment_admin_note'])): ?>
                <div class="alert alert-warning border-0 small">
                  <strong>Catatan Admin:</strong> <?= e($booking['payment_admin_note']) ?>
                </div>
              <?php endif; ?>

              <?php if (!empty($errors)): ?>
                <div class="alert alert-danger border-0 small">
                  <ul class="mb-0 ps-3">
                    <?php foreach ($errors as $err): ?>
                      <li><?= e($err) ?></li>
                    <?php endforeach; ?>
                  </ul>
                </div>
              <?php endif; ?>

              <?php if (!empty($booking['proof_image'])): ?>
                <div class="mb-3">
                  <div class="small fw-semibold mb-1">Bukti Pembayaran Terunggah:</div>
                  <a href="<?= e(baseUrl($booking['proof_image'])) ?>" target="_blank">
                    <img src="<?= e(baseUrl($booking['proof_image'])) ?>" alt="Bukti Bayar" class="img-fluid rounded-3 border" style="max-height: 220px;">
                  </a>
                  <div class="small text-muted mt-1">Pengirim: <?= e($booking['sender_name']) ?></div>
                </div>
              <?php endif; ?>

              <?php if ($booking['method'] !== 'Tunai' && !in_array($booking['status'], ['Dibatalkan', 'Ditolak'], true) && $booking['payment_status'] !== 'Lunas' && $booking['payment_status'] !== 'Dikembalikan'): ?>
                <form method="POST" enctype="multipart/form-data">
                  <?= csrfField() ?>
                  <input type="hidden" name="booking_id" value="<?= (int) $booking['id'] ?>">

                  <div class="mb-3">
                    <label for="sender_name" class="form-label fw-semibold small">Nama Pengirim / Pemilik E-Wallet <span class="text-danger">*</span></label>
                    <input type="text" id="sender_name" name="sender_name" class="form-control" value="<?= e($booking['sender_name'] ?? currentUser()['name']) ?>" required>
                  </div>

                  <div class="mb-3">
                    <label for="proof_image" class="form-label fw-semibold small">Foto Bukti Transfer / QRIS (JPG/PNG/WEBP, Maks 3MB) <span class="text-danger">*</span></label>
                    <input type="file" id="proof_image" name="proof_image" class="form-control" accept="image/jpeg,image/png,image/webp" data-preview-target="proofPreview" required>
                    <img id="proofPreview" src="#" alt="Preview" class="img-fluid rounded-3 border mt-2 d-none" style="max-height: 180px;">
                  </div>

                  <div class="mb-4">
                    <label for="payment_note" class="form-label fw-semibold small">Catatan (Opsional)</label>
                    <textarea id="payment_note" name="payment_note" rows="2" class="form-control" placeholder="Contoh: Transfer dari BCA / QRIS pukul 10.15"><?= e($booking['payment_note'] ?? '') ?></textarea>
                  </div>

                  <button type="submit" class="btn btn-gold w-100">
                    <i class="bi bi-cloud-arrow-up me-1"></i> Kirim Bukti Pembayaran
                  </button>
                </form>
              <?php else: ?>
                <div class="text-muted small">
                  <?= $booking['payment_status'] === 'Lunas' ? 'Pembayaran telah diverifikasi Lunas oleh admin.' : 'Tidak perlu mengunggah bukti pembayaran untuk status saat ini.' ?>
                </div>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>