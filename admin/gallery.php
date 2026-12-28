<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/upload.php';
requireAdmin();

$pdo     = getDB();
$isSuper = isSuperAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $title    = trim((string) ($_POST['title'] ?? ''));
        $rawCat   = $_POST['category'] ?? 'haircut';
        $category = in_array($rawCat, ['tempat', 'haircut', 'tattoo'], true) ? $rawCat : 'haircut';
        $desc     = trim((string) ($_POST['description'] ?? ''));
        $up       = uploadImage($_FILES['image'] ?? [], 'uploads/gallery', 3145728);

        if ($title === '' || !$up['success']) {
            setFlash('danger', $up['error'] ?? 'Judul dan file foto galeri wajib diisi.');
        } else {
            $pdo->prepare('INSERT INTO gallery (title, category, image_path, description, is_active) VALUES (?, ?, ?, ?, 1)')
                ->execute([$title, $category, $up['path'], $desc]);
            setFlash('success', 'Foto baru berhasil ditambahkan ke galeri.');
        }
    } elseif ($action === 'delete') {
        if (!$isSuper) {
            setFlash('danger', 'Role Admin hanya diperbolehkan menambahkan foto ke galeri.');
            redirect('admin/gallery.php');
        }
        $gid = (int) ($_POST['id'] ?? 0);
        $row = $pdo->prepare('SELECT image_path FROM gallery WHERE id = ? LIMIT 1');
        $row->execute([$gid]);
        $g = $row->fetch();
        if ($g) {
            deleteUploadedImage($g['image_path']);
            $pdo->prepare('DELETE FROM gallery WHERE id = ?')->execute([$gid]);
            setFlash('success', 'Foto galeri berhasil dihapus.');
        }
    }

    redirect('admin/gallery.php');
}

$galleryItems = $pdo->query('SELECT * FROM gallery ORDER BY id DESC')->fetchAll();

$adminPageTitle = 'Galeri Foto';
require_once __DIR__ . '/../includes/admin_layout_top.php';
?>

<div class="row g-4">
  <div class="col-lg-4">
    <div class="ob-card p-4">
      <h2 class="h5 fw-bold mb-1">Tambah Foto Galeri</h2>
      <p class="small text-muted mb-3">Unggah dokumentasi hasil Haircut, karya Tattoo, atau suasana studio.</p>

      <form method="POST" enctype="multipart/form-data">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="add">

        <div class="mb-3">
          <label class="form-label small fw-semibold">Judul Foto <span class="text-danger">*</span></label>
          <input type="text" name="title" class="form-control" placeholder="Contoh: Fine Line Forearm Tattoo" required>
        </div>

        <div class="mb-3">
          <label class="form-label small fw-semibold">Kategori <span class="text-danger">*</span></label>
          <select name="category" class="form-select">
            <option value="haircut">Hasil Haircut</option>
            <option value="tattoo">Karya Tattoo</option>
            <option value="tempat">Suasana Tempat / Studio</option>
          </select>
        </div>

        <div class="mb-3">
          <label class="form-label small fw-semibold">File Foto (JPG/PNG/WEBP, Maks 3MB) <span class="text-danger">*</span></label>
          <input type="file" name="image" class="form-control" accept="image/jpeg,image/png,image/webp" data-preview-target="galleryPreview" required>
          <img id="galleryPreview" src="#" alt="Preview" class="img-fluid rounded-3 border mt-2 d-none" style="max-height: 180px;">
        </div>

        <div class="mb-4">
          <label class="form-label small fw-semibold">Keterangan Singkat</label>
          <textarea name="description" rows="2" class="form-control" placeholder="Deskripsi singkat foto..."></textarea>
        </div>

        <button type="submit" class="btn btn-gold w-100">
          <i class="bi bi-cloud-arrow-up me-1"></i> Unggah ke Galeri
        </button>
      </form>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="ob-card p-4">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h5 fw-bold mb-0">Koleksi Foto Galeri (<?= count($galleryItems) ?>)</h2>
        <a href="<?= e(baseUrl('gallery.php')) ?>" target="_blank" class="btn btn-outline-dark btn-sm">
          <i class="bi bi-box-arrow-up-right me-1"></i> Lihat di Website
        </a>
      </div>

      <?php if (empty($galleryItems)): ?>
        <div class="text-center py-5 text-muted">Belum ada foto di galeri.</div>
      <?php else: ?>
        <div class="row g-3">
          <?php foreach ($galleryItems as $g): ?>
            <div class="col-sm-6 col-md-4">
              <div class="border rounded-3 overflow-hidden h-100 d-flex flex-column bg-white">
                <img src="<?= e(baseUrl($g['image_path'])) ?>" alt="<?= e($g['title']) ?>" class="w-100 object-fit-cover" style="height: 145px;">
                <div class="p-3 d-flex flex-column flex-grow-1">
                  <span class="badge text-bg-light border align-self-start mb-1"><?= e($g['category']) ?></span>
                  <div class="fw-semibold small mb-1"><?= e($g['title']) ?></div>
                  <?php if (!empty($g['description'])): ?>
                    <div class="text-muted flex-grow-1" style="font-size: 0.76rem;"><?= e($g['description']) ?></div>
                  <?php endif; ?>
                  <?php if ($isSuper): ?>
                    <form method="POST" class="mt-2 pt-2 border-top text-end">
                      <?= csrfField() ?>
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="id" value="<?= (int) $g['id'] ?>">
                      <button type="submit" class="btn btn-outline-danger btn-sm" data-confirm="Hapus foto galeri ini?">
                        <i class="bi bi-trash me-1"></i> Hapus
                      </button>
                    </form>
                  <?php endif; ?>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/admin_layout_bottom.php'; ?>
