<?php
declare(strict_types=1);

require_once __DIR__ . '/config/app.php';

$pdo = getDB();

// Proses pengiriman testimoni langsung dari Beranda untuk pelanggan yang sedang login
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_testimonial') {
    verifyCsrf();
    if (!isLoggedIn() || isAdminRole()) {
        setFlash('warning', 'Silakan login sebagai pelanggan untuk mengirim testimoni.');
        redirect('auth/login.php');
    }

    $user         = currentUser();
    $userId       = (int) $user['id'];
    $customerName = trim((string) ($_POST['customer_name'] ?? $user['name']));
    $customerRole = trim((string) ($_POST['customer_role'] ?? 'Pelanggan S.O Studio'));
    $rating       = max(1, min(5, (int) ($_POST['rating'] ?? 5)));
    $comment      = trim((string) ($_POST['comment'] ?? ''));

    if (mb_strlen($customerName) < 2 || mb_strlen($comment) < 10) {
        setFlash('danger', 'Nama minimal 2 karakter dan ulasan minimal 10 karakter.');
        redirect('index.php#testimoni');
    }

    $hasUserIdCol = false;
    try {
        $colCheck = $pdo->query("SHOW COLUMNS FROM testimonials LIKE 'user_id'");
        $hasUserIdCol = (bool) $colCheck->fetch();
    } catch (Throwable $e) {
        $hasUserIdCol = false;
    }

    if ($hasUserIdCol) {
        $stmt = $pdo->prepare('INSERT INTO testimonials (user_id, customer_name, customer_role, rating, comment, is_active) VALUES (?, ?, ?, ?, ?, 1)');
        $stmt->execute([$userId, $customerName, $customerRole !== '' ? $customerRole : 'Pelanggan S.O Studio', $rating, mb_substr($comment, 0, 500)]);
    } else {
        $stmt = $pdo->prepare('INSERT INTO testimonials (customer_name, customer_role, rating, comment, is_active) VALUES (?, ?, ?, ?, 1)');
        $stmt->execute([$customerName, $customerRole !== '' ? $customerRole : 'Pelanggan S.O Studio', $rating, mb_substr($comment, 0, 500)]);
    }

    setFlash('success', 'Terima kasih! Testimoni Anda telah ditambahkan.');
    redirect('index.php#testimoni');
}

$featuredServices = $pdo->query('SELECT * FROM services WHERE is_active = 1 ORDER BY is_featured DESC, id ASC LIMIT 6')->fetchAll();
$featuredBarbers  = $pdo->query('SELECT * FROM barbers WHERE is_active = 1 ORDER BY is_featured DESC, id ASC LIMIT 3')->fetchAll();
$testimonials     = $pdo->query('SELECT * FROM testimonials WHERE is_active = 1 ORDER BY id DESC LIMIT 6')->fetchAll();
$ratingStats      = $pdo->query('SELECT COUNT(*) AS total, COALESCE(AVG(rating), 5) AS avg_rating FROM testimonials WHERE is_active = 1')->fetch() ?: ['total' => 0, 'avg_rating' => 5];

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

