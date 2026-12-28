<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
requireSuperAdmin();

$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $name     = trim((string) ($_POST['name'] ?? ''));
        $email    = trim((string) ($_POST['email'] ?? ''));
        $phone    = trim((string) ($_POST['phone'] ?? ''));
        $address  = trim((string) ($_POST['address'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if (mb_strlen($name) < 3 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
            setFlash('danger', 'Nama minimal 3 karakter, email harus valid, dan password minimal 6 karakter.');
        } else {
            $dup = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
            $dup->execute([$email]);
            if ($dup->fetch()) {
                setFlash('danger', 'Email sudah terdaftar.');
            } else {
                $stmt = $pdo->prepare("INSERT INTO users (name, email, phone, password, role, address, is_active) VALUES (?, ?, ?, ?, 'customer', ?, 1)");
                $stmt->execute([$name, $email, $phone, password_hash($password, PASSWORD_DEFAULT), $address]);
                setFlash('success', 'Pelanggan baru berhasil ditambahkan.');
            }
        }
    } elseif ($action === 'update') {
        $id       = (int) ($_POST['id'] ?? 0);
        $name     = trim((string) ($_POST['name'] ?? ''));
        $email    = trim((string) ($_POST['email'] ?? ''));
        $phone    = trim((string) ($_POST['phone'] ?? ''));
        $address  = trim((string) ($_POST['address'] ?? ''));
        $isActive = isset($_POST['is_active']) ? 1 : 0;
        $newPass  = (string) ($_POST['new_password'] ?? '');

        $dup = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id <> ? LIMIT 1');
        $dup->execute([$email, $id]);
        if ($dup->fetch()) {
            setFlash('danger', 'Email sudah digunakan oleh akun lain.');
        } else {
            if ($newPass !== '' && strlen($newPass) >= 6) {
                $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ?, phone = ?, address = ?, is_active = ?, password = ? WHERE id = ? AND role = 'customer'");
                $stmt->execute([$name, $email, $phone, $address, $isActive, password_hash($newPass, PASSWORD_DEFAULT), $id]);
            } else {
                $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ?, phone = ?, address = ?, is_active = ? WHERE id = ? AND role = 'customer'");
                $stmt->execute([$name, $email, $phone, $address, $isActive, $id]);
            }
            setFlash('success', 'Data pelanggan berhasil diperbarui.');
        }
    } elseif ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $cntStmt = $pdo->prepare('SELECT COUNT(*) FROM bookings WHERE user_id = ?');
        $cntStmt->execute([$id]);
        if ((int) $cntStmt->fetchColumn() > 0) {
            setFlash('warning', 'Pelanggan memiliki riwayat booking sehingga tidak dapat dihapus. Anda dapat menonaktifkannya.');
        } else {
            $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'customer'")->execute([$id]);
            setFlash('success', 'Pelanggan berhasil dihapus.');
        }
    }
    redirect('admin/customers.php');
}

$q = trim((string) ($_GET['q'] ?? ''));
$sql = "SELECT u.*, COUNT(b.id) AS total_bookings
        FROM users u
        LEFT JOIN bookings b ON b.user_id = u.id
        WHERE u.role = 'customer'";
$params = [];
if ($q !== '') {
    $sql .= " AND (u.name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)";
    $like = '%' . $q . '%';
    $params = [$like, $like, $like];
}
$sql .= " GROUP BY u.id ORDER BY u.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$customers = $stmt->fetchAll();

$adminPageTitle = 'Data Pelanggan';
require_once __DIR__ . '/../includes/admin_layout_top.php';
?>

<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mb-4">
  <form method="GET" class="d-flex gap-2" style="max-width: 380px; width: 100%;">
    <input type="text" name="q" class="form-control form-control-sm" value="<?= e($q) ?>" placeholder="Cari nama, email, atau HP...">
    <button type="submit" class="btn btn-charcoal btn-sm">Cari</button>
    <?php if ($q !== ''): ?>
      <a href="<?= e(baseUrl('admin/customers.php')) ?>" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center justify-content-center">Reset</a>
    <?php endif; ?>
  </form>

  <button type="button" class="btn btn-gold btn-sm" data-bs-toggle="modal" data-bs-target="#addCustomerModal">
    <i class="bi bi-person-plus me-1"></i> Tambah Pelanggan
  </button>
</div>

