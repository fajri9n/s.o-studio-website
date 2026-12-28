<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
requireSuperAdmin();

$pdo        = getDB();
$myAdminId  = (int) currentUser()['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'create' || $action === 'update') {
        $id       = (int) ($_POST['id'] ?? 0);
        $name     = trim((string) ($_POST['name'] ?? ''));
        $email    = strtolower(trim((string) ($_POST['email'] ?? '')));
        $phone    = trim((string) ($_POST['phone'] ?? ''));
        $role     = ($_POST['role'] ?? 'admin') === 'super_admin' ? 'super_admin' : 'admin';
        $password = (string) ($_POST['password'] ?? '');
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        if (mb_strlen($name) < 3 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            setFlash('danger', 'Nama minimal 3 karakter dan email harus valid.');
            redirect('admin/admins.php');
        }

        if ($action === 'create') {
            if (strlen($password) < 6) {
                setFlash('danger', 'Password minimal 6 karakter.');
                redirect('admin/admins.php');
            }
            $dup = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
            $dup->execute([$email]);
            if ($dup->fetch()) {
                setFlash('danger', 'Email sudah terdaftar.');
            } else {
                $stmt = $pdo->prepare(
                    "INSERT INTO users (name, email, phone, password, role, email_verified_at, is_active)
                     VALUES (?, ?, ?, ?, ?, NOW(), ?)"
                );
                $stmt->execute([$name, $email, $phone, password_hash($password, PASSWORD_DEFAULT), $role, $isActive]);
                setFlash('success', 'Akun ' . roleLabel($role) . ' berhasil ditambahkan.');
            }
        } else {
            if ($id === $myAdminId && ($role !== 'super_admin' || $isActive !== 1)) {
                setFlash('warning', 'Anda tidak dapat menurunkan role atau menonaktifkan akun Anda sendiri.');
                redirect('admin/admins.php');
            }

            $dup = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id <> ? LIMIT 1');
            $dup->execute([$email, $id]);
            if ($dup->fetch()) {
                setFlash('danger', 'Email sudah digunakan oleh akun lain.');
            } else {
                if ($password !== '' && strlen($password) >= 6) {
                    $stmt = $pdo->prepare(
                        "UPDATE users SET name = ?, email = ?, phone = ?, role = ?, is_active = ?, password = ?
                         WHERE id = ? AND role IN ('admin', 'super_admin')"
                    );
                    $stmt->execute([$name, $email, $phone, $role, $isActive, password_hash($password, PASSWORD_DEFAULT), $id]);
                } else {
                    $stmt = $pdo->prepare(
                        "UPDATE users SET name = ?, email = ?, phone = ?, role = ?, is_active = ?
                         WHERE id = ? AND role IN ('admin', 'super_admin')"
                    );
                    $stmt->execute([$name, $email, $phone, $role, $isActive, $id]);
                }
                setFlash('success', 'Data akun admin berhasil diperbarui.');
            }
        }
    } elseif ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id === $myAdminId) {
            setFlash('warning', 'Anda tidak dapat menghapus akun Anda sendiri.');
        } else {
            $pdo->prepare("DELETE FROM users WHERE id = ? AND role IN ('admin', 'super_admin')")->execute([$id]);
            setFlash('success', 'Akun admin berhasil dihapus.');
        }
    }
    redirect('admin/admins.php');
}

$admins = $pdo->query(
    "SELECT id, name, email, phone, role, is_active, created_at
     FROM users
     WHERE role IN ('super_admin', 'admin')
     ORDER BY FIELD(role, 'super_admin', 'admin'), id ASC"
)->fetchAll();

$adminPageTitle = 'Kelola Admin & Role';
require_once __DIR__ . '/../includes/admin_layout_top.php';
?>

<div class="alert alert-light border small d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-4">
  <div>
    <strong>Perbedaan 2 Role Pengelola:</strong>
    <span class="ms-1"><strong>Super Admin</strong> memiliki akses penuh (pengaturan website, verifikasi pembayaran, laporan, barber, jadwal, pelanggan, &amp; akun admin).</span>
    <span class="ms-1"><strong>Admin</strong> hanya dapat mengubah harga, menambah/mengubah layanan, membatalkan booking, dan menambah foto galeri.</span>
  </div>
  <button type="button" class="btn btn-gold btn-sm flex-shrink-0" data-bs-toggle="modal" data-bs-target="#addAdminModal">
    <i class="bi bi-person-plus me-1"></i> Tambah Admin
  </button>
</div>

