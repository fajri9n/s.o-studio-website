<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
requireSuperAdmin();

$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'create' || $action === 'update') {
        $id           = (int) ($_POST['id'] ?? 0);
        $barberId     = (int) ($_POST['barber_id'] ?? 0);
        $dayOfWeek    = (int) ($_POST['day_of_week'] ?? 1);
        $startTime    = trim((string) ($_POST['start_time'] ?? ''));
        $endTime      = trim((string) ($_POST['end_time'] ?? ''));
        $slotInterval = max(15, (int) ($_POST['slot_interval'] ?? 30));
        $isActive     = isset($_POST['is_active']) ? 1 : 0;

        if ($barberId <= 0 || $dayOfWeek < 1 || $dayOfWeek > 7 || $startTime === '' || $endTime === '') {
            setFlash('danger', 'Lengkapi semua field jadwal.');
            redirect('admin/schedules.php');
        }

        $sNorm = strlen($startTime) === 5 ? $startTime . ':00' : $startTime;
        $eNorm = strlen($endTime) === 5 ? $endTime . ':00' : $endTime;

        if ($sNorm >= $eNorm) {
            setFlash('danger', 'Jam selesai harus lebih besar dari jam mulai.');
            redirect('admin/schedules.php?barber_id=' . $barberId);
        }

        // Cek bentrok jadwal di hari yang sama untuk barber tersebut
        $overlap = $pdo->prepare(
            'SELECT id FROM schedules WHERE barber_id = ? AND day_of_week = ? AND id <> ? AND start_time < ? AND end_time > ? LIMIT 1'
        );
        $overlap->execute([$barberId, $dayOfWeek, $id, $eNorm, $sNorm]);
        if ($overlap->fetch()) {
            setFlash('danger', 'Jadwal bertabrakan dengan jam kerja yang sudah ada untuk barber pada hari tersebut.');
            redirect('admin/schedules.php?barber_id=' . $barberId);
        }

        if ($action === 'create') {
            $pdo->prepare('INSERT INTO schedules (barber_id, day_of_week, start_time, end_time, slot_interval, is_active) VALUES (?, ?, ?, ?, ?, ?)')
                ->execute([$barberId, $dayOfWeek, $sNorm, $eNorm, $slotInterval, $isActive]);
            setFlash('success', 'Jadwal barber berhasil ditambahkan.');
        } else {
            $pdo->prepare('UPDATE schedules SET barber_id = ?, day_of_week = ?, start_time = ?, end_time = ?, slot_interval = ?, is_active = ? WHERE id = ?')
                ->execute([$barberId, $dayOfWeek, $sNorm, $eNorm, $slotInterval, $isActive, $id]);
            setFlash('success', 'Jadwal barber berhasil diperbarui.');
        }
        redirect('admin/schedules.php?barber_id=' . $barberId);
    } elseif ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $pdo->prepare('DELETE FROM schedules WHERE id = ?')->execute([$id]);
        setFlash('success', 'Jadwal berhasil dihapus.');
        redirect('admin/schedules.php');
    }
}

$filterBarber = (int) ($_GET['barber_id'] ?? 0);
$barbers = $pdo->query('SELECT id, name FROM barbers ORDER BY name ASC')->fetchAll();

$sql = "SELECT sc.*, b.name AS barber_name
        FROM schedules sc
        JOIN barbers b ON b.id = sc.barber_id";
$params = [];
if ($filterBarber > 0) {
    $sql .= " WHERE sc.barber_id = ?";
    $params[] = $filterBarber;
}
$sql .= " ORDER BY b.name ASC, sc.day_of_week ASC, sc.start_time ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$schedules = $stmt->fetchAll();

$adminPageTitle = 'Jadwal Barber';
require_once __DIR__ . '/../includes/admin_layout_top.php';
?>

<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mb-4">
  <form method="GET" class="d-flex gap-2" style="max-width: 340px; width: 100%;">
    <select name="barber_id" class="form-select form-select-sm" onchange="this.form.submit()">
      <option value="0">Semua Barber</option>
      <?php foreach ($barbers as $br): ?>
        <option value="<?= (int) $br['id'] ?>" <?= $filterBarber === (int) $br['id'] ? 'selected' : '' ?>><?= e($br['name']) ?></option>
      <?php endforeach; ?>
    </select>
  </form>

  <button type="button" class="btn btn-gold btn-sm" data-bs-toggle="modal" data-bs-target="#addScheduleModal">
    <i class="bi bi-plus-circle me-1"></i> Tambah Jadwal
  </button>
</div>

