<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
requireAdmin();

$pdo     = getDB();
$isSuper = isSuperAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';

    if (!$isSuper && !in_array($action, ['create', 'update'], true)) {
        setFlash('danger', 'Role Admin hanya diperbolehkan menambah atau mengubah layanan dan harga.');
        redirect('admin/services.php');
    }

    if ($action === 'create' || $action === 'update') {
        $id          = (int) ($_POST['id'] ?? 0);
        $name        = trim((string) ($_POST['name'] ?? ''));
        $category    = trim((string) ($_POST['category'] ?? 'Haircut'));
        $description = trim((string) ($_POST['description'] ?? ''));
        $price       = max(0, (float) ($_POST['price'] ?? 0));
        $duration    = max(15, (int) ($_POST['duration_minutes'] ?? 30));
        $isFeatured  = isset($_POST['is_featured']) ? 1 : 0;
        $isActive    = isset($_POST['is_active']) ? 1 : 0;

        if ($name === '' || $description === '' || $price <= 0) {
            setFlash('danger', 'Nama layanan, deskripsi, dan harga harus valid.');
            redirect('admin/services.php');
        }

        if ($action === 'create') {
            $pdo->prepare('INSERT INTO services (name, category, description, price, duration_minutes, is_featured, is_active) VALUES (?, ?, ?, ?, ?, ?, ?)')
                ->execute([$name, $category, $description, $price, $duration, $isFeatured, $isActive]);
            setFlash('success', 'Layanan baru berhasil ditambahkan.');
        } else {
            $pdo->prepare('UPDATE services SET name = ?, category = ?, description = ?, price = ?, duration_minutes = ?, is_featured = ?, is_active = ? WHERE id = ?')
                ->execute([$name, $category, $description, $price, $duration, $isFeatured, $isActive, $id]);
            setFlash('success', 'Data layanan berhasil diperbarui.');
        }
    } elseif ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $cnt = $pdo->prepare('SELECT COUNT(*) FROM bookings WHERE service_id = ?');
        $cnt->execute([$id]);
        if ((int) $cnt->fetchColumn() > 0) {
            setFlash('warning', 'Layanan pernah dipesan dalam riwayat booking sehingga tidak dapat dihapus. Nonaktifkan saja jika tidak ditawarkan lagi.');
        } else {
            $pdo->prepare('DELETE FROM services WHERE id = ?')->execute([$id]);
            setFlash('success', 'Layanan berhasil dihapus.');
        }
    }
    redirect('admin/services.php');
}

$services = $pdo->query('SELECT * FROM services ORDER BY is_featured DESC, category ASC, price ASC')->fetchAll();

$adminPageTitle = 'Layanan dan Harga';
require_once __DIR__ . '/../includes/admin_layout_top.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <p class="text-muted small mb-0">Atur daftar layanan Barbershop &amp; Tattoo, tarif harga, dan durasi sesi.</p>
  <button type="button" class="btn btn-gold btn-sm" data-bs-toggle="modal" data-bs-target="#addServiceModal">
    <i class="bi bi-plus-circle me-1"></i> Tambah Layanan
  </button>
</div>

