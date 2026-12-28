<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/upload.php';
requireSuperAdmin();

$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'create' || $action === 'update') {
        $id         = (int) ($_POST['id'] ?? 0);
        $name       = trim((string) ($_POST['name'] ?? ''));
        $specialty  = trim((string) ($_POST['specialty'] ?? ''));
        $expYears   = max(0, (int) ($_POST['experience_years'] ?? 1));
        $phone      = trim((string) ($_POST['phone'] ?? ''));
        $bio        = trim((string) ($_POST['bio'] ?? ''));
        $isFeatured = isset($_POST['is_featured']) ? 1 : 0;
        $isActive   = isset($_POST['is_active']) ? 1 : 0;

        if ($name === '' || $specialty === '') {
            setFlash('danger', 'Nama dan keahlian barber wajib diisi.');
            redirect('admin/barbers.php');
        }

        $photoPath = null;
        if (isset($_FILES['photo']) && ($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $up = uploadImage($_FILES['photo'], 'uploads/barbers', 2097152);
            if (!$up['success']) {
                setFlash('danger', $up['error']);
                redirect('admin/barbers.php');
            }
            $photoPath = $up['path'];
        }

        if ($action === 'create') {
            $stmt = $pdo->prepare('INSERT INTO barbers (name, specialty, experience_years, bio, photo, phone, is_featured, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([$name, $specialty, $expYears, $bio, $photoPath ?? 'assets/images/barber-1.jpg', $phone, $isFeatured, $isActive]);
            setFlash('success', 'Barber baru berhasil ditambahkan.');
        } else {
            $oldStmt = $pdo->prepare('SELECT photo FROM barbers WHERE id = ? LIMIT 1');
            $oldStmt->execute([$id]);
            $old = $oldStmt->fetch();
            if ($old) {
                $finalPhoto = $photoPath ?? $old['photo'];
                if ($photoPath !== null && !empty($old['photo'])) {
                    deleteUploadedImage($old['photo']);
                }
                $stmt = $pdo->prepare('UPDATE barbers SET name = ?, specialty = ?, experience_years = ?, bio = ?, photo = ?, phone = ?, is_featured = ?, is_active = ? WHERE id = ?');
                $stmt->execute([$name, $specialty, $expYears, $bio, $finalPhoto, $phone, $isFeatured, $isActive, $id]);
                setFlash('success', 'Data barber berhasil diperbarui.');
            }
        }
    } elseif ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $cnt = $pdo->prepare('SELECT COUNT(*) FROM bookings WHERE barber_id = ?');
        $cnt->execute([$id]);
        if ((int) $cnt->fetchColumn() > 0) {
            setFlash('warning', 'Barber memiliki riwayat booking sehingga tidak dapat dihapus. Silakan nonaktifkan statusnya.');
        } else {
            $oldStmt = $pdo->prepare('SELECT photo FROM barbers WHERE id = ? LIMIT 1');
            $oldStmt->execute([$id]);
            $old = $oldStmt->fetch();
            if ($old && !empty($old['photo'])) {
                deleteUploadedImage($old['photo']);
            }
            $pdo->prepare('DELETE FROM barbers WHERE id = ?')->execute([$id]);
            setFlash('success', 'Data barber berhasil dihapus.');
        }
    }
    redirect('admin/barbers.php');
}

$barbers = $pdo->query('SELECT * FROM barbers ORDER BY is_featured DESC, id ASC')->fetchAll();

$adminPageTitle = 'Data Barber & Tattoo Artist';
require_once __DIR__ . '/../includes/admin_layout_top.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <p class="text-muted small mb-0">Kelola profil, foto, dan status aktif tim Barber &amp; Tattoo Artist.</p>
  <button type="button" class="btn btn-gold btn-sm" data-bs-toggle="modal" data-bs-target="#addBarberModal">
    <i class="bi bi-plus-circle me-1"></i> Tambah Spesialis
  </button>
</div>

