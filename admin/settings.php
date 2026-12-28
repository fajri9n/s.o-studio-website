<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/upload.php';
requireAdmin();

$pdo = getDB();

function upsertSetting(PDO $pdo, string $key, string $value): void
{
    $stmt = $pdo->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)');
    $stmt->execute([$key, $value]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $section = $_POST['section'] ?? '';

    if ($section === 'general') {
        $keys = [
            'shop_name', 'shop_slogan', 'shop_short_desc',
            'about_profile', 'about_history', 'about_vision', 'about_mission',
            'address', 'whatsapp', 'instagram', 'tiktok', 'email', 'opening_hours', 'maps_embed_url'
        ];
        foreach ($keys as $k) {
            upsertSetting($pdo, $k, trim((string) ($_POST[$k] ?? '')));
        }
        setFlash('success', 'Pengaturan profil & kontak website berhasil disimpan.');
    } elseif ($section === 'payment') {
        foreach (['bank_name', 'bank_account_number', 'bank_account_name', 'qris_note'] as $k) {
            upsertSetting($pdo, $k, trim((string) ($_POST[$k] ?? '')));
        }
        if (isset($_FILES['qris_image']) && ($_FILES['qris_image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $up = uploadImage($_FILES['qris_image'], 'uploads/qris', 2097152);
            if ($up['success']) {
                deleteUploadedImage(setting('qris_image'));
                upsertSetting($pdo, 'qris_image', $up['path']);
            } else {
                setFlash('danger', $up['error']);
                redirect('admin/settings.php?tab=payment');
            }
        }
        setFlash('success', 'Pengaturan rekening & QRIS berhasil disimpan.');
        redirect('admin/settings.php?tab=payment');
    } elseif ($section === 'gallery_add') {
        $title    = trim((string) ($_POST['title'] ?? ''));
        $rawCat   = $_POST['category'] ?? 'haircut';
        $category = in_array($rawCat, ['tempat', 'haircut', 'tattoo'], true) ? $rawCat : 'haircut';
        $desc     = trim((string) ($_POST['description'] ?? ''));
        $up       = uploadImage($_FILES['image'] ?? [], 'uploads/gallery', 3145728);

        if ($title === '' || !$up['success']) {
            setFlash('danger', $up['error'] ?? 'Judul dan foto galeri wajib diisi.');
        } else {
            $pdo->prepare('INSERT INTO gallery (title, category, image_path, description, is_active) VALUES (?, ?, ?, ?, 1)')
                ->execute([$title, $category, $up['path'], $desc]);
            setFlash('success', 'Foto galeri baru berhasil ditambahkan.');
        }
        redirect('admin/settings.php?tab=media');
    } elseif ($section === 'gallery_delete') {
        $gid = (int) ($_POST['id'] ?? 0);
        $row = $pdo->prepare('SELECT image_path FROM gallery WHERE id = ? LIMIT 1');
        $row->execute([$gid]);
        $g = $row->fetch();
        if ($g) {
            deleteUploadedImage($g['image_path']);
            $pdo->prepare('DELETE FROM gallery WHERE id = ?')->execute([$gid]);
            setFlash('success', 'Foto galeri dihapus.');
        }
        redirect('admin/settings.php?tab=media');
    } elseif ($section === 'testimonial_add') {
        $cName   = trim((string) ($_POST['customer_name'] ?? ''));
        $cRole   = trim((string) ($_POST['customer_role'] ?? 'Pelanggan'));
        $rating  = max(1, min(5, (int) ($_POST['rating'] ?? 5)));
        $comment = trim((string) ($_POST['comment'] ?? ''));
        if ($cName !== '' && $comment !== '') {
            $pdo->prepare('INSERT INTO testimonials (customer_name, customer_role, rating, comment, is_active) VALUES (?, ?, ?, ?, 1)')
                ->execute([$cName, $cRole, $rating, $comment]);
            setFlash('success', 'Testimoni berhasil ditambahkan.');
        }
        redirect('admin/settings.php?tab=media');
    } elseif ($section === 'testimonial_delete') {
        $tid = (int) ($_POST['id'] ?? 0);
        $pdo->prepare('DELETE FROM testimonials WHERE id = ?')->execute([$tid]);
        setFlash('success', 'Testimoni dihapus.');
        redirect('admin/settings.php?tab=media');
    }

    redirect('admin/settings.php');
}

$activeTab = $_GET['tab'] ?? 'general';
$galleryItems = $pdo->query('SELECT * FROM gallery ORDER BY id DESC')->fetchAll();
$testimonials = $pdo->query('SELECT * FROM testimonials ORDER BY id DESC')->fetchAll();

$adminPageTitle = 'Pengaturan Website';
require_once __DIR__ . '/../includes/admin_layout_top.php';
?>

<ul class="nav nav-pills so-filter-bar mb-4">
  <li class="nav-item">
    <a class="nav-link <?= $activeTab === 'general' ? 'active bg-dark text-warning' : 'bg-white text-dark border' ?>" href="<?= e(baseUrl('admin/settings.php?tab=general')) ?>">
      Profil &amp; Kontak
    </a>
  </li>
  <li class="nav-item">
    <a class="nav-link <?= $activeTab === 'payment' ? 'active bg-dark text-warning' : 'bg-white text-dark border' ?>" href="<?= e(baseUrl('admin/settings.php?tab=payment')) ?>">
      Rekening &amp; QRIS
    </a>
  </li>
  <li class="nav-item">
    <a class="nav-link <?= $activeTab === 'media' ? 'active bg-dark text-warning' : 'bg-white text-dark border' ?>" href="<?= e(baseUrl('admin/settings.php?tab=media')) ?>">
      Galeri &amp; Testimoni
    </a>
  </li>
</ul>

<?php if ($activeTab === 'general'): ?>
  <div class="ob-card p-4">
    <form method="POST">
      <?= csrfField() ?>
      <input type="hidden" name="section" value="general">

      <h2 class="h5 fw-bold mb-3">Identitas &amp; Tentang Studio</h2>
      <div class="row g-3 mb-3">
        <div class="col-md-6">
          <label class="form-label small fw-semibold">Nama Studio</label>
          <input type="text" name="shop_name" class="form-control" value="<?= e(setting('shop_name')) ?>" required>
        </div>
        <div class="col-md-6">
          <label class="form-label small fw-semibold">Slogan</label>
          <input type="text" name="shop_slogan" class="form-control" value="<?= e(setting('shop_slogan')) ?>" required>
        </div>
      </div>
      <div class="mb-3">
        <label class="form-label small fw-semibold">Deskripsi Singkat (Hero Beranda)</label>
        <textarea name="shop_short_desc" rows="2" class="form-control"><?= e(setting('shop_short_desc')) ?></textarea>
      </div>
      <div class="mb-3">
        <label class="form-label small fw-semibold">Profil Barbershop (Halaman Tentang Kami)</label>
        <textarea name="about_profile" rows="3" class="form-control"><?= e(setting('about_profile')) ?></textarea>
      </div>
      <div class="mb-3">
        <label class="form-label small fw-semibold">Sejarah</label>
        <textarea name="about_history" rows="3" class="form-control"><?= e(setting('about_history')) ?></textarea>
      </div>
      <div class="row g-3 mb-4">
        <div class="col-md-5">
          <label class="form-label small fw-semibold">Visi</label>
          <textarea name="about_vision" rows="4" class="form-control"><?= e(setting('about_vision')) ?></textarea>
        </div>
        <div class="col-md-7">
          <label class="form-label small fw-semibold">Misi (pisahkan per baris)</label>
          <textarea name="about_mission" rows="4" class="form-control"><?= e(setting('about_mission')) ?></textarea>
        </div>
      </div>

      <h2 class="h5 fw-bold mb-3 pt-3 border-top">Kontak &amp; Lokasi</h2>
      <div class="mb-3">
        <label class="form-label small fw-semibold">Alamat Lengkap</label>
        <input type="text" name="address" class="form-control" value="<?= e(setting('address')) ?>">
      </div>
      <div class="row g-3 mb-3">
        <div class="col-md-4">
          <label class="form-label small fw-semibold">WhatsApp (format 628xxx)</label>
          <input type="text" name="whatsapp" class="form-control" value="<?= e(setting('whatsapp')) ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label small fw-semibold">Instagram</label>
          <input type="text" name="instagram" class="form-control" value="<?= e(setting('instagram')) ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label small fw-semibold">TikTok</label>
          <input type="text" name="tiktok" class="form-control" value="<?= e(setting('tiktok')) ?>" placeholder="@username">
        </div>
        <div class="col-md-4">
          <label class="form-label small fw-semibold">Email</label>
          <input type="email" name="email" class="form-control" value="<?= e(setting('email')) ?>">
        </div>
      </div>
      <div class="row g-3 mb-4">
        <div class="col-md-5">
          <label class="form-label small fw-semibold">Jam Operasional</label>
          <input type="text" name="opening_hours" class="form-control" value="<?= e(setting('opening_hours')) ?>">
        </div>
        <div class="col-md-7">
          <label class="form-label small fw-semibold">URL Embed Google Maps</label>
          <input type="url" name="maps_embed_url" class="form-control" value="<?= e(setting('maps_embed_url')) ?>">
        </div>
      </div>

      <button type="submit" class="btn btn-gold">
        <i class="bi bi-save me-1"></i> Simpan Pengaturan
      </button>
    </form>
  </div>

<?php elseif ($activeTab === 'payment'): ?>
  <div class="ob-card p-4">
    <form method="POST" enctype="multipart/form-data">
      <?= csrfField() ?>
      <input type="hidden" name="section" value="payment">

      <h2 class="h5 fw-bold mb-3">Rekening Bank Studio</h2>
      <div class="row g-3 mb-4">
        <div class="col-md-4">
          <label class="form-label small fw-semibold">Nama Bank</label>
          <input type="text" name="bank_name" class="form-control" value="<?= e(setting('bank_name')) ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label small fw-semibold">Nomor Rekening</label>
          <input type="text" name="bank_account_number" class="form-control" value="<?= e(setting('bank_account_number')) ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label small fw-semibold">Atas Nama</label>
          <input type="text" name="bank_account_name" class="form-control" value="<?= e(setting('bank_account_name')) ?>">
        </div>
      </div>

      <h2 class="h5 fw-bold mb-3 pt-3 border-top">Pengaturan QRIS</h2>
      <div class="row g-4 align-items-center mb-4">
        <div class="col-md-4 text-center">
          <img src="<?= e(baseUrl(setting('qris_image', 'assets/images/qris-placeholder.png'))) ?>" alt="QRIS" class="img-fluid rounded-3 border bg-white p-2" style="max-height: 200px;">
        </div>
        <div class="col-md-8">
          <div class="mb-3">
            <label class="form-label small fw-semibold">Ganti Gambar QRIS (JPG/PNG/WEBP)</label>
            <input type="file" name="qris_image" class="form-control" accept="image/jpeg,image/png,image/webp">
          </div>
          <div>
            <label class="form-label small fw-semibold">Catatan Instruksi QRIS</label>
            <textarea name="qris_note" rows="3" class="form-control"><?= e(setting('qris_note')) ?></textarea>
          </div>
        </div>
      </div>

      <button type="submit" class="btn btn-gold">
        <i class="bi bi-save me-1"></i> Simpan Pengaturan Pembayaran
      </button>
    </form>
  </div>

<?php else: ?>
  <div class="row g-4">
    <div class="col-lg-6">
      <div class="ob-card p-4 mb-4">
        <h2 class="h5 fw-bold mb-3">Tambah Foto Galeri</h2>
        <form method="POST" enctype="multipart/form-data">
          <?= csrfField() ?>
          <input type="hidden" name="section" value="gallery_add">
          <div class="mb-3">
            <label class="form-label small fw-semibold">Judul Foto</label>
            <input type="text" name="title" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label small fw-semibold">Kategori</label>
            <select name="category" class="form-select">
              <option value="haircut">Hasil Haircut</option>
              <option value="tattoo">Karya Tattoo</option>
              <option value="tempat">Foto Tempat / Studio</option>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label small fw-semibold">File Foto</label>
            <input type="file" name="image" class="form-control" accept="image/jpeg,image/png,image/webp" required>
          </div>
          <div class="mb-3">
            <label class="form-label small fw-semibold">Keterangan Singkat</label>
            <input type="text" name="description" class="form-control">
          </div>
          <button type="submit" class="btn btn-gold btn-sm">Unggah ke Galeri</button>
        </form>
      </div>

      <div class="ob-card p-4">
        <h3 class="h6 fw-bold mb-3">Daftar Foto Galeri</h3>
        <div class="d-grid gap-2">
          <?php foreach ($galleryItems as $g): ?>
            <div class="d-flex align-items-center justify-content-between gap-2 border rounded-3 p-2">
              <div class="d-flex align-items-center gap-2 min-w-0">
                <img src="<?= e(baseUrl($g['image_path'])) ?>" alt="" width="48" height="40" class="rounded object-fit-cover flex-shrink-0">
                <div class="min-w-0">
                  <div class="small fw-semibold text-truncate"><?= e($g['title']) ?></div>
                  <div class="text-muted" style="font-size: 0.75rem;"><?= e($g['category']) ?></div>
                </div>
              </div>
              <form method="POST">
                <?= csrfField() ?>
                <input type="hidden" name="section" value="gallery_delete">
                <input type="hidden" name="id" value="<?= (int) $g['id'] ?>">
                <button type="submit" class="btn btn-outline-danger btn-sm" data-confirm="Hapus foto galeri ini?"><i class="bi bi-trash"></i></button>
              </form>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>

    <div class="col-lg-6">
      <div class="ob-card p-4 mb-4">
        <h2 class="h5 fw-bold mb-3">Tambah Testimoni Pelanggan</h2>
        <form method="POST">
          <?= csrfField() ?>
          <input type="hidden" name="section" value="testimonial_add">
          <div class="row g-2 mb-3">
            <div class="col-6">
              <label class="form-label small fw-semibold">Nama Pelanggan</label>
              <input type="text" name="customer_name" class="form-control" required>
            </div>
            <div class="col-4">
              <label class="form-label small fw-semibold">Profesi / Label</label>
              <input type="text" name="customer_role" class="form-control" value="Pelanggan">
            </div>
            <div class="col-2">
              <label class="form-label small fw-semibold">Rating</label>
              <input type="number" name="rating" class="form-control" min="1" max="5" value="5">
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label small fw-semibold">Komentar</label>
            <textarea name="comment" rows="2" class="form-control" required></textarea>
          </div>
          <button type="submit" class="btn btn-gold btn-sm">Simpan Testimoni</button>
        </form>
      </div>

      <div class="ob-card p-4">
        <h3 class="h6 fw-bold mb-3">Daftar Testimoni</h3>
        <div class="d-grid gap-2">
          <?php foreach ($testimonials as $t): ?>
            <div class="d-flex align-items-start justify-content-between gap-2 border rounded-3 p-2">
              <div>
                <div class="small fw-semibold"><?= e($t['customer_name']) ?> <span class="text-warning">(<?= (int) $t['rating'] ?>★)</span></div>
                <div class="small text-muted"><?= e($t['comment']) ?></div>
              </div>
              <form method="POST">
                <?= csrfField() ?>
                <input type="hidden" name="section" value="testimonial_delete">
                <input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
                <button type="submit" class="btn btn-outline-danger btn-sm" data-confirm="Hapus testimoni ini?"><i class="bi bi-trash"></i></button>
              </form>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/admin_layout_bottom.php'; ?>