<div class="ob-card p-3 p-md-4">
  <?php if (empty($schedules)): ?>
    <div class="text-center py-4 text-muted">Belum ada jadwal barber diatur.</div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light small">
          <tr>
            <th>Barber</th>
            <th>Hari</th>
            <th>Jam Kerja</th>
            <th>Interval Slot</th>
            <th>Status</th>
            <th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($schedules as $sc): ?>
            <tr>
              <td class="fw-semibold small"><?= e($sc['barber_name']) ?></td>
              <td class="small"><?= e(namaHariByNumber((int) $sc['day_of_week'])) ?></td>
              <td class="small fw-semibold"><?= e(substr($sc['start_time'], 0, 5)) ?> - <?= e(substr($sc['end_time'], 0, 5)) ?> WIB</td>
              <td class="small text-muted">Setiap <?= (int) $sc['slot_interval'] ?> menit</td>
              <td>
                <span class="badge <?= (int) $sc['is_active'] === 1 ? 'bg-success-subtle text-success-emphasis' : 'bg-secondary-subtle text-secondary-emphasis' ?>">
                  <?= (int) $sc['is_active'] === 1 ? 'Aktif' : 'Libur/Nonaktif' ?>
                </span>
              </td>
              <td class="text-end">
                <button type="button" class="btn btn-outline-dark btn-sm" data-bs-toggle="modal" data-bs-target="#editSchedModal<?= (int) $sc['id'] ?>">
                  <i class="bi bi-pencil"></i>
                </button>
                <form method="POST" class="d-inline">
                  <?= csrfField() ?>
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?= (int) $sc['id'] ?>">
                  <button type="submit" class="btn btn-outline-danger btn-sm" data-confirm="Hapus jadwal ini?">
                    <i class="bi bi-trash"></i>
                  </button>
                </form>

                <!-- Edit Modal -->
                <div class="modal fade text-start" id="editSchedModal<?= (int) $sc['id'] ?>" tabindex="-1">
                  <div class="modal-dialog">
                    <form method="POST" class="modal-content">
                      <?= csrfField() ?>
                      <input type="hidden" name="action" value="update">
                      <input type="hidden" name="id" value="<?= (int) $sc['id'] ?>">
                      <div class="modal-header">
                        <h5 class="modal-title">Edit Jadwal Barber</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                      </div>
                      <div class="modal-body">
                        <div class="mb-3">
                          <label class="form-label small fw-semibold">Barber</label>
                          <select name="barber_id" class="form-select" required>
                            <?php foreach ($barbers as $br): ?>
                              <option value="<?= (int) $br['id'] ?>" <?= (int) $sc['barber_id'] === (int) $br['id'] ? 'selected' : '' ?>><?= e($br['name']) ?></option>
                            <?php endforeach; ?>
                          </select>
                        </div>
                        <div class="mb-3">
                          <label class="form-label small fw-semibold">Hari</label>
                          <select name="day_of_week" class="form-select" required>
                            <?php for ($d = 1; $d <= 7; $d++): ?>
                              <option value="<?= $d ?>" <?= (int) $sc['day_of_week'] === $d ? 'selected' : '' ?>><?= e(namaHariByNumber($d)) ?></option>
                            <?php endfor; ?>
                          </select>
                        </div>
                        <div class="row g-3 mb-3">
                          <div class="col-6">
                            <label class="form-label small fw-semibold">Jam Mulai</label>
                            <input type="time" name="start_time" class="form-control" value="<?= e(substr($sc['start_time'], 0, 5)) ?>" required>
                          </div>
                          <div class="col-6">
                            <label class="form-label small fw-semibold">Jam Selesai</label>
                            <input type="time" name="end_time" class="form-control" value="<?= e(substr($sc['end_time'], 0, 5)) ?>" required>
                          </div>
                        </div>
                        <div class="mb-3">
                          <label class="form-label small fw-semibold">Interval Slot (Menit)</label>
                          <select name="slot_interval" class="form-select">
                            <?php foreach ([15, 30, 45, 60] as $iv): ?>
                              <option value="<?= $iv ?>" <?= (int) $sc['slot_interval'] === $iv ? 'selected' : '' ?>><?= $iv ?> menit</option>
                            <?php endforeach; ?>
                          </select>
                        </div>
                        <div class="form-check form-switch">
                          <input class="form-check-input" type="checkbox" name="is_active" id="actSc<?= (int) $sc['id'] ?>" <?= (int) $sc['is_active'] === 1 ? 'checked' : '' ?>>
                          <label class="form-check-label small" for="actSc<?= (int) $sc['id'] ?>">Jadwal Aktif</label>
                        </div>
                      </div>
                      <div class="modal-footer">
                        <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-gold btn-sm">Simpan</button>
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

<!-- Modal Tambah Jadwal -->
<div class="modal fade" id="addScheduleModal" tabindex="-1">
  <div class="modal-dialog">
    <form method="POST" class="modal-content">
      <?= csrfField() ?>
      <input type="hidden" name="action" value="create">
      <div class="modal-header">
        <h5 class="modal-title">Tambah Jadwal Barber</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3">
          <label class="form-label small fw-semibold">Barber</label>
          <select name="barber_id" class="form-select" required>
            <?php foreach ($barbers as $br): ?>
              <option value="<?= (int) $br['id'] ?>" <?= $filterBarber === (int) $br['id'] ? 'selected' : '' ?>><?= e($br['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label small fw-semibold">Hari</label>
          <select name="day_of_week" class="form-select" required>
            <?php for ($d = 1; $d <= 7; $d++): ?>
              <option value="<?= $d ?>"><?= e(namaHariByNumber($d)) ?></option>
            <?php endfor; ?>
          </select>
        </div>
        <div class="row g-3 mb-3">
          <div class="col-6">
            <label class="form-label small fw-semibold">Jam Mulai</label>
            <input type="time" name="start_time" class="form-control" value="10:00" required>
          </div>
          <div class="col-6">
            <label class="form-label small fw-semibold">Jam Selesai</label>
            <input type="time" name="end_time" class="form-control" value="20:00" required>
          </div>
        </div>
        <div class="mb-3">
          <label class="form-label small fw-semibold">Interval Slot (Menit)</label>
          <select name="slot_interval" class="form-select">
            <option value="15">15 menit</option>
            <option value="30" selected>30 menit</option>
            <option value="45">45 menit</option>
            <option value="60">60 menit</option>
          </select>
        </div>
        <div class="form-check form-switch">
          <input class="form-check-input" type="checkbox" name="is_active" id="actNewSc" checked>
          <label class="form-check-label small" for="actNewSc">Jadwal Aktif</label>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-gold btn-sm">Simpan Jadwal</button>
      </div>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/admin_layout_bottom.php'; ?>
