<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
requireAdmin();

$pdo     = getDB();
$isSuper = isSuperAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action    = $_POST['action'] ?? '';
    $bookingId = (int) ($_POST['booking_id'] ?? 0);
    $adminNote = trim((string) ($_POST['admin_note'] ?? ''));

    // Admin biasa hanya diperbolehkan membatalkan booking
    if (!$isSuper && $action !== 'cancel') {
        setFlash('danger', 'Akses ditolak. Role Admin hanya diperbolehkan membatalkan booking.');
        redirect('admin/bookings.php');
    }

    $stmt = $pdo->prepare(
        "SELECT b.*, p.id AS payment_id, p.method AS payment_method, p.status AS payment_status
         FROM bookings b
         LEFT JOIN payments p ON p.booking_id = b.id
         WHERE b.id = ? LIMIT 1"
    );
    $stmt->execute([$bookingId]);
    $booking = $stmt->fetch();

    if (!$booking) {
        setFlash('danger', 'Data booking tidak ditemukan.');
    } else {
        if ($action === 'confirm' && $booking['status'] === 'Menunggu') {
            $pdo->prepare("UPDATE bookings SET status = 'Dikonfirmasi', admin_note = ? WHERE id = ?")
                ->execute([$adminNote !== '' ? $adminNote : null, $bookingId]);
            setFlash('success', 'Booking ' . $booking['booking_code'] . ' berhasil dikonfirmasi.');
        } elseif ($action === 'reject' && in_array($booking['status'], ['Menunggu', 'Dikonfirmasi'], true)) {
            $pdo->beginTransaction();
            $pdo->prepare("UPDATE bookings SET status = 'Ditolak', admin_note = ? WHERE id = ?")
                ->execute([$adminNote !== '' ? $adminNote : 'Ditolak oleh admin', $bookingId]);
            if (($booking['payment_status'] ?? '') === 'Lunas' && !empty($booking['payment_id'])) {
                $pdo->prepare("UPDATE payments SET status = 'Dikembalikan', admin_note = 'Booking ditolak admin' WHERE id = ?")
                    ->execute([$booking['payment_id']]);
            }
            $pdo->commit();
            setFlash('warning', 'Booking ' . $booking['booking_code'] . ' ditolak dan slot jadwal kembali tersedia.');
        } elseif ($action === 'complete' && $booking['status'] === 'Dikonfirmasi') {
            $pdo->beginTransaction();
            $pdo->prepare("UPDATE bookings SET status = 'Selesai', admin_note = ? WHERE id = ?")
                ->execute([$adminNote !== '' ? $adminNote : $booking['admin_note'], $bookingId]);
            // Jika tunai dan belum dibayar, otomatis tandai lunas saat diselesaikan jika diminta
            if (($_POST['mark_cash_paid'] ?? '') === '1' && ($booking['payment_method'] ?? '') === 'Tunai' && ($booking['payment_status'] ?? '') !== 'Lunas') {
                $pdo->prepare("UPDATE payments SET status = 'Lunas', paid_at = NOW(), verified_by = ?, verified_at = NOW() WHERE id = ?")
                    ->execute([currentUser()['id'], $booking['payment_id']]);
            }
            $pdo->commit();
            setFlash('success', 'Booking ' . $booking['booking_code'] . ' ditandai selesai.');
        } elseif ($action === 'cancel' && in_array($booking['status'], ['Menunggu', 'Dikonfirmasi'], true)) {
            $pdo->beginTransaction();
            $pdo->prepare("UPDATE bookings SET status = 'Dibatalkan', cancelled_at = NOW(), admin_note = ? WHERE id = ?")
                ->execute([$adminNote !== '' ? $adminNote : 'Dibatalkan oleh admin', $bookingId]);
            if (($booking['payment_status'] ?? '') === 'Lunas' && !empty($booking['payment_id'])) {
                $pdo->prepare("UPDATE payments SET status = 'Dikembalikan', admin_note = 'Booking dibatalkan admin' WHERE id = ?")
                    ->execute([$booking['payment_id']]);
            }
            $pdo->commit();
            setFlash('info', 'Booking ' . $booking['booking_code'] . ' dibatalkan dan slot kembali tersedia.');
        }
    }
    redirect('admin/bookings.php');
}

$filterStatus = trim((string) ($_GET['status'] ?? ''));
$filterBarber = (int) ($_GET['barber_id'] ?? 0);
$filterDate   = trim((string) ($_GET['date'] ?? ''));
$search       = trim((string) ($_GET['q'] ?? ''));

