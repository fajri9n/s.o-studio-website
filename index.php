<?php
declare(strict_types=1);

require_once __DIR__ . '/config/app.php';

$pdo = getDB();

$featuredServices = $pdo->query('SELECT * FROM services WHERE is_active = 1 ORDER BY is_featured DESC, id ASC LIMIT 6')->fetchAll();
$featuredBarbers  = $pdo->query('SELECT * FROM barbers WHERE is_active = 1 ORDER BY is_featured DESC, id ASC LIMIT 3')->fetchAll();
$testimonials     = $pdo->query('SELECT * FROM testimonials WHERE is_active = 1 ORDER BY id DESC LIMIT 3')->fetchAll();

$shopName      = setting('shop_name', 'S.O Barbershop & Tattoo');
$shopSlogan    = setting('shop_slogan', 'Precision Cuts. Eternal Ink.');
$shopShortDesc = setting('shop_short_desc', 'Studio eksklusif yang memadukan seni pangkas rambut presisi dan karya tattoo artistik berstandar sterilisasi medis dalam atmosfer privat yang elegan.');
$openingHours  = setting('opening_hours', 'Senin - Minggu: 10.00 - 22.00 WIB');
$address       = setting('address', 'Jl. Kemang Raya No. 88, Jakarta Selatan');

function serviceCategoryIcon(string $category): string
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

$pageTitle = 'Beranda';
$bodyClass = 'has-mobile-cta';
$showMobileCta = true;

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<!-- Hero Section -->
<section class="ob-hero">
  <div class="ob-hero-bg" style="background-image: url('<?= e(baseUrl('assets/images/studio-hero.jpg')) ?>');"></div>
  <div class="container">
    <div class="row align-items-center g-4 g-lg-5">
      <div class="col-lg-6">
        <span class="ob-hero-badge mb-3">
          <i class="bi bi-gem so-accent-gold"></i> Private Barbershop &amp; Tattoo Atelier
        </span>
        <h1 class="display-3 fw-bold mb-3 so-chrome-text" style="line-height: 1.05;"><?= e($shopName) ?></h1>
        <p class="font-tech so-accent-gold fw-semibold mb-3" style="font-size: 1.08rem; letter-spacing: 0.14em; text-transform: uppercase;">
          <?= e($shopSlogan) ?>
        </p>
        <p class="text-muted mb-4" style="max-width: 540px; font-size: 1.02rem;"><?= e($shopShortDesc) ?></p>

        <div class="d-flex flex-wrap gap-3">
          <a href="<?= e(baseUrl('user/booking.php')) ?>" class="btn btn-gold btn-lg px-4">
            <i class="bi bi-calendar-check me-2"></i>Booking Sekarang
          </a>
          <a href="<?= e(baseUrl('services.php')) ?>" class="btn btn-outline-gold btn-lg px-4">
            Jelajahi Layanan
          </a>
        </div>

        <div class="row g-3 mt-4 pt-4 border-top">
          <div class="col-4">
            <div class="h3 fw-bold font-tech mb-0 so-chrome-text">100%</div>
            <div class="small text-muted">Steril &amp; Cartridge Baru</div>
          </div>
          <div class="col-4">
            <div class="h3 fw-bold font-tech mb-0 so-chrome-text">2 Craft</div>
            <div class="small text-muted">Barber &amp; Tattoo Studio</div>
          </div>
          <div class="col-4">
            <div class="h3 fw-bold font-tech mb-0 so-chrome-text">Privat</div>
            <div class="small text-muted">Reservasi Tanpa Antre</div>
          </div>
        </div>
      </div>

      <div class="col-lg-6">
        <div class="ob-hero-card">
          <img src="<?= e(baseUrl('assets/images/studio-hero.jpg')) ?>" alt="Suasana <?= e($shopName) ?>" class="so-hero-photo">
          <div class="so-hero-crest-overlay">
            <div class="d-flex align-items-center gap-3">
              <img src="<?= e(baseUrl('assets/images/logo-so.jpg')) ?>" alt="Emblem S.O" class="so-hero-crest-logo">
              <div>
                <div class="fw-bold text-white small">S.O Studio Sanctuary</div>
                <div class="text-muted" style="font-size: 0.78rem;"><?= e($openingHours) ?></div>
              </div>
            </div>
            <a href="<?= e(baseUrl('gallery.php')) ?>" class="btn btn-outline-gold btn-sm d-none d-sm-inline-flex">
              Galeri <i class="bi bi-arrow-up-right ms-1"></i>
            </a>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Informasi Singkat -->
