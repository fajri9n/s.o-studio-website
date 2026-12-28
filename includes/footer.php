<?php
declare(strict_types=1);

$shopName     = setting('shop_name', 'S.O Barbershop & Tattoo');
$shopSlogan   = setting('shop_slogan', 'Precision Cuts. Eternal Ink.');
$address      = setting('address', 'Jl. Kemang Raya No. 88, Jakarta Selatan');
$whatsapp     = setting('whatsapp', '6281234567890');
$instagram    = setting('instagram', '@s.o.barbertattoo');
$tiktok       = setting('tiktok', '@s.o.barbertattoo');
$openingHours = setting('opening_hours', 'Senin - Minggu: 10.00 - 22.00 WIB');
$showMobileCta = $showMobileCta ?? false;
?>
<footer class="ob-footer pt-5 pb-4 mt-5">
  <div class="container">
    <div class="row g-4">
      <div class="col-lg-4">
        <div class="d-flex align-items-center gap-3 mb-3">
          <img src="<?= e(baseUrl('assets/images/logo-so.jpg')) ?>" alt="Logo <?= e($shopName) ?>" style="height: 52px; mix-blend-mode: lighten;">
          <div>
            <h5 class="mb-0 font-display fw-bold"><?= e($shopName) ?></h5>
            <div class="font-tech so-accent-gold" style="font-size: 0.72rem; letter-spacing: 0.14em; text-transform: uppercase;">
              <?= e($shopSlogan) ?>
            </div>
          </div>
        </div>
        <p class="small text-muted mb-3"><?= e(setting('shop_short_desc', 'Studio grooming dan tattoo modern dengan standar sterilisasi medis dan pelayanan privat.')) ?></p>
        <div class="d-flex flex-wrap gap-2">
          <a href="https://wa.me/<?= e(preg_replace('/[^0-9]/', '', $whatsapp)) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-gold">
            <i class="bi bi-whatsapp me-1"></i> WhatsApp
          </a>
          <a href="https://instagram.com/<?= e(ltrim($instagram, '@')) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-gold">
            <i class="bi bi-instagram me-1"></i> <?= e($instagram) ?>
          </a>
          <?php if ($tiktok !== ''): ?>
          <a href="https://www.tiktok.com/@<?= e(ltrim($tiktok, '@')) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-gold">
            <i class="bi bi-tiktok me-1"></i> <?= e($tiktok) ?>
          </a>
          <?php endif; ?>
        </div>
      </div>

      <div class="col-6 col-lg-2">
        <h6 class="font-tech text-uppercase small fw-bold mb-3" style="letter-spacing: 0.12em;">Navigasi</h6>
        <ul class="list-unstyled small d-grid gap-2">
          <li><a href="<?= e(baseUrl('index.php')) ?>">Beranda</a></li>
          <li><a href="<?= e(baseUrl('about.php')) ?>">Tentang Kami</a></li>
          <li><a href="<?= e(baseUrl('services.php')) ?>">Layanan</a></li>
          <li><a href="<?= e(baseUrl('barbers.php')) ?>">Barber &amp; Artist</a></li>
          <li><a href="<?= e(baseUrl('gallery.php')) ?>">Galeri</a></li>
          <li><a href="<?= e(baseUrl('contact.php')) ?>">Kontak</a></li>
        </ul>
      </div>

      <div class="col-6 col-lg-3">
        <h6 class="font-tech text-uppercase small fw-bold mb-3" style="letter-spacing: 0.12em;">Reservasi &amp; Akun</h6>
        <ul class="list-unstyled small d-grid gap-2">
          <li><a href="<?= e(baseUrl('user/booking.php')) ?>">Booking Online</a></li>
          <li><a href="<?= e(baseUrl('user/bookings.php')) ?>">Riwayat Booking</a></li>
          <li><a href="<?= e(baseUrl('auth/login.php')) ?>">Login Pelanggan</a></li>
          <li><a href="<?= e(baseUrl('auth/register.php')) ?>">Daftar Akun Baru</a></li>
        </ul>
      </div>

      <div class="col-lg-3">
        <h6 class="font-tech text-uppercase small fw-bold mb-3" style="letter-spacing: 0.12em;">Studio Atelier</h6>
        <ul class="list-unstyled small d-grid gap-2 text-muted">
          <li class="d-flex gap-2"><i class="bi bi-geo-alt so-accent-gold mt-1"></i><span><?= e($address) ?></span></li>
          <li class="d-flex gap-2"><i class="bi bi-clock so-accent-gold mt-1"></i><span><?= e($openingHours) ?></span></li>
          <li class="d-flex gap-2"><i class="bi bi-whatsapp so-accent-gold mt-1"></i><span>+<?= e(preg_replace('/[^0-9]/', '', $whatsapp)) ?></span></li>
        </ul>
      </div>
    </div>

    <hr class="border-secondary border-opacity-25 my-4">
    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center small text-muted gap-2">
      <span>&copy; <?= date('Y') ?> <?= e($shopName) ?>. All Rights Reserved.</span>
      <span class="font-tech" style="font-size: 0.78rem; letter-spacing: 0.08em;">BARBERSHOP &amp; TATTOO RESERVATION SYSTEM</span>
    </div>
  </div>
</footer>

<?php if ($showMobileCta): ?>
<div class="ob-mobile-cta d-md-none">
  <div class="d-flex align-items-center justify-content-between gap-2">
    <div class="text-white small">
      <div class="fw-semibold">S.O Studio Reservation</div>
      <div class="text-muted" style="font-size: 0.74rem;">Pilih Barber atau Tattoo Artist favorit Anda</div>
    </div>
    <a href="<?= e(baseUrl('user/booking.php')) ?>" class="btn btn-gold btn-sm px-3 flex-shrink-0">
      <i class="bi bi-calendar-check me-1"></i> Booking
    </a>
  </div>
</div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(baseUrl('assets/js/main.js')) ?>"></script>
</body>
</html>