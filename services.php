<?php
declare(strict_types=1);

require_once __DIR__ . '/config/app.php';

$pdo = getDB();
$selectedCat = trim((string) ($_GET['kategori'] ?? ''));

$categories = $pdo->query('SELECT DISTINCT category FROM services WHERE is_active = 1 ORDER BY category ASC')->fetchAll(PDO::FETCH_COLUMN);

if ($selectedCat !== '') {
    $stmt = $pdo->prepare('SELECT * FROM services WHERE is_active = 1 AND category = ? ORDER BY is_featured DESC, price ASC');
    $stmt->execute([$selectedCat]);
    $services = $stmt->fetchAll();
} else {
    $services = $pdo->query('SELECT * FROM services WHERE is_active = 1 ORDER BY is_featured DESC, category ASC, price ASC')->fetchAll();
}

function serviceIconFor(string $category): string
{
    $cat = strtolower($category);
    if (str_contains($cat, 'tattoo') || str_contains($cat, 'tatto')) {
        return 'bi-vector-pen';
    }
    if (str_contains($cat, 'treatment') || str_contains($cat, 'scalp')) {
        return 'bi-stars';
    }
    if (str_contains($cat, 'grooming') || str_contains($cat, 'beard')) {
        return 'bi-droplet-half';
    }
    return 'bi-scissors';
}

$pageTitle = 'Layanan & Harga';
$bodyClass = 'has-mobile-cta';
$showMobileCta = true;

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<section class="ob-page-header">
  <div class="container">
    <span class="ob-section-label">Menu Barbershop &amp; Tattoo</span>
    <h1 class="display-5 fw-bold mb-2 so-chrome-text">Layanan &amp; Investasi</h1>
    <p class="mb-0">Pilih perawatan grooming rambut atau sesi karya tattoo custom sesuai kebutuhan Anda.</p>
  </div>
</section>

<section class="ob-section">
  <div class="container">
    <!-- Filter Kategori -->
    <div class="d-flex flex-wrap gap-2 mb-4">
      <a href="<?= e(baseUrl('services.php')) ?>" class="btn btn-sm <?= $selectedCat === '' ? 'btn-gold' : 'btn-outline-gold' ?> rounded-pill px-3">
        Semua Layanan
      </a>
      <?php foreach ($categories as $cat): ?>
        <a href="<?= e(baseUrl('services.php?kategori=' . urlencode($cat))) ?>"
           class="btn btn-sm <?= $selectedCat === $cat ? 'btn-gold' : 'btn-outline-gold' ?> rounded-pill px-3">
          <?= e($cat) ?>
        </a>
      <?php endforeach; ?>
    </div>

    <?php if (empty($services)): ?>
      <div class="ob-card p-5 text-center text-muted">Belum ada layanan tersedia pada kategori ini.</div>
    <?php else: ?>
      <div class="row g-4">
        <?php foreach ($services as $svc): ?>
          <div class="col-md-6 col-lg-4 reveal-up">
            <div class="ob-card ob-card-hover h-100 p-4 d-flex flex-column">
              <div class="d-flex justify-content-between align-items-start mb-3">
                <span class="ob-service-icon"><i class="bi <?= e(serviceIconFor((string) $svc['category'])) ?>"></i></span>
                <span class="badge rounded-pill text-bg-light border font-tech"><?= e($svc['category']) ?></span>
              </div>
              <h2 class="h4 fw-bold mb-2"><?= e($svc['name']) ?></h2>
              <p class="text-muted small flex-grow-1 mb-4"><?= e($svc['description']) ?></p>

              <div class="d-flex justify-content-between align-items-center pt-3 border-top">
                <div>
                  <div class="so-price fs-5"><?= formatRupiah($svc['price']) ?></div>
                  <div class="small text-muted"><i class="bi bi-clock me-1"></i>Durasi <?= (int) $svc['duration_minutes'] ?> menit</div>
                </div>
                <a href="<?= e(baseUrl('user/booking.php?service_id=' . (int) $svc['id'])) ?>" class="btn btn-gold btn-sm px-3">
                  Booking
                </a>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>