<div class="ob-card p-3 p-md-4">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light small">
        <tr>
          <th>Nama &amp; Kontak</th>
          <th>Role</th>
          <th>Hak Akses</th>
          <th>Status</th>
          <th class="text-end">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($admins as $adm): ?>
          <tr>
            <td>
              <div class="fw-semibold small"><?= e($adm['name']) ?> <?= (int) $adm['id'] === $myAdminId ? '<span class="badge bg-info-subtle text-info-emphasis">Anda</span>' : '' ?></div>
              <div class="text-muted" style="font-size: 0.78rem;"><?= e($adm['email']) ?> &bull; <?= e($adm['phone']) ?></div>
            </td>
            <td>
              <span class="badge <?= $adm['role'] === 'super_admin' ? 'bg-dark text-warning' : 'bg-primary-subtle text-primary-emphasis' ?>">
                <?= e(roleLabel($adm['role'])) ?>
              </span>
            </td>
            <td class="small text-muted">
              <?= $adm['role'] === 'super_admin'
                  ? 'Akses Penuh Seluruh Sistem'
                  : 'Ubah Harga, Tambah/Ubah Layanan, Batalkan Booking, Tambah Foto Galeri' ?>
            </td>
            <td>
              <span class="badge <?= (int) $adm['is_active'] === 1 ? 'bg-success-subtle text-success-emphasis' : 'bg-secondary-subtle text-secondary-emphasis' ?>">
                <?= (int) $adm['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?>
              </span>
            </td>
            <td class="text-end">
              <button type="button" class="btn btn-outline-dark btn-sm" data-bs-toggle="modal" data-bs-target="#editAdminModal<?= (int) $adm['id'] ?>">
                <i class="bi bi-pencil"></i>
              </button>
              <?php if ((int) $adm['id'] !== $myAdminId): ?>
                <form method="POST" class="d-inline">
                  <?= csrfField() ?>
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?= (int) $adm['id'] ?>">
                  <button type="submit" class="btn btn-outline-danger btn-sm" data-confirm="Hapus akun <?= e($adm['name']) ?>?">
                    <i class="bi bi-trash"></i>
                  </button>
                </form>
              <?php endif; ?>

              <!-- Modal Edit -->
              <div class="modal fade text-start" id="editAdminModal<?= (int) $adm['id'] ?>" tabindex="-1">
                <div class="modal-dialog">
                  <form method="POST" class="modal-content">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="id" value="<?= (int) $adm['id'] ?>">
                    <div class="modal-header">
                      <h5 class="modal-title">Edit Akun Pengelola</h5>
                      <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                      <div class="mb-3">
                        <label class="form-label small fw-semibold">Nama Lengkap</label>
                        <input type="text" name="name" class="form-control" value="<?= e($adm['name']) ?>" required>
                      </div>
                      <div class="row g-3 mb-3">
                        <div class="col-md-6">
                          <label class="form-label small fw-semibold">Email</label>
                          <input type="email" name="email" class="form-control" value="<?= e($adm['email']) ?>" required>
                        </div>
                        <div class="col-md-6">
                          <label class="form-label small fw-semibold">No. HP</label>
                          <input type="text" name="phone" class="form-control" value="<?= e($adm['phone']) ?>">
                        </div>
                      </div>
                      <div class="mb-3">
                        <label class="form-label small fw-semibold">Role</label>
                        <select name="role" class="form-select">
                          <option value="admin" <?= $adm['role'] === 'admin' ? 'selected' : '' ?>>Admin (Harga, Layanan, Batal Booking, Galeri)</option>
                          <option value="super_admin" <?= $adm['role'] === 'super_admin' ? 'selected' : '' ?>>Super Admin (Akses Penuh)</option>
                        </select>
                      </div>
                      <div class="mb-3">
                        <label class="form-label small fw-semibold">Reset Password (Opsional)</label>
                        <input type="password" name="password" class="form-control" minlength="6" placeholder="Kosongkan jika tidak diubah">
                      </div>
                      <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_active" id="actAdm<?= (int) $adm['id'] ?>" <?= (int) $adm['is_active'] === 1 ? 'checked' : '' ?>>
                        <label class="form-check-label small" for="actAdm<?= (int) $adm['id'] ?>">Akun Aktif</label>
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
</div>

<!-- Modal Tambah Admin -->
<div class="modal fade" id="addAdminModal" tabindex="-1">
  <div class="modal-dialog">
    <form method="POST" class="modal-content">
      <?= csrfField() ?>
      <input type="hidden" name="action" value="create">
      <div class="modal-header">
        <h5 class="modal-title">Tambah Akun Pengelola</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3">
          <label class="form-label small fw-semibold">Nama Lengkap</label>
          <input type="text" name="name" class="form-control" required>
        </div>
        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label class="form-label small fw-semibold">Email</label>
            <input type="email" name="email" class="form-control" required>
          </div>
          <div class="col-md-6">
            <label class="form-label small fw-semibold">No. HP</label>
            <input type="text" name="phone" class="form-control" required>
          </div>
        </div>
        <div class="mb-3">
          <label class="form-label small fw-semibold">Role</label>
          <select name="role" class="form-select">
            <option value="admin" selected>Admin (Harga, Layanan, Batal Booking, Galeri)</option>
            <option value="super_admin">Super Admin (Akses Penuh)</option>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label small fw-semibold">Password Awal</label>
          <input type="password" name="password" class="form-control" minlength="6" required>
        </div>
        <div class="form-check form-switch">
          <input class="form-check-input" type="checkbox" name="is_active" id="actNewAdm" checked>
          <label class="form-check-label small" for="actNewAdm">Akun Aktif</label>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-gold btn-sm">Tambah Akun</button>
      </div>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/admin_layout_bottom.php'; ?>
