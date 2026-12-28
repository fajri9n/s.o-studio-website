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
    <div class="d-flex flex-wrap gap-2 mb-4">
      <a href="<?= e(baseUrl('gallery.php')) ?>" class="btn btn-sm <?= $filter === '' ? 'btn-gold' : 'btn-outline-gold' ?> rounded-pill px-3">Semua</a>
      <a href="<?= e(baseUrl('gallery.php?kategori=tempat')) ?>" class="btn btn-sm <?= $filter === 'tempat' ? 'btn-gold' : 'btn-outline-gold' ?> rounded-pill px-3">Suasana Studio</a>
      <a href="<?= e(baseUrl('gallery.php?kategori=haircut')) ?>" class="btn btn-sm <?= $filter === 'haircut' ? 'btn-gold' : 'btn-outline-gold' ?> rounded-pill px-3">Hasil Haircut</a>
      <a href="<?= e(baseUrl('gallery.php?kategori=tattoo')) ?>" class="btn btn-sm <?= $filter === 'tattoo' ? 'btn-gold' : 'btn-outline-gold' ?> rounded-pill px-3">Karya Tattoo</a>
    </div>

    <?php if (empty($items)): ?>
      <div class="ob-card p-5 text-center text-muted">Belum ada dokumentasi pada kategori ini.</div>
    <?php else: ?>
      <div class="row g-4">
        <?php foreach ($items as $item): ?>
          <div class="col-md-6 col-lg-4 reveal-up">
            <div class="ob-card ob-card-hover h-100">
              <div class="overflow-hidden">
                <img src="<?= e(baseUrl($item['image_path'])) ?>" alt="<?= e($item['title']) ?>" class="ob-gallery-img">
              </div>
              <div class="p-3 p-md-4">
                <span class="badge rounded-pill text-bg-light border font-tech mb-2">
                  <?= e(galleryCategoryLabel((string) $item['category'])) ?>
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

<?php require_once __DIR__ . '/includes/footer.php'; ?>