<section class="py-4">
  <div class="container">
    <div class="ob-info-strip p-3 p-md-4">
      <div class="row g-3 align-items-center">
        <div class="col-md-4 d-flex align-items-center gap-3">
          <span class="ob-service-icon flex-shrink-0"><i class="bi bi-clock-history"></i></span>
          <div>
            <div class="small text-muted">Jam Operasional</div>
            <div class="fw-semibold small text-white"><?= e($openingHours) ?></div>
          </div>
        </div>
        <div class="col-md-4 d-flex align-items-center gap-3">
          <span class="ob-service-icon flex-shrink-0"><i class="bi bi-geo-alt"></i></span>
          <div>
            <div class="small text-muted">Lokasi Studio</div>
            <div class="fw-semibold small text-white"><?= e($address) ?></div>
          </div>
        </div>
        <div class="col-md-4 d-flex align-items-center gap-3">
          <span class="ob-service-icon flex-shrink-0"><i class="bi bi-shield-check"></i></span>
          <div>
            <div class="small text-muted">Reservasi &amp; Pembayaran</div>
            <div class="fw-semibold small text-white">Tunai, Transfer Bank &amp; QRIS</div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Dua Pilar Keahlian: Barbershop & Tattoo -->
<section class="ob-section pb-0">
  <div class="container">
    <div class="text-center mb-4">
      <span class="ob-section-label">Two Crafts, One Sanctuary</span>
      <h2 class="display-6 fw-bold mb-1">Barbershop &amp; Tattoo Atelier</h2>
      <div class="ob-divider mx-auto"></div>
    </div>

    <div class="row g-4">
      <div class="col-lg-6 reveal-up">
        <div class="so-pillar-card">
          <img src="<?= e(baseUrl('assets/images/haircut-1.jpg')) ?>" alt="Barbershop Craft" class="so-pillar-bg">
          <div class="so-pillar-overlay">
            <span class="font-tech so-accent-gold small fw-semibold" style="letter-spacing: 0.16em;">01 / BARBERSHOP</span>
            <h3 class="h2 fw-bold text-white mt-1 mb-2">Precision Haircut &amp; Grooming</h3>
            <p class="small text-muted mb-3">Dari skin fade modern hingga classic gentleman cut dan hot towel shave yang dirancang khusus mengikuti struktur wajah Anda.</p>
            <a href="<?= e(baseUrl('services.php?kategori=Barbershop')) ?>" class="btn btn-outline-gold btn-sm">
              Menu Barbershop <i class="bi bi-arrow-right ms-1"></i>
            </a>
          </div>
        </div>
      </div>

      <div class="col-lg-6 reveal-up">
        <div class="so-pillar-card">
          <img src="<?= e(baseUrl('assets/images/tattoo-work-2.jpg')) ?>" alt="Tattoo Atelier Craft" class="so-pillar-bg">
          <div class="so-pillar-overlay">
            <span class="font-tech so-accent-gold small fw-semibold" style="letter-spacing: 0.16em;">02 / TATTOO STUDIO</span>
            <h3 class="h2 fw-bold text-white mt-1 mb-2">Custom Ink &amp; Sterile Artistry</h3>
            <p class="small text-muted mb-3">Fine line, geometric blackwork, hingga black &amp; grey realism di ruang privat dengan cartridge steril sekali pakai dan tinta premium.</p>
            <a href="<?= e(baseUrl('services.php?kategori=Tattoo')) ?>" class="btn btn-outline-gold btn-sm">
              Menu Tattoo <i class="bi bi-arrow-right ms-1"></i>
            </a>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Layanan Unggulan -->
