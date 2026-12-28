<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/booking_helper.php';
requireCustomer();

$pdo = getDB();
$userId = (int) currentUser()['id'];

$services = $pdo->query('SELECT * FROM services WHERE is_active = 1 ORDER BY is_featured DESC, price ASC')->fetchAll();
$barbers  = $pdo->query('SELECT * FROM barbers WHERE is_active = 1 ORDER BY is_featured DESC, id ASC')->fetchAll();

$selectedServiceId = (int) ($_POST['service_id'] ?? $_GET['service_id'] ?? ($services[0]['id'] ?? 0));
$selectedBarberId  = (int) ($_POST['barber_id'] ?? $_GET['barber_id'] ?? ($barbers[0]['id'] ?? 0));
$selectedDate      = trim((string) ($_POST['booking_date'] ?? date('Y-m-d')));
$selectedTime      = trim((string) ($_POST['start_time'] ?? ''));
$selectedMethod    = trim((string) ($_POST['payment_method'] ?? 'Tunai'));
$notes             = trim((string) ($_POST['notes'] ?? ''));
$errorMessage      = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $result = createBookingTransaction(
        $pdo,
        $userId,
        $selectedBarberId,
        $selectedServiceId,
        $selectedDate,
        $selectedTime,
        $selectedMethod,
        $notes
    );

    if ($result['success']) {
        if ($selectedMethod === 'Transfer Bank' || $selectedMethod === 'QRIS') {
            setFlash('success', 'Booking ' . $result['booking_code'] . ' berhasil dibuat! Silakan selesaikan pembayaran dan unggah bukti pembayaran.');
            redirect('user/payment.php?booking_id=' . $result['booking_id']);
        }
        setFlash('success', 'Booking ' . $result['booking_code'] . ' berhasil dikirim dan berstatus MENUNGGU konfirmasi admin.');
        redirect('user/bookings.php');
    } else {
        $errorMessage = $result['error'];
    }
}

