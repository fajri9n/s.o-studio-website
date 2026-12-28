<?php
declare(strict_types=1);

require_once __DIR__ . '/config/app.php';

$pdo = getDB();
$barbers = $pdo->query('SELECT * FROM barbers WHERE is_active = 1 ORDER BY is_featured DESC, id ASC')->fetchAll();

$scheduleStmt = $pdo->query('SELECT * FROM schedules WHERE is_active = 1 ORDER BY day_of_week ASC, start_time ASC');
$schedulesByBarber = [];
foreach ($scheduleStmt->fetchAll() as $sch) {
    $schedulesByBarber[(int) $sch['barber_id']][] = $sch;
}

$pageTitle = 'Barber & Tattoo Artist';
$bodyClass = 'has-mobile-cta';
$showMobileCta = true;

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<section class="ob-page-header">
  <div class="container">
    <span class="ob-section-label">Master Barbers &amp; Tattoo Artists</span>
    <h1 class="display-5 fw-bold mb-2 so-chrome-text"><?= count($barbers) === 1 ? 'Profil &amp; Jadwal Spesialis' : 'Tim Barber &amp; Tattoo Artist' ?></h1>
    <p class="mb-0">Kenali keahlian dan jadwal kerja masing-masing barber maupun tattoo artist kami sebelum reservasi.</p>
  </div>
</section>

<section class="ob-section">
  <div class="container">
    <?php if (count($barbers) === 1): ?>
      <?php
        $barber = $barbers[0];
        $photo = $barber['photo'] ?: 'assets/images/barber-1.jpg';
        $bSchedules = $schedulesByBarber[(int) $barber['id']] ?? [];
      ?>
      <div class="row justify-content-center">
        <div class="col-lg-10 reveal-up">
          <div class="ob-card overflow-hidden">
            <div class="row g-0">
              <div class="col-md-5">
                <img src="<?= e(baseUrl($photo)) ?>" alt="<?= e($barber['name']) ?>" class="ob-barber-img h-100" style="min-height: 320px;">
              </div>
              <div class="col-md-7">
                <div class="p-4 p-lg-5 d-flex flex-column h-100">
                  <div class="d-flex justify-content-between align-items-center mb-1">
                    <h2 class="h3 fw-bold mb-0"><?= e($barber['name']) ?></h2>
                    <span class="badge rounded-pill text-bg-light border font-tech">
                      <?= (int) $barber['experience_years'] ?> Tahun Pengalaman
                    </span>
                  </div>
                  <div class="small fw-semibold mb-3 so-accent-gold"><?= e($barber['specialty']) ?></div>
                  <p class="text-muted small mb-4"><?= e($barber['bio']) ?></p>

                  <div class="bg-light rounded-3 p-3 mb-4 flex-grow-1 border">
                    <div class="small fw-bold mb-2"><i class="bi bi-calendar-week me-1 so-accent-gold"></i> Jadwal Praktik Mingguan</div>
                    <?php if (empty($bSchedules)): ?>
                      <div class="small text-muted">Jadwal belum diatur.</div>
                    <?php else: ?>
                      <ul class="list-unstyled small mb-0 d-grid gap-1">
                        <?php foreach ($bSchedules as $sch): ?>
                          <li class="d-flex justify-content-between border-bottom pb-1">
                            <span class="text-muted"><?= e(namaHariByNumber((int) $sch['day_of_week'])) ?></span>
                            <span class="fw-semibold font-tech"><?= e(substr($sch['start_time'], 0, 5)) ?> - <?= e(substr($sch['end_time'], 0, 5)) ?> WIB</span>
                          </li>
                        <?php endforeach; ?>
                      </ul>
                    <?php endif; ?>
                  </div>

                  <a href="<?= e(baseUrl('user/booking.php?barber_id=' . (int) $barber['id'])) ?>" class="btn btn-gold w-100">
                    <i class="bi bi-calendar-check me-1"></i> Booking dengan <?= e(explode(' ', $barber['name'])[0]) ?>
                  </a>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    <?php else: ?>
      <div class="row g-4">
        <?php foreach ($barbers as $barber): ?>
          <?php
            $photo = $barber['photo'] ?: 'assets/images/barber-1.jpg';
            $bSchedules = $schedulesByBarber[(int) $barber['id']] ?? [];
          ?>
          <div class="col-lg-4 col-md-6 reveal-up">
            <div class="ob-card ob-card-hover h-100 d-flex flex-column">
              <img src="<?= e(baseUrl($photo)) ?>" alt="<?= e($barber['name']) ?>" class="ob-barber-img">
              <div class="p-4 d-flex flex-column flex-grow-1">
                <div class="d-flex justify-content-between align-items-center mb-1">
                  <h2 class="h4 fw-bold mb-0"><?= e($barber['name']) ?></h2>
                  <span class="badge rounded-pill text-bg-light border font-tech">
                    <?= (int) $barber['experience_years'] ?> Tahun
                  </span>
                </div>
                <div class="small fw-semibold mb-2 so-accent-gold"><?= e($barber['specialty']) ?></div>
                <p class="text-muted small mb-3"><?= e($barber['bio']) ?></p>

                <div class="bg-light rounded-3 p-3 mb-3 flex-grow-1 border">
                  <div class="small fw-bold mb-2"><i class="bi bi-calendar-week me-1 so-accent-gold"></i> Jadwal Kerja</div>
                  <?php if (empty($bSchedules)): ?>
                    <div class="small text-muted">Jadwal belum diatur.</div>
                  <?php else: ?>
                    <ul class="list-unstyled small mb-0 d-grid gap-1">
                      <?php foreach ($bSchedules as $sch): ?>
                        <li class="d-flex justify-content-between">
                          <span class="text-muted"><?= e(namaHariByNumber((int) $sch['day_of_week'])) ?></span>
                          <span class="fw-semibold font-tech"><?= e(substr($sch['start_time'], 0, 5)) ?> - <?= e(substr($sch['end_time'], 0, 5)) ?></span>
                        </li>
                      <?php endforeach; ?>
                    </ul>
                  <?php endif; ?>
                </div>

                <a href="<?= e(baseUrl('user/booking.php?barber_id=' . (int) $barber['id'])) ?>" class="btn btn-gold w-100">
                  <i class="bi bi-calendar-check me-1"></i> Booking dengan <?= e(explode(' ', $barber['name'])[0]) ?>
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