$where = ['1=1'];
$params = [];

if (in_array($filterStatus, ['Menunggu', 'Dikonfirmasi', 'Selesai', 'Ditolak', 'Dibatalkan'], true)) {
    $where[] = 'b.status = ?';
    $params[] = $filterStatus;
}
if ($filterBarber > 0) {
    $where[] = 'b.barber_id = ?';
    $params[] = $filterBarber;
}
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $filterDate)) {
    $where[] = 'b.booking_date = ?';
    $params[] = $filterDate;
}
if ($search !== '') {
    $where[] = '(b.booking_code LIKE ? OR u.name LIKE ? OR u.phone LIKE ?)';
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$sql = "SELECT b.*, u.name AS customer_name, u.phone AS customer_phone, u.email AS customer_email,
               s.name AS service_name, s.duration_minutes, br.name AS barber_name,
               p.method AS payment_method, p.status AS payment_status
        FROM bookings b
        JOIN users u ON u.id = b.user_id
        JOIN services s ON s.id = b.service_id
        JOIN barbers br ON br.id = b.barber_id
        LEFT JOIN payments p ON p.booking_id = b.id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY b.booking_date DESC, b.start_time DESC, b.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$bookings = $stmt->fetchAll();

$barbersList = $pdo->query('SELECT id, name FROM barbers ORDER BY name ASC')->fetchAll();

$adminPageTitle = 'Data Booking';
require_once __DIR__ . '/../includes/admin_layout_top.php';
?>

<!-- Filter -->
<div class="ob-card p-3 p-md-4 mb-4">
  <form method="GET" action="<?= e(baseUrl('admin/bookings.php')) ?>" class="row g-2 align-items-end">
    <div class="col-md-3">
      <label class="form-label small fw-semibold">Cari Kode / Pelanggan</label>
      <input type="text" name="q" class="form-control form-control-sm" value="<?= e($search) ?>" placeholder="BRB-... atau nama">
    </div>
    <div class="col-6 col-md-2">
      <label class="form-label small fw-semibold">Status</label>
      <select name="status" class="form-select form-select-sm">
        <option value="">Semua Status</option>
        <?php foreach (['Menunggu', 'Dikonfirmasi', 'Selesai', 'Ditolak', 'Dibatalkan'] as $st): ?>
          <option value="<?= e($st) ?>" <?= $filterStatus === $st ? 'selected' : '' ?>><?= e($st) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-6 col-md-2">
      <label class="form-label small fw-semibold">Barber</label>
      <select name="barber_id" class="form-select form-select-sm">
        <option value="0">Semua Barber</option>
        <?php foreach ($barbersList as $br): ?>
          <option value="<?= (int) $br['id'] ?>" <?= $filterBarber === (int) $br['id'] ? 'selected' : '' ?>><?= e($br['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-6 col-md-2">
      <label class="form-label small fw-semibold">Tanggal</label>
      <input type="date" name="date" class="form-control form-control-sm" value="<?= e($filterDate) ?>">
    </div>
    <div class="col-6 col-md-3 d-flex gap-2">
      <button type="submit" class="btn btn-charcoal btn-sm flex-grow-1">Filter</button>
      <a href="<?= e(baseUrl('admin/bookings.php')) ?>" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center justify-content-center px-3">Reset</a>
    </div>
  </form>
</div>

<!-- Tabel Booking -->
<div class="ob-card p-3 p-md-4">
  <?php if (empty($bookings)): ?>
    <div class="text-center py-5 text-muted">Tidak ada data booking yang cocok dengan filter.</div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light small">
          <tr>
            <th>Kode &amp; Pelanggan</th>
            <th>Layanan &amp; Barber</th>
            <th>Tanggal &amp; Jam</th>
            <th>Pembayaran</th>
            <th>Status</th>
            <th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($bookings as $b): ?>
            <tr>
              <td>
                <div class="fw-bold small"><?= e($b['booking_code']) ?></div>
                <div class="small"><?= e($b['customer_name']) ?></div>
                <div class="text-muted" style="font-size: 0.76rem;"><?= e($b['customer_phone']) ?></div>
              </td>
              <td>
                <div class="small fw-semibold"><?= e($b['service_name']) ?></div>
                <div class="text-muted" style="font-size: 0.78rem;">Barber: <?= e($b['barber_name']) ?></div>
                <?php if (!empty($b['notes'])): ?>
                  <div class="text-muted fst-italic" style="font-size: 0.74rem;">"<?= e($b['notes']) ?>"</div>
                <?php endif; ?>
              </td>
              <td class="small">
                <div class="fw-semibold"><?= e(date('d/m/Y', strtotime($b['booking_date']))) ?></div>
                <div class="text-muted"><?= e(substr($b['start_time'], 0, 5)) ?> - <?= e(substr($b['end_time'], 0, 5)) ?></div>
              </td>
              <td>
                <div class="small fw-bold"><?= formatRupiah($b['total_price']) ?></div>
                <span class="badge <?= e(paymentStatusBadge($b['payment_status'] ?? 'Belum Dibayar')) ?>">
                  <?= e($b['payment_method'] ?? '-') ?>: <?= e($b['payment_status'] ?? '-') ?>
                </span>
              </td>
              <td><span class="badge <?= e(bookingStatusBadge($b['status'])) ?>"><?= e($b['status']) ?></span></td>
              <td class="text-end">
                <div class="d-inline-flex flex-wrap justify-content-end gap-1">
                  <?php if ($isSuper): ?>
                    <?php if ($b['status'] === 'Menunggu'): ?>
                      <form method="POST" class="d-inline">
                        <?= csrfField() ?>
                        <input type="hidden" name="booking_id" value="<?= (int) $b['id'] ?>">
                        <input type="hidden" name="action" value="confirm">
                        <button type="submit" class="btn btn-success btn-sm" title="Konfirmasi">
                          <i class="bi bi-check-lg"></i> Terima
                        </button>
                      </form>
                      <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#rejectModal<?= (int) $b['id'] ?>">
                        <i class="bi bi-x-lg"></i> Tolak
                      </button>
                    <?php elseif ($b['status'] === 'Dikonfirmasi'): ?>
                      <form method="POST" class="d-inline">
                        <?= csrfField() ?>
                        <input type="hidden" name="booking_id" value="<?= (int) $b['id'] ?>">
                        <input type="hidden" name="action" value="complete">
                        <input type="hidden" name="mark_cash_paid" value="1">
                        <button type="submit" class="btn btn-primary btn-sm" data-confirm="Tandai booking <?= e($b['booking_code']) ?> sudah selesai?">
                          <i class="bi bi-check2-all"></i> Selesai
                        </button>
                      </form>
                    <?php endif; ?>
                  <?php endif; ?>

                  <?php if (in_array($b['status'], ['Menunggu', 'Dikonfirmasi'], true)): ?>
                    <form method="POST" class="d-inline">
                      <?= csrfField() ?>
                      <input type="hidden" name="booking_id" value="<?= (int) $b['id'] ?>">
                      <input type="hidden" name="action" value="cancel">
                      <button type="submit" class="btn btn-outline-danger btn-sm" data-confirm="Batalkan booking <?= e($b['booking_code']) ?>?">
                        <i class="bi bi-x-circle me-1"></i> Batalkan
                      </button>
                    </form>
                  <?php endif; ?>

                  <?php if ($isSuper): ?>
                    <a href="<?= e(baseUrl('admin/payments.php?q=' . urlencode($b['booking_code']))) ?>" class="btn btn-outline-dark btn-sm" title="Lihat Pembayaran">
                      <i class="bi bi-credit-card"></i>
                    </a>
                  <?php endif; ?>
                </div>

                <?php if ($isSuper): ?>
                  <!-- Modal Tolak -->
                  <div class="modal fade text-start" id="rejectModal<?= (int) $b['id'] ?>" tabindex="-1">
                    <div class="modal-dialog">
                      <form method="POST" class="modal-content">
                        <?= csrfField() ?>
                        <input type="hidden" name="booking_id" value="<?= (int) $b['id'] ?>">
                        <input type="hidden" name="action" value="reject">
                        <div class="modal-header">
                          <h5 class="modal-title">Tolak Booking <?= e($b['booking_code']) ?></h5>
                          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                          <label class="form-label small fw-semibold">Alasan Penolakan (ditampilkan ke pelanggan)</label>
                          <textarea name="admin_note" rows="3" class="form-control" placeholder="Contoh: Barber/Artist berhalangan hadir mendadak" required></textarea>
                        </div>
                        <div class="modal-footer">
                          <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                          <button type="submit" class="btn btn-danger btn-sm">Tolak Booking</button>
                        </div>
                      </form>
                    </div>
                  </div>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/admin_layout_bottom.php'; ?>