<div class="ob-card p-3 p-md-4">
  <?php if (empty($customers)): ?>
    <div class="text-center py-4 text-muted">Belum ada data pelanggan.</div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light small">
          <tr>
            <th>Nama</th>
            <th>Kontak</th>
            <th>Alamat</th>
            <th>Total Booking</th>
            <th>Status</th>
            <th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($customers as $c): ?>
            <tr>
              <td>
                <div class="fw-semibold small"><?= e($c['name']) ?></div>
                <div class="text-muted" style="font-size: 0.75rem;">Daftar: <?= e(date('d/m/Y', strtotime($c['created_at']))) ?></div>
              </td>
              <td class="small">
                <div><?= e($c['email']) ?></div>
                <div class="text-muted"><?= e($c['phone']) ?></div>
              </td>
              <td class="small text-muted" style="max-width: 220px;"><?= e($c['address'] ?: '-') ?></td>
              <td><span class="badge text-bg-light border"><?= (int) $c['total_bookings'] ?>x</span></td>
              <td>
                <span class="badge <?= (int) $c['is_active'] === 1 ? 'bg-success-subtle text-success-emphasis' : 'bg-secondary-subtle text-secondary-emphasis' ?>">
                  <?= (int) $c['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?>
                </span>
              </td>
              <td class="text-end">
                <button type="button" class="btn btn-outline-dark btn-sm" data-bs-toggle="modal" data-bs-target="#editCustomerModal<?= (int) $c['id'] ?>">
                  <i class="bi bi-pencil"></i>
                </button>
                <form method="POST" class="d-inline">
                  <?= csrfField() ?>
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                  <button type="submit" class="btn btn-outline-danger btn-sm" data-confirm="Hapus pelanggan <?= e($c['name']) ?>?">
                    <i class="bi bi-trash"></i>
                  </button>
                </form>

                <!-- Edit Modal -->
                <div class="modal fade text-start" id="editCustomerModal<?= (int) $c['id'] ?>" tabindex="-1">
                  <div class="modal-dialog">
                    <form method="POST" class="modal-content">
                      <?= csrfField() ?>
                      <input type="hidden" name="action" value="update">
                      <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                      <div class="modal-header">
                        <h5 class="modal-title">Edit Pelanggan</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                      </div>
                      <div class="modal-body">
                        <div class="mb-3">
                          <label class="form-label small fw-semibold">Nama Lengkap</label>
                          <input type="text" name="name" class="form-control" value="<?= e($c['name']) ?>" required>
                        </div>
                        <div class="mb-3">
                          <label class="form-label small fw-semibold">Email</label>
                          <input type="email" name="email" class="form-control" value="<?= e($c['email']) ?>" required>
                        </div>
                        <div class="mb-3">
                          <label class="form-label small fw-semibold">No. HP / WhatsApp</label>
                          <input type="text" name="phone" class="form-control" value="<?= e($c['phone']) ?>" required>
                        </div>
                        <div class="mb-3">
                          <label class="form-label small fw-semibold">Alamat</label>
                          <textarea name="address" rows="2" class="form-control"><?= e($c['address'] ?? '') ?></textarea>
                        </div>
                        <div class="mb-3">
                          <label class="form-label small fw-semibold">Reset Password (Opsional)</label>
                          <input type="password" name="new_password" class="form-control" placeholder="Kosongkan jika tidak diubah">
                        </div>
                        <div class="form-check form-switch">
                          <input class="form-check-input" type="checkbox" name="is_active" id="activeCust<?= (int) $c['id'] ?>" <?= (int) $c['is_active'] === 1 ? 'checked' : '' ?>>
                          <label class="form-check-label small" for="activeCust<?= (int) $c['id'] ?>">Akun Aktif</label>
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

<!-- Tambah Pelanggan Modal -->
<div class="modal fade" id="addCustomerModal" tabindex="-1">
  <div class="modal-dialog">
    <form method="POST" class="modal-content">
      <?= csrfField() ?>
      <input type="hidden" name="action" value="create">
      <div class="modal-header">
        <h5 class="modal-title">Tambah Pelanggan Baru</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3">
          <label class="form-label small fw-semibold">Nama Lengkap</label>
          <input type="text" name="name" class="form-control" required>
        </div>
        <div class="mb-3">
          <label class="form-label small fw-semibold">Email</label>
          <input type="email" name="email" class="form-control" required>
        </div>
        <div class="mb-3">
          <label class="form-label small fw-semibold">No. HP / WhatsApp</label>
          <input type="text" name="phone" class="form-control" required>
        </div>
        <div class="mb-3">
          <label class="form-label small fw-semibold">Alamat</label>
          <textarea name="address" rows="2" class="form-control"></textarea>
        </div>
        <div class="mb-3">
          <label class="form-label small fw-semibold">Password Awal</label>
          <input type="password" name="password" class="form-control" minlength="6" required>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-gold btn-sm">Tambah</button>
      </div>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/admin_layout_bottom.php'; ?>
