<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
requireCustomer();

$pdo    = getDB();
$user   = currentUser();
$userId = (int) $user['id'];

$hasUserIdCol = false;
try {
    $colCheck = $pdo->query("SHOW COLUMNS FROM testimonials LIKE 'user_id'");
    $hasUserIdCol = (bool) $colCheck->fetch();
} catch (Throwable $e) {
    $hasUserIdCol = false;
}

$errors = [];
$old = [
    'customer_name' => $user['name'] ?? '',
    'customer_role' => 'Pelanggan Barbershop & Tattoo',
    'rating'        => 5,
    'comment'       => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? 'create';

    if ($action === 'delete' && $hasUserIdCol) {
        $tid = (int) ($_POST['id'] ?? 0);
        $pdo->prepare('DELETE FROM testimonials WHERE id = ? AND user_id = ?')->execute([$tid, $userId]);
        setFlash('success', 'Testimoni Anda berhasil dihapus.');
        redirect('user/testimonials.php');
    }

    $old['customer_name'] = trim((string) ($_POST['customer_name'] ?? $user['name']));
    $old['customer_role'] = trim((string) ($_POST['customer_role'] ?? 'Pelanggan S.O Studio'));
    $old['rating']        = max(1, min(5, (int) ($_POST['rating'] ?? 5)));
    $old['comment']       = trim((string) ($_POST['comment'] ?? ''));

    if (mb_strlen($old['customer_name']) < 2) {
        $errors[] = 'Nama tampilan minimal 2 karakter.';
    }
    if (mb_strlen($old['comment']) < 10) {
        $errors[] = 'Ulasan minimal 10 karakter agar bermanfaat bagi pelanggan lain.';
    }
    if (mb_strlen($old['comment']) > 500) {
        $errors[] = 'Ulasan maksimal 500 karakter.';
    }

    if (empty($errors)) {
        if ($hasUserIdCol) {
            $stmt = $pdo->prepare(
                'INSERT INTO testimonials (user_id, customer_name, customer_role, rating, comment, is_active) VALUES (?, ?, ?, ?, ?, 1)'
            );
            $stmt->execute([
                $userId,
                $old['customer_name'],
                $old['customer_role'] !== '' ? $old['customer_role'] : 'Pelanggan S.O Studio',
                $old['rating'],
                $old['comment'],
            ]);
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO testimonials (customer_name, customer_role, rating, comment, is_active) VALUES (?, ?, ?, ?, 1)'
            );
            $stmt->execute([
                $old['customer_name'],
                $old['customer_role'] !== '' ? $old['customer_role'] : 'Pelanggan S.O Studio',
                $old['rating'],
                $old['comment'],
            ]);
        }

        setFlash('success', 'Terima kasih! Testimoni Anda berhasil dikirim dan kini tampil di halaman Beranda.');
        redirect('user/testimonials.php');
    }
}

$myTestimonials = [];
if ($hasUserIdCol) {
    $myStmt = $pdo->prepare('SELECT * FROM testimonials WHERE user_id = ? ORDER BY id DESC');
    $myStmt->execute([$userId]);
    $myTestimonials = $myStmt->fetchAll();
} else {
    $myStmt = $pdo->prepare('SELECT * FROM testimonials WHERE customer_name = ? ORDER BY id DESC');
    $myStmt->execute([$user['name'] ?? '']);
    $myTestimonials = $myStmt->fetchAll();
}

