<?php
declare(strict_types=1);

require_once __DIR__ . '/config/app.php';

$pdo = getDB();
$filter = trim((string) ($_GET['kategori'] ?? ''));

if (in_array($filter, ['tempat', 'haircut', 'tattoo'], true)) {
    $stmt = $pdo->prepare('SELECT * FROM gallery WHERE is_active = 1 AND category = ? ORDER BY id DESC');
    $stmt->execute([$filter]);
    $items = $stmt->fetchAll();
} else {
    $filter = '';
    $items = $pdo->query('SELECT * FROM gallery WHERE is_active = 1 ORDER BY id DESC')->fetchAll();
}

function galleryCategoryLabel(string $cat): string
{
    return match ($cat) {
        'tempat' => 'Suasana Studio',
        'tattoo' => 'Karya Tattoo',
        default  => 'Hasil Haircut',
    };
}

$pageTitle = 'Galeri';
$bodyClass = 'has-mobile-cta';
$showMobileCta = true;

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<section class="ob-page-header">
  <div class="container">
    <span class="ob-section-label">Portfolio &amp; Sanctuary</span>
    <h1 class="display-5 fw-bold mb-2 so-chrome-text">Galeri <?= e(setting('shop_name', 'S.O Barbershop & Tattoo')) ?></h1>
    <p class="mb-0">Intip atmosfer studio obsidian kami, hasil potongan rambut presisi, serta portofolio karya tattoo.</p>
  </div>
</section>

<section class="ob-section">
  <div class="container">
    <div class="so-filter-bar mb-4">
      <a href="<?= e(baseUrl('gallery.php')) ?>" class="btn btn-sm <?= $filter === '' ? 'btn-gold' : 'btn-outline-gold' ?> rounded-pill px-3">Semua</a>
      <a href="<?= e(baseUrl('gallery.php?kategori=tempat')) ?>" class="btn btn-sm <?= $filter === 'tempat' ? 'btn-gold' : 'btn-outline-gold' ?> rounded-pill px-3">Suasana Studio</a>
      <a href="<?= e(baseUrl('gallery.php?kategori=haircut')) ?>" class="btn btn-sm <?= $filter === 'haircut' ? 'btn-gold' : 'btn-outline-gold' ?> rounded-pill px-3">Hasil Haircut</a>
      <a href="<?= e(baseUrl('gallery.php?kategori=tattoo')) ?>" class="btn btn-sm <?= $filter === 'tattoo' ? 'btn-gold' : 'btn-outline-gold' ?> rounded-pill px-3">Karya Tattoo</a>
    </div>

    <?php if (empty($items)): ?>
      <div class="ob-card p-5 text-center text-muted">Belum ada dokumentasi pada kategori ini.</div>
    <?php else: ?>
      <div class="row g-3 g-md-4">
        <?php foreach ($items as $item): ?>
          <?php $catLabel = galleryCategoryLabel((string) $item['category']); ?>
          <div class="col-sm-6 col-lg-4 reveal-up">
            <div class="ob-card ob-card-hover h-100">
              <div class="overflow-hidden so-gallery-trigger"
                   role="button"
                   tabindex="0"
                   data-bs-toggle="modal"
                   data-bs-target="#galleryLightboxModal"
                   data-img="<?= e(baseUrl($item['image_path'])) ?>"
                   data-title="<?= e($item['title']) ?>"
                   data-cat="<?= e($catLabel) ?>"
                   data-desc="<?= e($item['description'] ?? '') ?>">
                <img src="<?= e(baseUrl($item['image_path'])) ?>" alt="<?= e($item['title']) ?>" class="ob-gallery-img">
                <span class="so-gallery-zoom-hint"><i class="bi bi-arrows-fullscreen"></i></span>
              </div>
              <div class="p-3 p-md-4">
                <span class="badge rounded-pill text-bg-light border font-tech mb-2">
                  <?= e($catLabel) ?>
                </span>
                <h2 class="h5 fw-bold mb-1"><?= e($item['title']) ?></h2>
                <?php if (!empty($item['description'])): ?>
                  <p class="text-muted small mb-0"><?= e($item['description']) ?></p>
                <?php endif; ?>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<!-- Lightbox Modal Galeri -->
<div class="modal fade" id="galleryLightboxModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content overflow-hidden">
      <div class="modal-header">
        <div>
          <span class="badge rounded-pill text-bg-light border font-tech mb-1" id="lightboxCat"></span>
          <h5 class="modal-title font-display fw-bold fs-4 mb-0" id="lightboxTitle"></h5>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body p-0 bg-black text-center">
        <img id="lightboxImg" src="#" alt="" class="img-fluid w-100" style="max-height: 70vh; object-fit: contain;">
      </div>
      <div class="modal-footer justify-content-between">
        <p class="small text-muted mb-0" id="lightboxDesc"></p>
        <a href="<?= e(baseUrl('user/booking.php')) ?>" class="btn btn-gold btn-sm flex-shrink-0">
          <i class="bi bi-calendar-check me-1"></i> Booking Sekarang
        </a>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const modal = document.getElementById('galleryLightboxModal');
  if (!modal) return;
  modal.addEventListener('show.bs.modal', function (event) {
    const trigger = event.relatedTarget;
    if (!trigger) return;
    document.getElementById('lightboxImg').src = trigger.getAttribute('data-img') || '';
    document.getElementById('lightboxImg').alt = trigger.getAttribute('data-title') || '';
    document.getElementById('lightboxTitle').textContent = trigger.getAttribute('data-title') || '';
    document.getElementById('lightboxCat').textContent = trigger.getAttribute('data-cat') || '';
    document.getElementById('lightboxDesc').textContent = trigger.getAttribute('data-desc') || '';
  });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>