<section class="ob-section">
  <div class="container">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-4 gap-3">
      <div>
        <span class="ob-section-label">Curated Services</span>
        <h2 class="h1 fw-bold mb-0">Layanan Unggulan Studio</h2>
        <div class="ob-divider mb-0"></div>
      </div>
      <a href="<?= e(baseUrl('services.php')) ?>" class="btn btn-outline-gold btn-sm">
        Semua Layanan <i class="bi bi-arrow-right ms-1"></i>
      </a>
    </div>

    <div class="row g-4">
      <?php foreach ($featuredServices as $svc): ?>
        <div class="col-md-6 col-lg-4 reveal-up">
          <div class="ob-card ob-card-hover h-100 p-4 d-flex flex-column">
            <div class="d-flex justify-content-between align-items-start mb-3">
              <span class="ob-service-icon"><i class="bi <?= e(serviceCategoryIcon((string) $svc['category'])) ?>"></i></span>
              <span class="badge rounded-pill text-bg-light border font-tech"><?= e($svc['category']) ?></span>
            </div>
            <h3 class="h4 fw-bold mb-2"><?= e($svc['name']) ?></h3>
            <p class="text-muted small flex-grow-1 mb-3"><?= e($svc['description']) ?></p>
            <div class="d-flex justify-content-between align-items-center pt-3 border-top">
              <div>
                <div class="so-price fs-5"><?= formatRupiah($svc['price']) ?></div>
                <div class="small text-muted"><i class="bi bi-clock me-1"></i><?= (int) $svc['duration_minutes'] ?> menit</div>
              </div>
              <a href="<?= e(baseUrl('user/booking.php?service_id=' . (int) $svc['id'])) ?>" class="btn btn-gold btn-sm">
                Pilih
              </a>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- Barber & Tattoo Artist Unggulan -->
<section class="ob-section pt-0">
  <div class="container">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-4 gap-3">
      <div>
        <span class="ob-section-label">Master Barbers &amp; Tattoo Artists</span>
        <h2 class="h1 fw-bold mb-0">Tim Spesialis Kami</h2>
        <div class="ob-divider mb-0"></div>
      </div>
      <a href="<?= e(baseUrl('barbers.php')) ?>" class="btn btn-outline-gold btn-sm">
        Lihat Jadwal Tim <i class="bi bi-arrow-right ms-1"></i>
      </a>
    </div>

    <?php if (count($featuredBarbers) === 1): ?>
      <?php
        $barber = $featuredBarbers[0];
        $photo  = $barber['photo'] ?: 'assets/images/barber-1.jpg';
      ?>
      <div class="ob-card ob-card-hover overflow-hidden reveal-up">
        <div class="row g-0 align-items-center">
          <div class="col-md-5 col-lg-4">
            <img src="<?= e(baseUrl($photo)) ?>" alt="<?= e($barber['name']) ?>" class="ob-barber-img h-100" style="max-height: 360px;">
          </div>
          <div class="col-md-7 col-lg-8">
            <div class="p-4 p-lg-5">
              <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">
                  <?= (int) $barber['experience_years'] ?> Tahun Pengalaman
                </span>
              </div>
              <h3 class="h2 fw-bold mb-1"><?= e($barber['name']) ?></h3>
              <div class="fw-semibold mb-3 so-accent-gold"><?= e($barber['specialty']) ?></div>
              <p class="text-muted mb-4"><?= e($barber['bio']) ?></p>
              <div class="d-flex flex-wrap gap-2">
                <a href="<?= e(baseUrl('user/booking.php?barber_id=' . (int) $barber['id'])) ?>" class="btn btn-gold">
                  <i class="bi bi-calendar2-plus me-1"></i> Booking dengan <?= e(explode(' ', $barber['name'])[0]) ?>
                </a>
                <a href="<?= e(baseUrl('barbers.php')) ?>" class="btn btn-outline-gold">
                  Lihat Jadwal Kerja
                </a>
              </div>
            </div>
          </div>
        </div>
      </div>
    <?php else: ?>
      <div class="row g-4">
        <?php foreach ($featuredBarbers as $barber): ?>
          <?php $photo = $barber['photo'] ?: 'assets/images/barber-1.jpg'; ?>
          <div class="col-md-6 col-lg-4 reveal-up">
            <div class="ob-card ob-card-hover h-100 d-flex flex-column">
              <img src="<?= e(baseUrl($photo)) ?>" alt="<?= e($barber['name']) ?>" class="ob-barber-img">
              <div class="p-4 d-flex flex-column flex-grow-1">
                <div class="d-flex justify-content-between align-items-center mb-1">
                  <h3 class="h4 fw-bold mb-0"><?= e($barber['name']) ?></h3>
                  <span class="badge rounded-pill text-bg-light border font-tech">
                    <?= (int) $barber['experience_years'] ?> Thn Exp
                  </span>
                </div>
                <div class="small fw-semibold mb-2 so-accent-gold"><?= e($barber['specialty']) ?></div>
                <p class="text-muted small flex-grow-1 mb-3"><?= e($barber['bio']) ?></p>
                <a href="<?= e(baseUrl('user/booking.php?barber_id=' . (int) $barber['id'])) ?>" class="btn btn-gold btn-sm w-100">
                  <i class="bi bi-calendar2-plus me-1"></i> Booking dengan <?= e(explode(' ', $barber['name'])[0]) ?>
                </a>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<!-- Testimoni Pelanggan -->
