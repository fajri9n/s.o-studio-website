<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
requireSuperAdmin();

$pdo = getDB();

$startDate = trim((string) ($_GET['start_date'] ?? date('Y-m-01')));
$endDate   = trim((string) ($_GET['end_date'] ?? date('Y-m-t')));

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)) {
    $startDate = date('Y-m-01');
}
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate)) {
    $endDate = date('Y-m-t');
}

$stmt = $pdo->prepare(
    "SELECT b.booking_code, b.booking_date, b.start_time, b.status AS booking_status, b.total_price,
            u.name AS customer_name, s.name AS service_name, br.name AS barber_name,
            p.method AS payment_method, p.status AS payment_status, p.paid_at
     FROM bookings b
     JOIN users u ON u.id = b.user_id
     JOIN services s ON s.id = b.service_id
     JOIN barbers br ON br.id = b.barber_id
     LEFT JOIN payments p ON p.booking_id = b.id
     WHERE b.booking_date BETWEEN ? AND ?
     ORDER BY b.booking_date DESC, b.start_time DESC"
);
$stmt->execute([$startDate, $endDate]);
$rows = $stmt->fetchAll();

// Export CSV jika diminta
if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="laporan-transaksi-' . $startDate . '-sd-' . $endDate . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Kode Booking', 'Tanggal', 'Jam', 'Pelanggan', 'Layanan', 'Barber', 'Metode Pembayaran', 'Status Pembayaran', 'Status Booking', 'Nominal']);
    foreach ($rows as $r) {
        fputcsv($out, [
            $r['booking_code'],
            $r['booking_date'],
            substr($r['start_time'], 0, 5),
            $r['customer_name'],
            $r['service_name'],
            $r['barber_name'],
            $r['payment_method'] ?? '-',
            $r['payment_status'] ?? '-',
            $r['booking_status'],
            $r['total_price'],
        ]);
    }
    fclose($out);
    exit;
}

$totalLunas = 0.0;
$countLunas = 0;
$countSelesai = 0;
$countBatal = 0;
$byMethod = ['Tunai' => 0.0, 'Transfer Bank' => 0.0, 'QRIS' => 0.0];

foreach ($rows as $r) {
    if (($r['payment_status'] ?? '') === 'Lunas') {
        $totalLunas += (float) $r['total_price'];
        $countLunas++;
        $m = $r['payment_method'] ?? 'Tunai';
        $byMethod[$m] = ($byMethod[$m] ?? 0.0) + (float) $r['total_price'];
    }
    if ($r['booking_status'] === 'Selesai') {
        $countSelesai++;
    }
    if (in_array($r['booking_status'], ['Dibatalkan', 'Ditolak'], true)) {
        $countBatal++;
    }
}

$adminPageTitle = 'Laporan Transaksi';
require_once __DIR__ . '/../includes/admin_layout_top.php';
?>

<div class="ob-card p-3 p-md-4 mb-4 no-print">
  <form method="GET" class="row g-2 align-items-end">
    <div class="col-6 col-md-3">
      <label class="form-label small fw-semibold">Dari Tanggal</label>
      <input type="date" name="start_date" class="form-control form-control-sm" value="<?= e($startDate) ?>">
    </div>
    <div class="col-6 col-md-3">
      <label class="form-label small fw-semibold">Sampai Tanggal</label>
      <input type="date" name="end_date" class="form-control form-control-sm" value="<?= e($endDate) ?>">
    </div>
    <div class="col-md-6 d-flex flex-wrap gap-2">
      <button type="submit" class="btn btn-charcoal btn-sm">Tampilkan</button>
      <a href="<?= e(baseUrl('admin/reports.php?start_date=' . urlencode($startDate) . '&end_date=' . urlencode($endDate) . '&export=csv')) ?>" class="btn btn-outline-success btn-sm">
        <i class="bi bi-file-earmark-spreadsheet me-1"></i> Export CSV
      </a>
      <button type="button" onclick="window.print()" class="btn btn-outline-dark btn-sm">
        <i class="bi bi-printer me-1"></i> Cetak
      </button>
    </div>
  </form>
</div>

<div class="row g-3 mb-4">
  <div class="col-6 col-lg-3">
    <div class="ob-stat-card">
      <div class="small text-muted">Pendapatan Lunas</div>
      <div class="h4 fw-bold mb-0" style="color: #9a742b;"><?= formatRupiah($totalLunas) ?></div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="ob-stat-card">
      <div class="small text-muted">Transaksi Lunas</div>
      <div class="h4 fw-bold mb-0"><?= $countLunas ?> transaksi</div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="ob-stat-card">
      <div class="small text-muted">Booking Selesai</div>
      <div class="h4 fw-bold mb-0 text-success"><?= $countSelesai ?></div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="ob-stat-card">
      <div class="small text-muted">Batal / Ditolak</div>
      <div class="h4 fw-bold mb-0 text-danger"><?= $countBatal ?></div>
    </div>
  </div>
</div>

<div class="row g-3 mb-4">
  <?php foreach ($byMethod as $methodName => $amount): ?>
    <div class="col-md-4">
      <div class="ob-card p-3 d-flex justify-content-between align-items-center">
        <span class="small fw-semibold"><?= e($methodName) ?> (Lunas)</span>
        <span class="fw-bold"><?= formatRupiah($amount) ?></span>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<div class="ob-card p-3 p-md-4">
  <h2 class="h5 fw-bold mb-3">Rincian Transaksi (<?= e(date('d/m/Y', strtotime($startDate))) ?> - <?= e(date('d/m/Y', strtotime($endDate))) ?>)</h2>
  <?php if (empty($rows)): ?>
    <div class="text-center py-4 text-muted">Tidak ada transaksi pada periode tanggal ini.</div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table table-sm table-hover align-middle mb-0">
        <thead class="table-light small">
          <tr>
            <th>Kode</th>
            <th>Tanggal</th>
            <th>Pelanggan</th>
            <th>Layanan &amp; Barber</th>
            <th>Metode</th>
            <th>Status Booking</th>
            <th>Status Bayar</th>
            <th class="text-end">Nominal</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <tr class="small">
              <td class="fw-semibold"><?= e($r['booking_code']) ?></td>
              <td><?= e(date('d/m/Y', strtotime($r['booking_date']))) ?> <?= e(substr($r['start_time'], 0, 5)) ?></td>
              <td><?= e($r['customer_name']) ?></td>
              <td><?= e($r['service_name']) ?> <span class="text-muted">(<?= e($r['barber_name']) ?>)</span></td>
              <td><?= e($r['payment_method'] ?? '-') ?></td>
              <td><span class="badge <?= e(bookingStatusBadge($r['booking_status'])) ?>"><?= e($r['booking_status']) ?></span></td>
              <td><span class="badge <?= e(paymentStatusBadge($r['payment_status'] ?? 'Belum Dibayar')) ?>"><?= e($r['payment_status'] ?? '-') ?></span></td>
              <td class="text-end fw-semibold"><?= formatRupiah($r['total_price']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/admin_layout_bottom.php'; ?>