$loggedUser = currentUser();
$isCustomer = $loggedUser && !isAdminRole($loggedUser['role'] ?? '');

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
      <div class="col-lg-6 text-center text-lg-start">
        <span class="ob-hero-badge mb-3">
          <i class="bi bi-gem so-accent-gold"></i> Private Barbershop &amp; Tattoo Atelier
        </span>
        <h1 class="so-hero-title fw-bold mb-2 mb-md-3 so-chrome-text"><?= e($shopName) ?></h1>
        <p class="font-tech so-accent-gold fw-semibold mb-3" style="font-size: 0.96rem; letter-spacing: 0.14em; text-transform: uppercase;">
          <?= e($shopSlogan) ?>
        </p>
        <p class="text-muted mb-4 mx-auto mx-lg-0" style="max-width: 540px; font-size: 0.98rem;"><?= e($shopShortDesc) ?></p>

        <div class="d-grid d-sm-flex flex-wrap justify-content-center justify-content-lg-start gap-2 gap-sm-3">
          <a href="<?= e(baseUrl('user/booking.php')) ?>" class="btn btn-gold btn-lg px-4">
            <i class="bi bi-calendar-check me-2"></i>Booking Sekarang
          </a>
          <a href="<?= e(baseUrl('services.php')) ?>" class="btn btn-outline-gold btn-lg px-4">
            Lihat Layanan &amp; Harga
          </a>
        </div>

        <div class="row g-2 g-sm-3 mt-4 pt-3 pt-md-4 border-top text-center text-lg-start">
          <div class="col-4">
            <div class="h4 h3-md fw-bold font-tech mb-0 so-chrome-text">100%</div>
            <div class="text-muted" style="font-size: 0.78rem;">Steril &amp; Jarum Baru</div>
          </div>
          <div class="col-4">
            <div class="h4 h3-md fw-bold font-tech mb-0 so-chrome-text">2 Craft</div>
            <div class="text-muted" style="font-size: 0.78rem;">Barber &amp; Tattoo</div>
          </div>
          <div class="col-4">
            <div class="h4 h3-md fw-bold font-tech mb-0 so-chrome-text">Privat</div>
            <div class="text-muted" style="font-size: 0.78rem;">Tanpa Antre</div>
          </div>
        </div>
      </div>

      <div class="col-lg-6">
        <div class="ob-hero-card">
          <img src="<?= e(baseUrl('assets/images/studio-hero.jpg')) ?>" alt="Suasana <?= e($shopName) ?>" class="so-hero-photo">
          <div class="so-hero-crest-overlay">
            <div class="d-flex align-items-center gap-2 gap-md-3 min-w-0">
              <img src="<?= e(baseUrl('assets/images/logo-so.jpg')) ?>" alt="Emblem S.O" class="so-hero-crest-logo">
              <div class="min-w-0">
                <div class="fw-bold text-white small text-truncate">S.O Studio Sanctuary</div>
                <div class="text-muted text-truncate" style="font-size: 0.74rem;"><?= e($openingHours) ?></div>
              </div>
            </div>
            <a href="<?= e(baseUrl('gallery.php')) ?>" class="btn btn-outline-gold btn-sm flex-shrink-0">
              Galeri <i class="bi bi-arrow-up-right ms-1"></i>
            </a>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Informasi Singkat -->
<section class="py-3 py-md-4">
  <div class="container">
    <div class="ob-info-strip p-3 p-md-4">
      <div class="row g-3 align-items-center">
        <div class="col-12 col-md-4 d-flex align-items-center gap-3">
          <span class="ob-service-icon"><i class="bi bi-clock-history"></i></span>
          <div class="min-w-0">
            <div class="small text-muted">Jam Operasional</div>
            <div class="fw-semibold small text-white"><?= e($openingHours) ?></div>
          </div>
        </div>
        <div class="col-12 col-md-4 d-flex align-items-center gap-3">
          <span class="ob-service-icon"><i class="bi bi-geo-alt"></i></span>
          <div class="min-w-0">
            <div class="small text-muted">Lokasi Studio</div>
            <div class="fw-semibold small text-white"><?= e($address) ?></div>
          </div>
        </div>
        <div class="col-12 col-md-4 d-flex align-items-center gap-3">
          <span class="ob-service-icon"><i class="bi bi-shield-check"></i></span>
          <div class="min-w-0">
            <div class="small text-muted">Metode Pembayaran</div>
            <div class="fw-semibold small text-white">Tunai, Transfer Bank &amp; QRIS</div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Alur Booking 3 Langkah (Mudah Dipahami) -->
