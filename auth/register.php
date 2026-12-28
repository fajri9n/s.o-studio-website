<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';

if (isLoggedIn()) {
    redirect(isAdminRole() ? 'admin/index.php' : 'user/dashboard.php');
}

$errors = [];
$old = [
    'name'    => '',
    'email'   => '',
    'phone'   => '',
    'address' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $old['name']    = trim((string) ($_POST['name'] ?? ''));
    $old['email']   = strtolower(trim((string) ($_POST['email'] ?? '')));
    $old['phone']   = trim((string) ($_POST['phone'] ?? ''));
    $old['address'] = trim((string) ($_POST['address'] ?? ''));
    $password       = (string) ($_POST['password'] ?? '');
    $confirm        = (string) ($_POST['password_confirm'] ?? '');

    if (mb_strlen($old['name']) < 3) {
        $errors[] = 'Nama lengkap minimal 3 karakter.';
    }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Format email tidak valid.';
    }
    if (!preg_match('/^[0-9+\-\s]{8,20}$/', $old['phone'])) {
        $errors[] = 'Nomor WhatsApp/HP harus 8-20 digit angka.';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Kata sandi minimal 6 karakter.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Konfirmasi kata sandi tidak cocok.';
    }

    if (empty($errors)) {
        $pdo = getDB();
        $check = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $check->execute([$old['email']]);
        if ($check->fetch()) {
            $errors[] = 'Email sudah terdaftar. Silakan gunakan email lain atau login.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare('INSERT INTO users (name, email, phone, password, role, address, email_verified_at, is_active) VALUES (?, ?, ?, ?, ?, ?, NOW(), 1)');
            $stmt->execute([$old['name'], $old['email'], $old['phone'], $hash, 'customer', $old['address']]);

            setFlash('success', 'Registrasi berhasil! Silakan login menggunakan akun baru Anda.');
            redirect('auth/login.php');
        }
    }
}

$pageTitle = 'Daftar Pelanggan';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<section class="ob-section">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-md-8 col-lg-6">
        <div class="ob-card p-4 p-md-5">
          <div class="text-center mb-4">
            <img src="<?= e(baseUrl('assets/images/logo-so.jpg')) ?>" alt="Logo S.O" class="mb-3" style="height: 64px; mix-blend-mode: lighten;">
            <h2 class="h3 fw-bold mb-1">Buat Akun Pelanggan</h2>
            <p class="text-muted small mb-0">Daftar gratis untuk memesan jadwal Barber &amp; Tattoo Artist pilihan Anda tanpa antre.</p>
          </div>

          <?php if (!empty($errors)): ?>
            <div class="alert alert-danger border-0 small">
              <ul class="mb-0 ps-3">
                <?php foreach ($errors as $err): ?>
                  <li><?= e($err) ?></li>
                <?php endforeach; ?>
              </ul>
            </div>
          <?php endif; ?>

          <form method="POST" novalidate>
            <?= csrfField() ?>
            <div class="mb-3">
              <label for="name" class="form-label fw-semibold small">Nama Lengkap <span class="text-danger">*</span></label>
              <input type="text" class="form-control" id="name" name="name" value="<?= e($old['name']) ?>" placeholder="Contoh: Budi Santoso" required>
            </div>
            <div class="row g-3 mb-3">
              <div class="col-md-6">
                <label for="email" class="form-label fw-semibold small">Email <span class="text-danger">*</span></label>
                <input type="email" class="form-control" id="email" name="email" value="<?= e($old['email']) ?>" placeholder="nama@email.com" required>
              </div>
              <div class="col-md-6">
                <label for="phone" class="form-label fw-semibold small">No. HP / WhatsApp <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="phone" name="phone" value="<?= e($old['phone']) ?>" placeholder="0812xxxxxxxx" required>
              </div>
            </div>
            <div class="mb-3">
              <label for="address" class="form-label fw-semibold small">Alamat (Opsional)</label>
              <textarea class="form-control" id="address" name="address" rows="2" placeholder="Alamat singkat Anda"><?= e($old['address']) ?></textarea>
            </div>
            <div class="row g-3 mb-4">
              <div class="col-md-6">
                <label for="password" class="form-label fw-semibold small">Kata Sandi <span class="text-danger">*</span></label>
                <input type="password" class="form-control" id="password" name="password" placeholder="Minimal 6 karakter" required>
              </div>
              <div class="col-md-6">
                <label for="password_confirm" class="form-label fw-semibold small">Ulangi Kata Sandi <span class="text-danger">*</span></label>
                <input type="password" class="form-control" id="password_confirm" name="password_confirm" placeholder="Ulangi kata sandi" required>
              </div>
            </div>

            <button type="submit" class="btn btn-gold w-100 py-2 mb-3">
              <i class="bi bi-check-circle me-1"></i> Daftar Sekarang
            </button>
          </form>

          <div class="text-center small text-muted pt-3 border-top">
            Sudah punya akun?
            <a href="<?= e(baseUrl('auth/login.php')) ?>" class="fw-semibold so-accent-gold">Masuk di sini</a>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>