<section class="ob-section pt-0">
  <div class="container">
    <div class="text-center mb-4">
      <span class="ob-section-label">Client Reviews</span>
      <h2 class="h1 fw-bold mb-1">Kata Klien S.O Studio</h2>
      <div class="ob-divider mx-auto"></div>
    </div>

    <div class="row g-4">
      <?php foreach ($testimonials as $item): ?>
        <div class="col-md-4 reveal-up">
          <div class="ob-card h-100 p-4 d-flex flex-column">
            <div class="so-accent-gold mb-2">
              <?php for ($i = 0; $i < (int) $item['rating']; $i++): ?>
                <i class="bi bi-star-fill"></i>
              <?php endfor; ?>
            </div>
            <p class="text-muted fst-italic flex-grow-1 mb-3">"<?= e($item['comment']) ?>"</p>
            <div class="pt-3 border-top">
              <div class="fw-bold text-white"><?= e($item['customer_name']) ?></div>
              <div class="small text-muted"><?= e($item['customer_role']) ?></div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- CTA Banner -->
<section class="pb-5">
  <div class="container">
    <div class="rounded-4 p-4 p-md-5 text-white d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-4"
         style="background: radial-gradient(circle at 85% 20%, rgba(215, 224, 240, 0.12), transparent 45%), linear-gradient(135deg, #0b0d12 0%, #151923 100%); border: 1px solid rgba(225, 232, 245, 0.2);">
      <div class="d-flex align-items-center gap-4">
        <img src="<?= e(baseUrl('assets/images/logo-so.jpg')) ?>" alt="Logo S.O" class="d-none d-sm-block" style="height: 76px; mix-blend-mode: lighten;">
        <div>
          <span class="font-tech so-accent-gold small text-uppercase" style="letter-spacing: 0.16em;">Private Appointment</span>
          <h3 class="h2 fw-bold mb-1">Siap Untuk Potongan Presisi atau Karya Tattoo Baru?</h3>
          <p class="text-muted mb-0">Amankan sesi Anda bersama Barber &amp; Tattoo Artist pilihan secara online dalam hitungan detik.</p>
        </div>
      </div>
      <a href="<?= e(baseUrl('user/booking.php')) ?>" class="btn btn-gold btn-lg px-4 flex-shrink-0">
        <i class="bi bi-calendar-check me-2"></i>Booking Sekarang
      </a>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>