<div class="ob-card p-3 p-md-4">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light small">
        <tr>
          <th>Layanan</th>
          <th>Kategori</th>
          <th>Harga</th>
          <th>Durasi</th>
          <th>Status</th>
          <th class="text-end">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($services as $svc): ?>
          <tr>
            <td>
              <div class="fw-semibold small"><?= e($svc['name']) ?></div>
              <div class="text-muted" style="font-size: 0.78rem; max-width: 340px;"><?= e($svc['description']) ?></div>
            </td>
            <td><span class="badge text-bg-light border"><?= e($svc['category']) ?></span></td>
            <td class="fw-bold small" style="color: #9a742b;"><?= formatRupiah($svc['price']) ?></td>
            <td class="small"><?= (int) $svc['duration_minutes'] ?> menit</td>
            <td>
              <span class="badge <?= (int) $svc['is_active'] === 1 ? 'bg-success-subtle text-success-emphasis' : 'bg-secondary-subtle text-secondary-emphasis' ?>">
                <?= (int) $svc['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?>
              </span>
              <?php if ((int) $svc['is_featured'] === 1): ?>
                <span class="badge bg-warning-subtle text-warning-emphasis">Unggulan</span>
              <?php endif; ?>
            </td>
            <td class="text-end">
              <button type="button" class="btn btn-outline-dark btn-sm" data-bs-toggle="modal" data-bs-target="#editSvcModal<?= (int) $svc['id'] ?>">
                <i class="bi bi-pencil"></i>
              </button>
              <?php if ($isSuper): ?>
                <form method="POST" class="d-inline">
                  <?= csrfField() ?>
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?= (int) $svc['id'] ?>">
                  <button type="submit" class="btn btn-outline-danger btn-sm" data-confirm="Hapus layanan <?= e($svc['name']) ?>?">
                    <i class="bi bi-trash"></i>
                  </button>
                </form>
              <?php endif; ?>

              <!-- Edit Modal -->
              <div class="modal fade text-start" id="editSvcModal<?= (int) $svc['id'] ?>" tabindex="-1">
                <div class="modal-dialog">
                  <form method="POST" class="modal-content">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="id" value="<?= (int) $svc['id'] ?>">
                    <div class="modal-header">
                      <h5 class="modal-title">Edit Layanan</h5>
                      <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                      <div class="mb-3">
                        <label class="form-label small fw-semibold">Nama Layanan</label>
                        <input type="text" name="name" class="form-control" value="<?= e($svc['name']) ?>" required>
                      </div>
                      <div class="mb-3">
                        <label class="form-label small fw-semibold">Kategori</label>
                        <input type="text" name="category" class="form-control" value="<?= e($svc['category']) ?>" required>
                      </div>
                      <div class="row g-3 mb-3">
                        <div class="col-6">
                          <label class="form-label small fw-semibold">Harga (Rp)</label>
                          <input type="number" name="price" class="form-control" min="1000" step="1000" value="<?= (int) $svc['price'] ?>" required>
                        </div>
                        <div class="col-6">
                          <label class="form-label small fw-semibold">Durasi (Menit)</label>
                          <input type="number" name="duration_minutes" class="form-control" min="15" step="15" value="<?= (int) $svc['duration_minutes'] ?>" required>
                        </div>
                      </div>
                      <div class="mb-3">
                        <label class="form-label small fw-semibold">Deskripsi</label>
                        <textarea name="description" rows="3" class="form-control" required><?= e($svc['description']) ?></textarea>
                      </div>
                      <div class="d-flex gap-4">
                        <div class="form-check form-switch">
                          <input class="form-check-input" type="checkbox" name="is_featured" id="featS<?= (int) $svc['id'] ?>" <?= (int) $svc['is_featured'] === 1 ? 'checked' : '' ?>>
                          <label class="form-check-label small" for="featS<?= (int) $svc['id'] ?>">Unggulan</label>
                        </div>
                        <div class="form-check form-switch">
                          <input class="form-check-input" type="checkbox" name="is_active" id="actS<?= (int) $svc['id'] ?>" <?= (int) $svc['is_active'] === 1 ? 'checked' : '' ?>>
                          <label class="form-check-label small" for="actS<?= (int) $svc['id'] ?>">Aktif</label>
                        </div>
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

<!-- Modal Tambah Layanan -->
<div class="modal fade" id="addServiceModal" tabindex="-1">
  <div class="modal-dialog">
    <form method="POST" class="modal-content">
      <?= csrfField() ?>
      <input type="hidden" name="action" value="create">
      <div class="modal-header">
        <h5 class="modal-title">Tambah Layanan Baru</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3">
          <label class="form-label small fw-semibold">Nama Layanan</label>
          <input type="text" name="name" class="form-control" required>
        </div>
        <div class="mb-3">
          <label class="form-label small fw-semibold">Kategori</label>
          <input type="text" name="category" class="form-control" value="Barbershop" placeholder="Contoh: Barbershop, Tattoo, Grooming, Treatment" required>
        </div>
        <div class="row g-3 mb-3">
          <div class="col-6">
            <label class="form-label small fw-semibold">Harga (Rp)</label>
            <input type="number" name="price" class="form-control" min="1000" step="1000" value="75000" required>
          </div>
          <div class="col-6">
            <label class="form-label small fw-semibold">Durasi (Menit)</label>
            <input type="number" name="duration_minutes" class="form-control" min="15" step="15" value="45" required>
          </div>
        </div>
        <div class="mb-3">
          <label class="form-label small fw-semibold">Deskripsi</label>
          <textarea name="description" rows="3" class="form-control" required></textarea>
        </div>
        <div class="d-flex gap-4">
          <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" name="is_featured" id="featNewS">
            <label class="form-check-label small" for="featNewS">Unggulan</label>
          </div>
          <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" name="is_active" id="actNewS" checked>
            <label class="form-check-label small" for="actNewS">Aktif</label>
          </div>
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