$pageTitle = 'Booking Online';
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
        <div class="ob-card p-3 p-sm-4 p-md-5">
          <div class="mb-4">
            <span class="ob-section-label">Reservasi Online</span>
            <h1 class="h3 fw-bold mb-1">Buat Booking Baru</h1>
            <p class="text-muted small mb-0">Pilih layanan Barbershop atau Tattoo, spesialis (Barber / Tattoo Artist), tanggal, serta jam yang masih tersedia.</p>
          </div>

          <?php if ($errorMessage !== ''): ?>
            <div class="alert alert-danger border-0"><?= e($errorMessage) ?></div>
          <?php endif; ?>

          <?php if (empty($services) || empty($barbers)): ?>
            <div class="alert alert-warning border-0">Layanan atau barber belum tersedia saat ini. Silakan hubungi admin.</div>
          <?php else: ?>
            <form method="POST" id="bookingForm">
              <?= csrfField() ?>

              <!-- 1. Layanan -->
              <div class="mb-4">
                <label for="service_id" class="form-label fw-bold">1. Pilih Layanan <span class="text-danger">*</span></label>
                <select name="service_id" id="service_id" class="form-select" required>
                  <?php foreach ($services as $svc): ?>
                    <option
                      value="<?= (int) $svc['id'] ?>"
                      data-price="<?= e((string) $svc['price']) ?>"
                      data-duration="<?= (int) $svc['duration_minutes'] ?>"
                      <?= $selectedServiceId === (int) $svc['id'] ? 'selected' : '' ?>>
                      <?= e($svc['name']) ?> &mdash; <?= formatRupiah($svc['price']) ?> (<?= (int) $svc['duration_minutes'] ?> menit)
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>

              <!-- 2. Barber / Tattoo Artist -->
              <div class="mb-4">
                <label class="form-label fw-bold d-block">
                  <?= count($barbers) === 1 ? '2. Spesialis yang Bertugas' : '2. Pilih Barber / Tattoo Artist' ?> <span class="text-danger">*</span>
                </label>
                <div class="row g-3">
                  <?php foreach ($barbers as $b): ?>
                    <?php $photo = $b['photo'] ?: 'assets/images/barber-1.jpg'; ?>
                    <div class="<?= count($barbers) === 1 ? 'col-12 col-md-7' : 'col-12 col-md-6 col-xl-4' ?>">
                      <label class="ob-card p-3 d-flex align-items-center gap-3 h-100 w-100 cursor-pointer barber-choice" style="cursor:pointer;">
                        <input
                          type="radio"
                          name="barber_id"
                          value="<?= (int) $b['id'] ?>"
                          class="form-check-input mt-0 flex-shrink-0 barber-radio"
                          <?= ($selectedBarberId === (int) $b['id'] || count($barbers) === 1) ? 'checked' : '' ?>
                          required>
                        <img src="<?= e(baseUrl($photo)) ?>" alt="<?= e($b['name']) ?>" class="rounded-circle object-fit-cover flex-shrink-0" width="52" height="52">
                        <div class="min-w-0 flex-grow-1">
                          <div class="fw-bold small text-truncate"><?= e($b['name']) ?></div>
                          <div class="text-muted text-truncate" style="font-size: 0.78rem;"><?= e($b['specialty']) ?></div>
                        </div>
                      </label>
                    </div>
                  <?php endforeach; ?>
                </div>
              </div>

              <!-- 3. Tanggal & 4. Jam -->
              <div class="row g-4 mb-4">
                <div class="col-md-5">
                  <label for="booking_date" class="form-label fw-bold">3. Pilih Tanggal <span class="text-danger">*</span></label>
                  <input
                    type="date"
                    id="booking_date"
                    name="booking_date"
                    class="form-control"
                    min="<?= e(date('Y-m-d')) ?>"
                    max="<?= e(date('Y-m-d', strtotime('+60 days'))) ?>"
                    value="<?= e($selectedDate) ?>"
                    required>
                  <div class="form-text small">Maksimal pemesanan 60 hari ke depan.</div>
                </div>

                <div class="col-md-7">
                  <label class="form-label fw-bold d-flex justify-content-between align-items-center">
                    <span>4. Pilih Jam Tersedia <span class="text-danger">*</span></span>
                    <span class="small fw-normal text-muted" id="slotStatusText">Memuat jadwal...</span>
                  </label>
                  <input type="hidden" name="start_time" id="start_time_input" value="<?= e($selectedTime) ?>" required>
                  <div id="slotsContainer" class="slot-grid"></div>
                  <div id="slotsEmptyMsg" class="alert alert-light border small text-muted mb-0 d-none"></div>
                </div>
              </div>

              <!-- 5. Metode Pembayaran -->
              <div class="mb-4">
                <label class="form-label fw-bold d-block">5. Metode Pembayaran <span class="text-danger">*</span></label>
                <div class="row g-3">
                  <div class="col-md-4">
                    <label class="ob-card p-3 d-block h-100" style="cursor:pointer;">
                      <div class="form-check">
                        <input class="form-check-input" type="radio" name="payment_method" value="Tunai" id="payTunai" <?= $selectedMethod === 'Tunai' ? 'checked' : '' ?>>
                        <label class="form-check-label fw-bold" for="payTunai">
                          <i class="bi bi-cash-coin text-warning me-1"></i> Tunai di Tempat
                        </label>
                      </div>
                      <div class="small text-muted mt-1 ps-4">Bayar langsung di kasir setelah layanan selesai.</div>
                    </label>
                  </div>
                  <div class="col-md-4">
                    <label class="ob-card p-3 d-block h-100" style="cursor:pointer;">
                      <div class="form-check">
                        <input class="form-check-input" type="radio" name="payment_method" value="Transfer Bank" id="payTransfer" <?= $selectedMethod === 'Transfer Bank' ? 'checked' : '' ?>>
                        <label class="form-check-label fw-bold" for="payTransfer">
                          <i class="bi bi-bank text-warning me-1"></i> Transfer Bank
                        </label>
                      </div>
                      <div class="small text-muted mt-1 ps-4">Transfer ke rekening studio &amp; unggah bukti bayar.</div>
                    </label>
                  </div>
                  <div class="col-md-4">
                    <label class="ob-card p-3 d-block h-100" style="cursor:pointer;">
                      <div class="form-check">
                        <input class="form-check-input" type="radio" name="payment_method" value="QRIS" id="payQris" <?= $selectedMethod === 'QRIS' ? 'checked' : '' ?>>
                        <label class="form-check-label fw-bold" for="payQris">
                          <i class="bi bi-qr-code-scan text-warning me-1"></i> QRIS
                        </label>
                      </div>
                      <div class="small text-muted mt-1 ps-4">Scan kode QRIS studio &amp; unggah bukti bayar.</div>
                    </label>
                  </div>
                </div>
              </div>

              <!-- 6. Catatan -->
              <div class="mb-4">
                <label for="notes" class="form-label fw-bold">6. Catatan Tambahan (Opsional)</label>
                <textarea name="notes" id="notes" rows="2" class="form-control" placeholder="Contoh: Model low fade / untuk tattoo: posisi lengan dalam ukuran 10 cm"><?= e($notes) ?></textarea>
              </div>

              <!-- Ringkasan Harga -->
              <div class="bg-light rounded-3 p-3 mb-4 d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 border">
                <div>
                  <div class="small text-muted">Total Estimasi Pembayaran</div>
                  <div class="h4 so-price mb-0" id="summaryPrice">-</div>
                </div>
                <div class="small text-muted" id="summaryDuration">Durasi: - menit</div>
              </div>

              <button type="submit" class="btn btn-gold btn-lg w-100" id="submitBookingBtn">
                <i class="bi bi-check2-circle me-2"></i>Kirim Permintaan Booking
              </button>
            </form>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const serviceSelect = document.getElementById('service_id');
  const dateInput     = document.getElementById('booking_date');
  const barberRadios  = document.querySelectorAll('.barber-radio');
  const slotsWrap     = document.getElementById('slotsContainer');
  const emptyMsg      = document.getElementById('slotsEmptyMsg');
  const statusText    = document.getElementById('slotStatusText');
  const timeInput     = document.getElementById('start_time_input');
  const summaryPrice  = document.getElementById('summaryPrice');
  const summaryDur    = document.getElementById('summaryDuration');
  const form          = document.getElementById('bookingForm');

  if (!serviceSelect || !dateInput) return;

  function formatIDR(val) {
    return 'Rp ' + Number(val).toLocaleString('id-ID');
  }

  function updateSummary() {
    const opt = serviceSelect.options[serviceSelect.selectedIndex];
    if (!opt) return;
    summaryPrice.textContent = formatIDR(opt.dataset.price || 0);
    summaryDur.textContent   = 'Durasi layanan: ' + (opt.dataset.duration || 0) + ' menit';
  }

  function getSelectedBarberId() {
    const checked = document.querySelector('.barber-radio:checked');
    return checked ? checked.value : '';
  }

  async function loadSlots() {
    const serviceId = serviceSelect.value;
    const barberId  = getSelectedBarberId();
    const dateVal   = dateInput.value;

    timeInput.value = '';
    slotsWrap.innerHTML = '';
    emptyMsg.classList.add('d-none');

    if (!serviceId || !barberId || !dateVal) {
      statusText.textContent = 'Lengkapi pilihan';
      return;
    }

    statusText.textContent = 'Memuat jadwal...';

    try {
      const url = '<?= e(baseUrl('user/ajax_slots.php')) ?>?service_id=' + encodeURIComponent(serviceId)
                + '&barber_id=' + encodeURIComponent(barberId)
                + '&date=' + encodeURIComponent(dateVal);
      const res = await fetch(url);
      const data = await res.json();

      if (!data.ok || !data.slots || data.slots.length === 0) {
        statusText.textContent = 'Tidak tersedia';
        emptyMsg.textContent = data.message || 'Tidak ada slot tersedia untuk tanggal ini.';
        emptyMsg.classList.remove('d-none');
        return;
      }

      let availCount = 0;
      data.slots.forEach(function (slot) {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'slot-btn';
        btn.textContent = slot.time;

        if (!slot.available) {
          btn.disabled = true;
          btn.title = slot.reason || 'Tidak tersedia';
        } else {
          availCount++;
          btn.addEventListener('click', function () {
            slotsWrap.querySelectorAll('.slot-btn').forEach(function (b) { b.classList.remove('active'); });
            btn.classList.add('active');
            timeInput.value = slot.time;
          });
        }
        slotsWrap.appendChild(btn);
      });

      statusText.textContent = availCount + ' slot tersedia';
      if (availCount === 0) {
        emptyMsg.textContent = 'Semua jadwal pada tanggal ini sudah penuh atau sudah lewat.';
        emptyMsg.classList.remove('d-none');
      }
    } catch (err) {
      statusText.textContent = 'Gagal memuat';
      emptyMsg.textContent = 'Gagal memuat slot jadwal. Silakan muat ulang halaman.';
      emptyMsg.classList.remove('d-none');
    }
  }

  serviceSelect.addEventListener('change', function () {
    updateSummary();
    loadSlots();
  });
  dateInput.addEventListener('change', loadSlots);
  barberRadios.forEach(function (r) {
    r.addEventListener('change', loadSlots);
  });

  form.addEventListener('submit', function (e) {
    if (!timeInput.value) {
      e.preventDefault();
      alert('Silakan pilih jam booking yang tersedia terlebih dahulu.');
    }
  });

  updateSummary();
  loadSlots();
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
