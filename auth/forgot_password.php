<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';

if (isLoggedIn()) {
    redirect(isAdminRole() ? 'admin/index.php' : 'user/dashboard.php');
}

$pdo    = getDB();
$errors = [];
$email  = '';
$phone  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $email       = strtolower(trim((string) ($_POST['email'] ?? '')));
    $phone       = trim((string) ($_POST['phone'] ?? ''));
    $newPassword = (string) ($_POST['new_password'] ?? '');
    $confirmPass = (string) ($_POST['confirm_password'] ?? '');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Masukkan alamat email yang valid.';
    }
    if (preg_replace('/\D/', '', $phone) === '') {
        $errors[] = 'Masukkan nomor HP / WhatsApp yang terdaftar.';
    }
    if (strlen($newPassword) < 6) {
        $errors[] = 'Kata sandi baru minimal 6 karakter.';
    }
    if ($newPassword !== $confirmPass) {
        $errors[] = 'Konfirmasi kata sandi baru tidak cocok.';
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare('SELECT id, phone, is_active FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        $inputDigits = preg_replace('/\D/', '', $phone);
        $dbDigits    = $user ? preg_replace('/\D/', '', (string) $user['phone']) : '';

        if (!$user || $inputDigits !== $dbDigits) {
            $errors[] = 'Email atau nomor HP / WhatsApp tidak cocok dengan data akun terdaftar.';
        } elseif ((int) $user['is_active'] !== 1) {
            $errors[] = 'Akun Anda sedang dinonaktifkan. Silakan hubungi studio.';
        } else {
            $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
            $pdo->prepare('UPDATE users SET password = ? WHERE id = ?')->execute([$newHash, $user['id']]);
            setFlash('success', 'Password berhasil diperbarui! Silakan login menggunakan kata sandi baru Anda.');
            redirect('auth/login.php');
        }
    }
}

$pageTitle = 'Lupa Password';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<section class="ob-section">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-md-7 col-lg-5">
        <div class="ob-card p-4 p-md-5">
          <div class="text-center mb-4">
            <img src="<?= e(baseUrl('assets/images/logo-so.jpg')) ?>" alt="Logo S.O" class="mb-3" style="height: 64px; mix-blend-mode: lighten;">
            <span class="ob-section-label d-block">Pemulihan Akun</span>
            <h2 class="h3 fw-bold mb-1">Lupa Password</h2>
            <p class="text-muted small mb-0">Masukkan email dan nomor HP/WhatsApp terdaftar Anda untuk mengatur ulang password.</p>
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
              <label for="email" class="form-label fw-semibold small">Email Terdaftar <span class="text-danger">*</span></label>
              <input type="email" class="form-control" id="email" name="email" value="<?= e($email) ?>" placeholder="nama@email.com" required autofocus>
            </div>
            <div class="mb-3">
              <label for="phone" class="form-label fw-semibold small">No. HP / WhatsApp Terdaftar <span class="text-danger">*</span></label>
              <input type="text" class="form-control" id="phone" name="phone" value="<?= e($phone) ?>" placeholder="0812xxxxxxxx" required>
            </div>
            <div class="mb-3">
              <label for="new_password" class="form-label fw-semibold small">Password Baru <span class="text-danger">*</span></label>
              <input type="password" class="form-control" id="new_password" name="new_password" minlength="6" placeholder="Minimal 6 karakter" required>
            </div>
            <div class="mb-4">
              <label for="confirm_password" class="form-label fw-semibold small">Konfirmasi Password Baru <span class="text-danger">*</span></label>
              <input type="password" class="form-control" id="confirm_password" name="confirm_password" minlength="6" placeholder="Ulangi password baru" required>
            </div>

            <button type="submit" class="btn btn-gold w-100 py-2">
              <i class="bi bi-key me-1"></i> Reset Password Sekarang
            </button>
          </form>

          <div class="text-center small text-muted pt-3 mt-3 border-top">
            Ingat kata sandi Anda?
            <a href="<?= e(baseUrl('auth/login.php')) ?>" class="fw-semibold so-accent-gold">Kembali ke Login</a>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>