$pageTitle = 'Tulis Testimoni';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<section class="py-4 py-lg-5">
  <div class="container">
    <div class="row g-4">
      <div class="col-lg-3">
        <?php require_once __DIR__ . '/../includes/sidebar_user.php'; ?>
      </div>

      <div class="col-lg-9">
        <div class="row g-4">
          <div class="col-lg-7">
            <div class="ob-card p-3 p-sm-4 p-md-5">
              <span class="ob-section-label">Ulasan Pelanggan</span>
              <h1 class="h3 fw-bold mb-1">Bagikan Pengalaman Anda</h1>
              <p class="text-muted small mb-4">Ceritakan kesan Anda setelah potong rambut, grooming, atau sesi tattoo di <?= e(setting('shop_name', 'S.O Barbershop & Tattoo')) ?>.</p>

              <?php if (!empty($errors)): ?>
                <div class="alert alert-danger border-0 small">
                  <ul class="mb-0 ps-3">
                    <?php foreach ($errors as $err): ?>
                      <li><?= e($err) ?></li>
                    <?php endforeach; ?>
                  </ul>
                </div>
              <?php endif; ?>

              <form method="POST">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="create">

                <div class="row g-3 mb-3">
                  <div class="col-md-6">
                    <label for="customer_name" class="form-label fw-semibold small">Nama Tampilan <span class="text-danger">*</span></label>
                    <input type="text" id="customer_name" name="customer_name" class="form-control" value="<?= e($old['customer_name']) ?>" required>
                  </div>
                  <div class="col-md-6">
                    <label for="customer_role" class="form-label fw-semibold small">Kategori Layanan / Profesi</label>
                    <select id="customer_role" name="customer_role" class="form-select">
                      <?php
                        $rolePresets = [
                            'Pelanggan Barbershop',
                            'Klien Tattoo Studio',
                            'Pelanggan Barbershop & Tattoo',
                            'Pelanggan Setia',
                        ];
                      ?>
                      <?php foreach ($rolePresets as $preset): ?>
                        <option value="<?= e($preset) ?>" <?= $old['customer_role'] === $preset ? 'selected' : '' ?>><?= e($preset) ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                </div>

                <div class="mb-3">
                  <label class="form-label fw-semibold small d-block">Rating Kepuasan <span class="text-danger">*</span></label>
                  <div class="so-star-picker" id="starPicker">
                    <input type="hidden" name="rating" id="ratingInput" value="<?= (int) $old['rating'] ?>">
                    <?php for ($r = 1; $r <= 5; $r++): ?>
                      <button type="button" class="so-star-btn <?= $r <= (int) $old['rating'] ? 'active' : '' ?>" data-value="<?= $r ?>" aria-label="<?= $r ?> Bintang">
                        <i class="bi bi-star-fill"></i>
                      </button>
                    <?php endfor; ?>
                    <span class="small text-muted ms-2 font-tech" id="ratingText"><?= (int) $old['rating'] ?>/5 Bintang</span>
                  </div>
                </div>

                <div class="mb-4">
                  <label for="comment" class="form-label fw-semibold small">Ulasan / Testimoni Anda <span class="text-danger">*</span></label>
                  <textarea id="comment" name="comment" rows="4" class="form-control" maxlength="500" placeholder="Contoh: Hasil potongan rapi banget, tempatnya nyaman dan steril..." required><?= e($old['comment']) ?></textarea>
                  <div class="form-text small">Maksimal 500 karakter.</div>
                </div>

                <button type="submit" class="btn btn-gold w-100 py-2">
                  <i class="bi bi-send-check me-1"></i> Kirim Testimoni
                </button>
              </form>
            </div>
          </div>

          <div class="col-lg-5">
            <div class="ob-card p-4 h-100">
              <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h5 fw-bold mb-0">Testimoni Anda</h2>
                <a href="<?= e(baseUrl('index.php#testimoni')) ?>" class="small so-accent-gold fw-semibold">Lihat di Beranda</a>
              </div>

              <?php if (empty($myTestimonials)): ?>
                <div class="text-center py-4 text-muted small">
                  <i class="bi bi-chat-square-heart fs-2 d-block mb-2 opacity-50"></i>
                  Anda belum pernah mengirim testimoni. Bagikan ulasan pertama Anda!
                </div>
              <?php else: ?>
                <div class="d-grid gap-3">
                  <?php foreach ($myTestimonials as $t): ?>
                    <div class="p-3 rounded-3 border bg-light">
                      <div class="d-flex justify-content-between align-items-center mb-2">
                        <div class="so-accent-gold small">
                          <?php for ($i = 0; $i < (int) $t['rating']; $i++): ?>
                            <i class="bi bi-star-fill"></i>
                          <?php endfor; ?>
                        </div>
                        <span class="badge rounded-pill text-bg-light border" style="font-size: 0.7rem;">
                          <?= (int) $t['is_active'] === 1 ? 'Ditampilkan' : 'Disembunyikan' ?>
                        </span>
                      </div>
                      <p class="small text-muted fst-italic mb-2">"<?= e($t['comment']) ?>"</p>
                      <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                        <div class="small text-muted"><?= e($t['customer_role']) ?></div>
                        <?php if ($hasUserIdCol): ?>
                          <form method="POST" class="d-inline">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
                            <button type="submit" class="btn btn-outline-danger btn-sm py-0 px-2" style="font-size: 0.75rem;" data-confirm="Hapus testimoni ini?">
                              <i class="bi bi-trash"></i>
                            </button>
                          </form>
                        <?php endif; ?>
                      </div>
                    </div>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const buttons = document.querySelectorAll('#starPicker .so-star-btn');
  const input   = document.getElementById('ratingInput');
  const label   = document.getElementById('ratingText');
  if (!buttons.length || !input) return;

  buttons.forEach(function (btn) {
    btn.addEventListener('click', function () {
      const val = parseInt(btn.getAttribute('data-value'), 10) || 5;
      input.value = val;
      if (label) label.textContent = val + '/5 Bintang';
      buttons.forEach(function (b) {
        const bv = parseInt(b.getAttribute('data-value'), 10) || 0;
        b.classList.toggle('active', bv <= val);
      });
    });
  });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