<section class="ob-section py-4">
  <div class="container">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-4 gap-2">
      <div>
        <span class="ob-section-label">Cara Reservasi</span>
        <h2 class="h2 fw-bold mb-0">3 Langkah Mudah Booking Jadwal</h2>
      </div>
      <a href="<?= e(baseUrl('user/booking.php')) ?>" class="small fw-semibold so-accent-gold">
        Mulai Booking Sekarang <i class="bi bi-arrow-right ms-1"></i>
      </a>
    </div>

    <div class="row g-3">
      <div class="col-md-4 reveal-up">
        <div class="so-step-card">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <span class="so-step-num">LANGKAH 01</span>
            <i class="bi bi-scissors fs-4 so-accent-gold"></i>
          </div>
          <h3 class="h5 fw-bold text-white mb-2">Pilih Layanan &amp; Spesialis</h3>
          <p class="small text-muted mb-0">Tentukan layanan Barbershop atau Tattoo lalu pilih Master Barber maupun Tattoo Artist favorit Anda.</p>
        </div>
      </div>
      <div class="col-md-4 reveal-up">
        <div class="so-step-card">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <span class="so-step-num">LANGKAH 02</span>
            <i class="bi bi-calendar2-week fs-4 so-accent-gold"></i>
          </div>
          <h3 class="h5 fw-bold text-white mb-2">Tentukan Tanggal &amp; Jam</h3>
          <p class="small text-muted mb-0">Sistem menampilkan slot jam yang masih kosong secara langsung agar jadwal Anda tidak bentrok dengan tamu lain.</p>
        </div>
      </div>
      <div class="col-md-4 reveal-up">
        <div class="so-step-card">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <span class="so-step-num">LANGKAH 03</span>
            <i class="bi bi-credit-card-2-front fs-4 so-accent-gold"></i>
          </div>
          <h3 class="h5 fw-bold text-white mb-2">Pilih Pembayaran &amp; Datang</h3>
          <p class="small text-muted mb-0">Bayar Tunai di tempat, Transfer Bank, atau QRIS studio, lalu datang tepat waktu tanpa antre.</p>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Dua Pilar Keahlian: Barbershop & Tattoo -->
