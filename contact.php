<?php
declare(strict_types=1);

require_once __DIR__ . '/config/app.php';

$pageTitle = 'Kontak & Lokasi';
$bodyClass = 'has-mobile-cta';
$showMobileCta = true;

$address      = setting('address', 'Jl. Kemang Raya No. 88, Jakarta Selatan');
$whatsapp     = setting('whatsapp', '6281234567890');
$waDigits     = preg_replace('/[^0-9]/', '', $whatsapp);
$instagram    = setting('instagram', '@s.o.barbertattoo');
$tiktok       = setting('tiktok', '@s.o.barbertattoo');
$email        = setting('email', 'concierge@sobarbertattoo.id');
$openingHours = setting('opening_hours', 'Senin - Minggu: 10.00 - 22.00 WIB');
$mapsUrl      = setting('maps_embed_url', 'https://www.google.com/maps?q=Kemang+Raya+Jakarta+Selatan&output=embed');

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<section class="ob-page-header">
  <div class="container">
    <span class="ob-section-label">Concierge &amp; Studio</span>
    <h1 class="display-5 fw-bold mb-2 so-chrome-text">Kontak &amp; Lokasi</h1>
    <p class="mb-0">Kunjungi studio kami atau konsultasikan rencana potongan rambut dan desain tattoo Anda via WhatsApp.</p>
  </div>
</section>

<section class="ob-section">
  <div class="container">
    <div class="row g-4">
      <div class="col-lg-5">
        <div class="ob-card p-4 h-100 d-flex flex-column justify-content-between">
          <div>
            <h2 class="h4 fw-bold mb-3">Informasi Studio</h2>
            <div class="d-grid gap-3">
              <div class="d-flex gap-3">
                <span class="ob-service-icon flex-shrink-0"><i class="bi bi-geo-alt"></i></span>
                <div>
                  <div class="small text-muted">Alamat Studio</div>
                  <div class="fw-semibold text-white"><?= e($address) ?></div>
                </div>
              </div>
              <div class="d-flex gap-3">
                <span class="ob-service-icon flex-shrink-0"><i class="bi bi-whatsapp"></i></span>
                <div>
                  <div class="small text-muted">WhatsApp Concierge</div>
                  <a href="https://wa.me/<?= e($waDigits) ?>" target="_blank" rel="noopener" class="fw-semibold text-white">
                    +<?= e($waDigits) ?>
                  </a>
                </div>
              </div>
              <div class="d-flex gap-3">
                <span class="ob-service-icon flex-shrink-0"><i class="bi bi-instagram"></i></span>
                <div>
                  <div class="small text-muted">Instagram</div>
                  <a href="https://instagram.com/<?= e(ltrim($instagram, '@')) ?>" target="_blank" rel="noopener" class="fw-semibold text-white">
                    <?= e($instagram) ?>
                  </a>
                </div>
              </div>
              <?php if ($tiktok !== ''): ?>
              <div class="d-flex gap-3">
                <span class="ob-service-icon flex-shrink-0"><i class="bi bi-tiktok"></i></span>
                <div>
                  <div class="small text-muted">TikTok</div>
                  <a href="https://www.tiktok.com/@<?= e(ltrim($tiktok, '@')) ?>" target="_blank" rel="noopener" class="fw-semibold text-white">
                    <?= e($tiktok) ?>
                  </a>
                </div>
              </div>
              <?php endif; ?>
              <div class="d-flex gap-3">
                <span class="ob-service-icon flex-shrink-0"><i class="bi bi-clock"></i></span>
                <div>
                  <div class="small text-muted">Jam Operasional</div>
                  <div class="fw-semibold text-white"><?= e($openingHours) ?></div>
                </div>
              </div>
              <?php if ($email !== ''): ?>
                <div class="d-flex gap-3">
                  <span class="ob-service-icon flex-shrink-0"><i class="bi bi-envelope"></i></span>
                  <div>
                    <div class="small text-muted">Email</div>
                    <div class="fw-semibold text-white"><?= e($email) ?></div>
                  </div>
                </div>
              <?php endif; ?>
            </div>
          </div>

          <div class="d-grid gap-2 mt-4 pt-3 border-top">
            <a href="https://wa.me/<?= e($waDigits) ?>?text=Halo%20<?= urlencode(setting('shop_name', 'S.O Barbershop & Tattoo')) ?>%2C%20saya%20ingin%20konsultasi%20atau%20booking%20jadwal." target="_blank" rel="noopener" class="btn btn-gold">
              <i class="bi bi-whatsapp me-2"></i>Konsultasi via WhatsApp
            </a>
            <a href="<?= e(baseUrl('user/booking.php')) ?>" class="btn btn-outline-gold">
              <i class="bi bi-calendar-check me-2"></i>Booking Online Sekarang
            </a>
          </div>
        </div>
      </div>

      <div class="col-lg-7">
        <div class="ob-card overflow-hidden h-100" style="min-height: 380px;">
          <iframe
            src="<?= e($mapsUrl) ?>"
            width="100%"
            height="100%"
            style="border:0; min-height: 380px;"
            allowfullscreen=""
            loading="lazy"
            referrerpolicy="no-referrer-when-downgrade"
            title="Lokasi <?= e(setting('shop_name', 'S.O Barbershop & Tattoo')) ?>"></iframe>
        </div>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>