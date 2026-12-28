<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
requireSuperAdmin();

$pdo = getDB();
$adminId = (int) currentUser()['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action    = $_POST['action'] ?? '';
    $paymentId = (int) ($_POST['payment_id'] ?? 0);
    $adminNote = trim((string) ($_POST['admin_note'] ?? ''));

    $stmt = $pdo->prepare('SELECT p.*, b.id AS booking_id, b.booking_code, b.status AS booking_status FROM payments p JOIN bookings b ON b.id = p.booking_id WHERE p.id = ? LIMIT 1');
    $stmt->execute([$paymentId]);
    $payment = $stmt->fetch();

    if (!$payment) {
        setFlash('danger', 'Data pembayaran tidak ditemukan.');
    } else {
        if ($action === 'verify') {
            $pdo->beginTransaction();
            $pdo->prepare("UPDATE payments SET status = 'Lunas', verified_by = ?, verified_at = NOW(), paid_at = COALESCE(paid_at, NOW()), admin_note = ? WHERE id = ?")
                ->execute([$adminId, $adminNote !== '' ? $adminNote : null, $paymentId]);
            if (isset($_POST['confirm_booking']) && $payment['booking_status'] === 'Menunggu') {
                $pdo->prepare("UPDATE bookings SET status = 'Dikonfirmasi' WHERE id = ?")->execute([$payment['booking_id']]);
            }
            $pdo->commit();
            setFlash('success', 'Pembayaran ' . $payment['booking_code'] . ' diverifikasi Lunas.');
        } elseif ($action === 'reject') {
            $pdo->prepare("UPDATE payments SET status = 'Ditolak', verified_by = ?, verified_at = NOW(), admin_note = ? WHERE id = ?")
                ->execute([$adminId, $adminNote !== '' ? $adminNote : 'Bukti pembayaran ditolak. Silakan unggah ulang.', $paymentId]);
            setFlash('warning', 'Bukti pembayaran ' . $payment['booking_code'] . ' ditolak.');
        } elseif ($action === 'refund') {
            $pdo->prepare("UPDATE payments SET status = 'Dikembalikan', verified_by = ?, verified_at = NOW(), admin_note = ? WHERE id = ?")
                ->execute([$adminId, $adminNote !== '' ? $adminNote : 'Dana dikembalikan ke pelanggan.', $paymentId]);
            setFlash('info', 'Status pembayaran ' . $payment['booking_code'] . ' diubah menjadi Dikembalikan.');
        }
    }
    redirect('admin/payments.php');
}

$filterStatus = trim((string) ($_GET['status'] ?? ''));
$filterMethod = trim((string) ($_GET['method'] ?? ''));
$q            = trim((string) ($_GET['q'] ?? ''));

$where = ['1=1'];
$params = [];
$payStatuses = ['Belum Dibayar', 'Menunggu Verifikasi', 'Lunas', 'Ditolak', 'Dikembalikan'];
$payMethods  = ['Tunai', 'Transfer Bank', 'QRIS'];

if (in_array($filterStatus, $payStatuses, true)) {
    $where[] = 'p.status = ?';
    $params[] = $filterStatus;
}
if (in_array($filterMethod, $payMethods, true)) {
    $where[] = 'p.method = ?';
    $params[] = $filterMethod;
}
if ($q !== '') {
    $where[] = '(b.booking_code LIKE ? OR u.name LIKE ?)';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
}

$sql = "SELECT p.*, b.booking_code, b.booking_date, b.start_time, b.status AS booking_status,
               u.name AS customer_name, u.phone AS customer_phone, s.name AS service_name
        FROM payments p
        JOIN bookings b ON b.id = p.booking_id
        JOIN users u ON u.id = b.user_id
        JOIN services s ON s.id = b.service_id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY FIELD(p.status, 'Menunggu Verifikasi', 'Belum Dibayar', 'Ditolak', 'Lunas', 'Dikembalikan'), p.updated_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$payments = $stmt->fetchAll();