<section class="ob-section pt-3 pb-0">
  <div class="container">
    <div class="text-center mb-4">
      <span class="ob-section-label">Two Crafts, One Sanctuary</span>
      <h2 class="h1 fw-bold mb-1">Barbershop &amp; Tattoo Atelier</h2>
      <div class="ob-divider mx-auto"></div>
    </div>

    <div class="row g-3 g-md-4">
      <div class="col-lg-6 reveal-up">
        <div class="so-pillar-card">
          <img src="<?= e(baseUrl('assets/images/haircut-1.jpg')) ?>" alt="Barbershop Craft" class="so-pillar-bg">
          <div class="so-pillar-overlay">
            <span class="font-tech so-accent-gold small fw-semibold" style="letter-spacing: 0.16em;">01 / BARBERSHOP</span>
            <h3 class="h3 fw-bold text-white mt-1 mb-2">Precision Haircut &amp; Grooming</h3>
            <p class="small text-muted mb-3">Dari skin fade modern hingga classic gentleman cut dan hot towel shave yang dirancang mengikuti struktur wajah Anda.</p>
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
            <h3 class="h3 fw-bold text-white mt-1 mb-2">Custom Ink &amp; Sterile Artistry</h3>
            <p class="small text-muted mb-3">Fine line, geometric blackwork, hingga black &amp; grey realism di ruang privat dengan cartridge steril sekali pakai.</p>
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
      <a href="<?= e(baseUrl('services.php')) ?>" class="btn btn-outline-gold btn-sm align-self-start align-self-md-auto">
        Semua Layanan <i class="bi bi-arrow-right ms-1"></i>
      </a>
    </div>

    <div class="row g-3 g-md-4">
      <?php foreach ($featuredServices as $svc): ?>
        <div class="col-md-6 col-lg-4 reveal-up">
          <div class="ob-card ob-card-hover h-100 p-4 d-flex flex-column">
            <div class="d-flex justify-content-between align-items-start mb-3">
              <span class="ob-service-icon"><i class="bi <?= e(serviceCategoryIcon((string) $svc['category'])) ?>"></i></span>
              <span class="badge rounded-pill text-bg-light border font-tech"><?= e($svc['category']) ?></span>
            </div>
            <h3 class="h4 fw-bold mb-2"><?= e($svc['name']) ?></h3>
            <p class="text-muted small flex-grow-1 mb-3"><?= e($svc['description']) ?></p>
            <div class="d-flex justify-content-between align-items-center pt-3 border-top gap-2">
              <div>
                <div class="so-price fs-5"><?= formatRupiah($svc['price']) ?></div>
                <div class="small text-muted"><i class="bi bi-clock me-1"></i><?= (int) $svc['duration_minutes'] ?> menit</div>
              </div>
              <a href="<?= e(baseUrl('user/booking.php?service_id=' . (int) $svc['id'])) ?>" class="btn btn-gold btn-sm flex-shrink-0">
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
      <a href="<?= e(baseUrl('barbers.php')) ?>" class="btn btn-outline-gold btn-sm align-self-start align-self-md-auto">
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
            <img src="<?= e(baseUrl($photo)) ?>" alt="<?= e($barber['name']) ?>" class="ob-barber-img h-100 so-single-barber-img">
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
      <div class="row g-3 g-md-4">
        <?php foreach ($featuredBarbers as $barber): ?>
          <?php $photo = $barber['photo'] ?: 'assets/images/barber-1.jpg'; ?>
          <div class="col-md-6 col-lg-4 reveal-up">
            <div class="ob-card ob-card-hover h-100 d-flex flex-column">
              <img src="<?= e(baseUrl($photo)) ?>" alt="<?= e($barber['name']) ?>" class="ob-barber-img">
              <div class="p-4 d-flex flex-column flex-grow-1">
                <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                  <h3 class="h4 fw-bold mb-0"><?= e($barber['name']) ?></h3>
                  <span class="badge rounded-pill text-bg-light border font-tech flex-shrink-0">
                    <?= (int) $barber['experience_years'] ?> Thn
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
<section class="ob-section pt-0" id="testimoni">
  <div class="container">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-4 gap-3">
      <div>
        <span class="ob-section-label">Client Reviews</span>
        <h2 class="h1 fw-bold mb-1">Kata Klien S.O Studio</h2>
        <div class="d-flex align-items-center gap-2 small text-muted">
          <span class="so-accent-gold fw-bold font-tech">
            <i class="bi bi-star-fill me-1"></i><?= number_format((float) $ratingStats['avg_rating'], 1) ?> / 5.0
          </span>
          <span>&bull;</span>
          <span>Berdasarkan <?= (int) $ratingStats['total'] ?> ulasan pelanggan</span>
        </div>
      </div>

      <div>
        <?php if ($isCustomer): ?>
          <button type="button" class="btn btn-gold btn-sm" data-bs-toggle="modal" data-bs-target="#addTestimonialModal">
            <i class="bi bi-pencil-square me-1"></i> Tulis Testimoni
          </button>
        <?php else: ?>
          <a href="<?= e(baseUrl('auth/login.php')) ?>" class="btn btn-outline-gold btn-sm">
            <i class="bi bi-pencil-square me-1"></i> Login untuk Tulis Testimoni
          </a>
        <?php endif; ?>
      </div>
    </div>

    <div class="row g-3 g-md-4">
      <?php foreach ($testimonials as $item): ?>
        <div class="col-md-6 col-lg-4 reveal-up">
          <div class="ob-card h-100 p-4 d-flex flex-column">
            <div class="so-accent-gold mb-2">
              <?php for ($i = 0; $i < (int) $item['rating']; $i++): ?>
                <i class="bi bi-star-fill"></i>
              <?php endfor; ?>
            </div>
            <p class="text-muted fst-italic flex-grow-1 mb-3">"<?= e($item['comment']) ?>"</p>
            <div class="pt-3 border-top d-flex justify-content-between align-items-center gap-2">
              <div class="min-w-0">
                <div class="fw-bold text-white text-truncate"><?= e($item['customer_name']) ?></div>
                <div class="small text-muted text-truncate"><?= e($item['customer_role']) ?></div>
              </div>
              <i class="bi bi-quote fs-4 text-muted opacity-50 flex-shrink-0"></i>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php if ($isCustomer): ?>
