<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';

if (isLoggedIn()) {
    redirect(isAdminRole() ? 'admin/index.php' : 'user/dashboard.php');
}

$errors = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $email    = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Masukkan alamat email yang valid.';
    }
    if ($password === '') {
        $errors[] = 'Kata sandi wajib diisi.';
    }

    if (empty($errors)) {
        $stmt = getDB()->prepare('SELECT id, name, email, phone, password, role, address, is_active FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password'])) {
            $errors[] = 'Email atau kata sandi salah.';
        } elseif ((int) $user['is_active'] !== 1) {
            $errors[] = 'Akun Anda sedang dinonaktifkan. Silakan hubungi admin barbershop.';
        } else {
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id'      => (int) $user['id'],
                'name'    => $user['name'],
                'email'   => $user['email'],
                'phone'   => $user['phone'],
                'role'    => $user['role'],
                'address' => $user['address'] ?? '',
            ];

            setFlash('success', 'Selamat datang kembali, ' . $user['name'] . '!');
            if (isAdminRole($user['role'])) {
                redirect('admin/index.php');
            }
            redirect('user/dashboard.php');
        }
    }
}

$pageTitle = 'Login';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<section class="ob-section">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-md-7 col-lg-5">
        <div class="ob-card p-4 p-md-5">
          <div class="text-center mb-4">
            <img src="<?= e(baseUrl('assets/images/logo-so.jpg')) ?>" alt="Logo S.O" class="mb-3" style="height: 68px; mix-blend-mode: lighten;">
            <h2 class="h3 fw-bold mb-1">Masuk ke S.O Studio</h2>
            <p class="text-muted small mb-0">Masuk sebagai pelanggan untuk booking Barber &amp; Tattoo Artist, atau admin untuk mengelola studio.</p>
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
              <label for="email" class="form-label fw-semibold small">Email</label>
              <input type="email" class="form-control" id="email" name="email" value="<?= e($email) ?>" placeholder="nama@email.com" required autofocus>
            </div>
            <div class="mb-4">
              <div class="d-flex justify-content-between align-items-center mb-1">
                <label for="password" class="form-label fw-semibold small mb-0">Kata Sandi</label>
                <a href="<?= e(baseUrl('auth/forgot_password.php')) ?>" class="small fw-semibold so-accent-gold">Lupa Password?</a>
              </div>
              <input type="password" class="form-control" id="password" name="password" placeholder="Masukkan kata sandi" required>
            </div>
            <button type="submit" class="btn btn-gold w-100 py-2 mb-3">
              <i class="bi bi-box-arrow-in-right me-1"></i> Masuk Sekarang
            </button>
          </form>

          <div class="text-center small text-muted pt-3 border-top">
            Belum punya akun pelanggan?
            <a href="<?= e(baseUrl('auth/register.php')) ?>" class="fw-semibold so-accent-gold">Daftar di sini</a>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
