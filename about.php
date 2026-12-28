<?php
declare(strict_types=1);

require_once __DIR__ . '/config/app.php';

$pageTitle = 'Tentang Kami';
$bodyClass = 'has-mobile-cta';
$showMobileCta = true;

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';

$missions = array_filter(array_map('trim', explode("\n", setting('about_mission'))));
?>

<section class="ob-page-header">
  <div class="container">
    <span class="ob-section-label">Profil Studio</span>
    <h1 class="display-5 fw-bold mb-2 so-chrome-text">Tentang <?= e(setting('shop_name', 'S.O Barbershop & Tattoo')) ?></h1>
    <p class="mb-0" style="max-width: 640px;"><?= e(setting('shop_slogan', 'Precision Cuts. Eternal Ink.')) ?></p>
  </div>
</section>

<section class="ob-section">
  <div class="container">
    <div class="row align-items-center g-4 g-lg-5 mb-5">
      <div class="col-lg-6 reveal-up">
        <div class="ob-card overflow-hidden">
          <img src="<?= e(baseUrl('assets/images/studio-hero.jpg')) ?>" alt="Interior S.O Studio" class="img-fluid w-100" style="max-height: 420px; object-fit: cover;">
        </div>
      </div>
      <div class="col-lg-6 reveal-up">
        <span class="ob-section-label">Atelier Story</span>
        <h2 class="h2 fw-bold">Ketajaman Grooming &amp; Seni Tattoo dalam Satu Ruang</h2>
        <div class="ob-divider"></div>
        <p class="text-muted mb-4"><?= nl2br(e(setting('about_profile'))) ?></p>

        <h3 class="h5 fw-bold mb-2">Filosofi &amp; Sejarah</h3>
        <p class="text-muted mb-0"><?= nl2br(e(setting('about_history'))) ?></p>
      </div>
    </div>

    <div class="row g-4">
      <div class="col-lg-5 reveal-up">
        <div class="ob-card p-4 h-100">
          <span class="ob-service-icon mb-3"><i class="bi bi-eye"></i></span>
          <h3 class="h4 fw-bold mb-3">Visi Studio</h3>
          <p class="text-muted mb-0"><?= nl2br(e(setting('about_vision'))) ?></p>
        </div>
      </div>
      <div class="col-lg-7 reveal-up">
        <div class="ob-card p-4 h-100">
          <span class="ob-service-icon mb-3"><i class="bi bi-shield-check"></i></span>
          <h3 class="h4 fw-bold mb-3">Misi &amp; Standar Sterilitas</h3>
          <ul class="list-unstyled d-grid gap-2 mb-0 text-muted">
            <?php foreach ($missions as $m): ?>
              <li class="d-flex align-items-start gap-2">
                <i class="bi bi-check-circle-fill so-accent-gold mt-1 flex-shrink-0"></i>
                <span><?= e($m) ?></span>
              </li>
            <?php endforeach; ?>
          </ul>
        </div>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>