<!-- Modal Tambah Testimoni Pelanggan -->
<div class="modal fade" id="addTestimonialModal" tabindex="-1" aria-labelledby="addTestimonialModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form method="POST" class="modal-content">
      <?= csrfField() ?>
      <input type="hidden" name="action" value="add_testimonial">
      <div class="modal-header">
        <h5 class="modal-title font-display fw-bold fs-4" id="addTestimonialModalLabel">Bagikan Testimoni Anda</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body">
        <div class="row g-3 mb-3">
          <div class="col-sm-6">
            <label class="form-label small fw-semibold">Nama Tampilan <span class="text-danger">*</span></label>
            <input type="text" name="customer_name" class="form-control" value="<?= e($loggedUser['name'] ?? '') ?>" required>
          </div>
          <div class="col-sm-6">
            <label class="form-label small fw-semibold">Kategori Pengalaman</label>
            <select name="customer_role" class="form-select">
              <option value="Pelanggan Barbershop">Pelanggan Barbershop</option>
              <option value="Klien Tattoo Studio">Klien Tattoo Studio</option>
              <option value="Pelanggan Barbershop &amp; Tattoo">Barbershop &amp; Tattoo</option>
              <option value="Pelanggan Setia">Pelanggan Setia</option>
            </select>
          </div>
        </div>

        <div class="mb-3">
          <label class="form-label small fw-semibold d-block">Rating Kepuasan <span class="text-danger">*</span></label>
          <div class="so-star-picker" id="homeStarPicker">
            <input type="hidden" name="rating" id="homeRatingInput" value="5">
            <?php for ($r = 1; $r <= 5; $r++): ?>
              <button type="button" class="so-star-btn active" data-value="<?= $r ?>" aria-label="<?= $r ?> Bintang">
                <i class="bi bi-star-fill"></i>
              </button>
            <?php endfor; ?>
            <span class="small text-muted ms-2 font-tech" id="homeRatingText">5/5 Bintang</span>
          </div>
        </div>

        <div class="mb-2">
          <label class="form-label small fw-semibold">Ulasan Anda <span class="text-danger">*</span></label>
          <textarea name="comment" rows="3" class="form-control" minlength="10" maxlength="500" placeholder="Ceritakan pengalaman haircut atau tattoo Anda di S.O Studio..." required></textarea>
          <div class="form-text small">Minimal 10 karakter.</div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-gold btn-sm px-4">
          <i class="bi bi-send-check me-1"></i> Kirim Testimoni
        </button>
      </div>
    </form>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const buttons = document.querySelectorAll('#homeStarPicker .so-star-btn');
  const input   = document.getElementById('homeRatingInput');
  const label   = document.getElementById('homeRatingText');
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
<?php endif; ?>

<!-- CTA Banner -->
<section class="pb-5">
  <div class="container">
    <div class="rounded-4 p-4 p-md-5 text-white d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-4"
         style="background: radial-gradient(circle at 85% 20%, rgba(215, 224, 240, 0.12), transparent 45%), linear-gradient(135deg, #0b0d12 0%, #151923 100%); border: 1px solid rgba(225, 232, 245, 0.2);">
      <div class="d-flex align-items-center gap-3 gap-md-4">
        <img src="<?= e(baseUrl('assets/images/logo-so.jpg')) ?>" alt="Logo S.O" class="d-none d-sm-block flex-shrink-0" style="height: 72px; mix-blend-mode: lighten;">
        <div>
          <span class="font-tech so-accent-gold small text-uppercase" style="letter-spacing: 0.14em;">Private Appointment</span>
          <h3 class="h2 fw-bold mb-1">Siap Untuk Potongan Presisi atau Karya Tattoo Baru?</h3>
          <p class="text-muted small mb-0">Amankan sesi Anda bersama Barber &amp; Tattoo Artist pilihan secara online dalam hitungan detik.</p>
        </div>
      </div>
      <a href="<?= e(baseUrl('user/booking.php')) ?>" class="btn btn-gold btn-lg px-4 flex-shrink-0">
        <i class="bi bi-calendar-check me-2"></i>Booking Sekarang
      </a>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>