<div class="row g-4">
  <?php foreach ($barbers as $b): ?>
    <?php $photo = $b['photo'] ?: 'assets/images/barber-1.jpg'; ?>
    <div class="col-md-6 col-xl-4">
      <div class="ob-card h-100 d-flex flex-column">
        <img src="<?= e(baseUrl($photo)) ?>" alt="<?= e($b['name']) ?>" class="ob-barber-img" style="max-height: 260px;">
        <div class="p-4 d-flex flex-column flex-grow-1">
          <div class="d-flex justify-content-between align-items-start mb-2">
            <div>
              <h2 class="h5 fw-bold mb-0"><?= e($b['name']) ?></h2>
              <div class="small fw-semibold" style="color: #9a742b;"><?= e($b['specialty']) ?></div>
            </div>
            <span class="badge <?= (int) $b['is_active'] === 1 ? 'bg-success-subtle text-success-emphasis' : 'bg-secondary-subtle text-secondary-emphasis' ?>">
              <?= (int) $b['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?>
            </span>
          </div>
          <p class="small text-muted flex-grow-1 mb-3"><?= e($b['bio']) ?></p>
          <div class="small text-muted mb-3">
            <i class="bi bi-award me-1"></i><?= (int) $b['experience_years'] ?> tahun
            <?php if ((int) $b['is_featured'] === 1): ?>
              &bull; <span class="text-warning fw-semibold">Unggulan</span>
            <?php endif; ?>
          </div>
          <div class="d-flex gap-2">
            <button type="button" class="btn btn-outline-dark btn-sm flex-grow-1" data-bs-toggle="modal" data-bs-target="#editBarberModal<?= (int) $b['id'] ?>">
              <i class="bi bi-pencil me-1"></i> Edit
            </button>
            <a href="<?= e(baseUrl('admin/schedules.php?barber_id=' . (int) $b['id'])) ?>" class="btn btn-outline-secondary btn-sm" title="Atur Jadwal">
              <i class="bi bi-clock"></i>
            </a>
            <form method="POST" class="d-inline">
              <?= csrfField() ?>
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
              <button type="submit" class="btn btn-outline-danger btn-sm" data-confirm="Hapus barber <?= e($b['name']) ?>?">
                <i class="bi bi-trash"></i>
              </button>
            </form>
          </div>
        </div>
      </div>
    </div>

    <!-- Modal Edit Barber -->
    <div class="modal fade" id="editBarberModal<?= (int) $b['id'] ?>" tabindex="-1">
      <div class="modal-dialog">
        <form method="POST" enctype="multipart/form-data" class="modal-content">
          <?= csrfField() ?>
          <input type="hidden" name="action" value="update">
          <input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
          <div class="modal-header">
            <h5 class="modal-title">Edit Barber</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body">
            <div class="mb-3">
              <label class="form-label small fw-semibold">Nama Barber</label>
              <input type="text" name="name" class="form-control" value="<?= e($b['name']) ?>" required>
            </div>
            <div class="mb-3">
              <label class="form-label small fw-semibold">Keahlian</label>
              <input type="text" name="specialty" class="form-control" value="<?= e($b['specialty']) ?>" required>
            </div>
            <div class="row g-3 mb-3">
              <div class="col-6">
                <label class="form-label small fw-semibold">Pengalaman (Tahun)</label>
                <input type="number" name="experience_years" class="form-control" min="0" value="<?= (int) $b['experience_years'] ?>" required>
              </div>
              <div class="col-6">
                <label class="form-label small fw-semibold">No. HP</label>
                <input type="text" name="phone" class="form-control" value="<?= e($b['phone'] ?? '') ?>">
              </div>
            </div>
            <div class="mb-3">
              <label class="form-label small fw-semibold">Bio Singkat</label>
              <textarea name="bio" rows="2" class="form-control"><?= e($b['bio'] ?? '') ?></textarea>
            </div>
            <div class="mb-3">
              <label class="form-label small fw-semibold">Ganti Foto (Opsional)</label>
              <input type="file" name="photo" class="form-control" accept="image/jpeg,image/png,image/webp">
            </div>
            <div class="d-flex gap-4">
              <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" name="is_featured" id="featB<?= (int) $b['id'] ?>" <?= (int) $b['is_featured'] === 1 ? 'checked' : '' ?>>
                <label class="form-check-label small" for="featB<?= (int) $b['id'] ?>">Tampilkan di Beranda</label>
              </div>
              <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" name="is_active" id="actB<?= (int) $b['id'] ?>" <?= (int) $b['is_active'] === 1 ? 'checked' : '' ?>>
                <label class="form-check-label small" for="actB<?= (int) $b['id'] ?>">Aktif</label>
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
            <button type="submit" class="btn btn-gold btn-sm">Simpan Perubahan</button>
          </div>
        </form>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<!-- Modal Tambah Barber -->
<div class="modal fade" id="addBarberModal" tabindex="-1">
  <div class="modal-dialog">
    <form method="POST" enctype="multipart/form-data" class="modal-content">
      <?= csrfField() ?>
      <input type="hidden" name="action" value="create">
      <div class="modal-header">
        <h5 class="modal-title">Tambah Barber / Tattoo Artist</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3">
          <label class="form-label small fw-semibold">Nama Lengkap</label>
          <input type="text" name="name" class="form-control" required>
        </div>
        <div class="mb-3">
          <label class="form-label small fw-semibold">Keahlian / Role</label>
          <input type="text" name="specialty" class="form-control" placeholder="Contoh: Master Barber — Skin Fade / Lead Tattoo Artist — Fine Line" required>
        </div>
        <div class="row g-3 mb-3">
          <div class="col-6">
            <label class="form-label small fw-semibold">Pengalaman (Tahun)</label>
            <input type="number" name="experience_years" class="form-control" min="0" value="2" required>
          </div>
          <div class="col-6">
            <label class="form-label small fw-semibold">No. HP</label>
            <input type="text" name="phone" class="form-control">
          </div>
        </div>
        <div class="mb-3">
          <label class="form-label small fw-semibold">Bio Singkat</label>
          <textarea name="bio" rows="2" class="form-control"></textarea>
        </div>
        <div class="mb-3">
          <label class="form-label small fw-semibold">Foto Barber (JPG/PNG/WEBP)</label>
          <input type="file" name="photo" class="form-control" accept="image/jpeg,image/png,image/webp">
        </div>
        <div class="d-flex gap-4">
          <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" name="is_featured" id="featNewB" checked>
            <label class="form-check-label small" for="featNewB">Tampilkan di Beranda</label>
          </div>
          <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" name="is_active" id="actNewB" checked>
            <label class="form-check-label small" for="actNewB">Aktif</label>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-gold btn-sm">Tambah Barber</button>
      </div>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/admin_layout_bottom.php'; ?>