$adminPageTitle = 'Pembayaran';
require_once __DIR__ . '/../includes/admin_layout_top.php';
?>

<div class="ob-card p-3 p-md-4 mb-4">
  <form method="GET" action="<?= e(baseUrl('admin/payments.php')) ?>" class="row g-2 align-items-end">
    <div class="col-md-3">
      <label class="form-label small fw-semibold">Cari Kode Booking / Pelanggan</label>
      <input type="text" name="q" class="form-control form-control-sm" value="<?= e($q) ?>" placeholder="BRB-... atau nama">
    </div>
    <div class="col-6 col-md-3">
      <label class="form-label small fw-semibold">Status Pembayaran</label>
      <select name="status" class="form-select form-select-sm">
        <option value="">Semua Status</option>
        <?php foreach ($payStatuses as $st): ?>
          <option value="<?= e($st) ?>" <?= $filterStatus === $st ? 'selected' : '' ?>><?= e($st) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-6 col-md-3">
      <label class="form-label small fw-semibold">Metode</label>
      <select name="method" class="form-select form-select-sm">
        <option value="">Semua Metode</option>
        <?php foreach ($payMethods as $m): ?>
          <option value="<?= e($m) ?>" <?= $filterMethod === $m ? 'selected' : '' ?>><?= e($m) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-3 d-flex gap-2">
      <button type="submit" class="btn btn-charcoal btn-sm flex-grow-1">Filter</button>
      <a href="<?= e(baseUrl('admin/payments.php')) ?>" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center justify-content-center px-3">Reset</a>
    </div>
  </form>
</div>

<div class="ob-card p-3 p-md-4">
  <?php if (empty($payments)): ?>
    <div class="text-center py-5 text-muted">Tidak ada data pembayaran ditemukan.</div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light small">
          <tr>
            <th>Kode &amp; Pelanggan</th>
            <th>Metode &amp; Nominal</th>
            <th>Bukti Bayar</th>
            <th>Status</th>
            <th class="text-end">Verifikasi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($payments as $p): ?>
            <tr>
              <td>
                <div class="fw-bold small"><?= e($p['booking_code']) ?></div>
                <div class="small"><?= e($p['customer_name']) ?></div>
                <div class="text-muted" style="font-size: 0.76rem;"><?= e($p['service_name']) ?> &bull; <?= e(date('d/m/Y', strtotime($p['booking_date']))) ?></div>
              </td>
              <td>
                <div class="fw-bold small" style="color: #9a742b;"><?= formatRupiah($p['amount']) ?></div>
                <div class="small text-muted"><?= e($p['method']) ?></div>
                <?php if (!empty($p['sender_name'])): ?>
                  <div class="text-muted" style="font-size: 0.75rem;">Pengirim: <?= e($p['sender_name']) ?></div>
                <?php endif; ?>
              </td>
              <td>
                <?php if (!empty($p['proof_image'])): ?>
                  <button type="button" class="btn btn-outline-dark btn-sm" data-bs-toggle="modal" data-bs-target="#proofModal<?= (int) $p['id'] ?>">
                    <i class="bi bi-image me-1"></i> Lihat Bukti
                  </button>
                <?php else: ?>
                  <span class="small text-muted"><?= $p['method'] === 'Tunai' ? 'Bayar di kasir' : 'Belum diunggah' ?></span>
                <?php endif; ?>
              </td>
              <td>
                <span class="badge <?= e(paymentStatusBadge($p['status'])) ?>"><?= e($p['status']) ?></span>
                <?php if (!empty($p['admin_note'])): ?>
                  <div class="text-muted mt-1" style="font-size: 0.74rem;"><?= e($p['admin_note']) ?></div>
                <?php endif; ?>
              </td>
              <td class="text-end">
                <div class="d-inline-flex flex-wrap justify-content-end gap-1">
                  <?php if (in_array($p['status'], ['Belum Dibayar', 'Menunggu Verifikasi', 'Ditolak'], true)): ?>
                    <form method="POST" class="d-inline">
                      <?= csrfField() ?>
                      <input type="hidden" name="payment_id" value="<?= (int) $p['id'] ?>">
                      <input type="hidden" name="action" value="verify">
                      <input type="hidden" name="confirm_booking" value="1">
                      <button type="submit" class="btn btn-success btn-sm" data-confirm="Verifikasi pembayaran <?= e($p['booking_code']) ?> sebagai Lunas?">
                        <i class="bi bi-check-circle"></i> Lunas
                      </button>
                    </form>
                  <?php endif; ?>

                  <?php if ($p['status'] === 'Menunggu Verifikasi'): ?>
                    <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#rejectPayModal<?= (int) $p['id'] ?>">
                      Tolak
                    </button>
                  <?php endif; ?>

                  <?php if ($p['status'] === 'Lunas'): ?>
                    <button type="button" class="btn btn-outline-info btn-sm" data-bs-toggle="modal" data-bs-target="#refundPayModal<?= (int) $p['id'] ?>">
                      Refund
                    </button>
                  <?php endif; ?>
                </div>

                <!-- Modal Bukti -->
                <?php if (!empty($p['proof_image'])): ?>
                  <div class="modal fade text-start" id="proofModal<?= (int) $p['id'] ?>" tabindex="-1">
                    <div class="modal-dialog modal-dialog-centered">
                      <div class="modal-content">
                        <div class="modal-header">
                          <h5 class="modal-title">Bukti Pembayaran <?= e($p['booking_code']) ?></h5>
                          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body text-center">
                          <img src="<?= e(baseUrl($p['proof_image'])) ?>" alt="Bukti Pembayaran" class="img-fluid rounded-3 border mb-3">
                          <div class="small text-muted text-start">
                            <div><strong>Pengirim:</strong> <?= e($p['sender_name'] ?? '-') ?></div>
                            <div><strong>Nominal:</strong> <?= formatRupiah($p['amount']) ?></div>
                            <div><strong>Catatan:</strong> <?= e($p['payment_note'] ?? '-') ?></div>
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>
                <?php endif; ?>

                <!-- Modal Tolak Pembayaran -->
                <div class="modal fade text-start" id="rejectPayModal<?= (int) $p['id'] ?>" tabindex="-1">
                  <div class="modal-dialog">
                    <form method="POST" class="modal-content">
                      <?= csrfField() ?>
                      <input type="hidden" name="payment_id" value="<?= (int) $p['id'] ?>">
                      <input type="hidden" name="action" value="reject">
                      <div class="modal-header">
                        <h5 class="modal-title">Tolak Bukti Pembayaran</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                      </div>
                      <div class="modal-body">
                        <label class="form-label small fw-semibold">Alasan Penolakan</label>
                        <textarea name="admin_note" rows="3" class="form-control" placeholder="Contoh: Nominal transfer tidak sesuai atau gambar buram" required></textarea>
                      </div>
                      <div class="modal-footer">
                        <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-danger btn-sm">Tolak Bukti</button>
                      </div>
                    </form>
                  </div>
                </div>

                <!-- Modal Refund -->
                <div class="modal fade text-start" id="refundPayModal<?= (int) $p['id'] ?>" tabindex="-1">
                  <div class="modal-dialog">
                    <form method="POST" class="modal-content">
                      <?= csrfField() ?>
                      <input type="hidden" name="payment_id" value="<?= (int) $p['id'] ?>">
                      <input type="hidden" name="action" value="refund">
                      <div class="modal-header">
                        <h5 class="modal-title">Tandai Dikembalikan (Refund)</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                      </div>
                      <div class="modal-body">
                        <label class="form-label small fw-semibold">Catatan Pengembalian Dana</label>
                        <textarea name="admin_note" rows="3" class="form-control" placeholder="Contoh: Dana dikembalikan via transfer BCA" required></textarea>
                      </div>
                      <div class="modal-footer">
                        <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-info btn-sm text-white">Simpan Refund</button>
                      </div>
                    </form>
                  </div>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/admin_layout_bottom.php'; ?>
