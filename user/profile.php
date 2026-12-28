<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
requireCustomer();

$pdo = getDB();
$userId = (int) currentUser()['id'];

$stmt = $pdo->prepare('SELECT id, name, email, phone, address, password FROM users WHERE id = ? LIMIT 1');
$stmt->execute([$userId]);
$userRow = $stmt->fetch();

if (!$userRow) {
    redirect('auth/logout.php');
}

$profileErrors = [];
$passErrors    = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'update_profile') {
        $name    = trim((string) ($_POST['name'] ?? ''));
        $email   = trim((string) ($_POST['email'] ?? ''));
        $phone   = trim((string) ($_POST['phone'] ?? ''));
        $address = trim((string) ($_POST['address'] ?? ''));

        if (mb_strlen($name) < 3) {
            $profileErrors[] = 'Nama lengkap minimal 3 karakter.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $profileErrors[] = 'Format email tidak valid.';
        }
        if (!preg_match('/^[0-9+\-\s]{8,20}$/', $phone)) {
            $profileErrors[] = 'Nomor HP/WhatsApp harus 8-20 digit.';
        }

        if (empty($profileErrors)) {
            $dup = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id <> ? LIMIT 1');
            $dup->execute([$email, $userId]);
            if ($dup->fetch()) {
                $profileErrors[] = 'Email sudah digunakan oleh akun lain.';
            } else {
                $upd = $pdo->prepare('UPDATE users SET name = ?, email = ?, phone = ?, address = ? WHERE id = ?');
                $upd->execute([$name, $email, $phone, $address, $userId]);
                refreshSessionUser($userId);
                setFlash('success', 'Profil berhasil diperbarui.');
                redirect('user/profile.php');
            }
        }
    } elseif ($action === 'change_password') {
        $currentPass = (string) ($_POST['current_password'] ?? '');
        $newPass     = (string) ($_POST['new_password'] ?? '');
        $confirmPass = (string) ($_POST['confirm_password'] ?? '');

        if (!password_verify($currentPass, $userRow['password'])) {
            $passErrors[] = 'Kata sandi saat ini salah.';
        }
        if (strlen($newPass) < 6) {
            $passErrors[] = 'Kata sandi baru minimal 6 karakter.';
        }
        if ($newPass !== $confirmPass) {
            $passErrors[] = 'Konfirmasi kata sandi baru tidak cocok.';
        }

        if (empty($passErrors)) {
            $newHash = password_hash($newPass, PASSWORD_DEFAULT);
            $upd = $pdo->prepare('UPDATE users SET password = ? WHERE id = ?');
            $upd->execute([$newHash, $userId]);
            setFlash('success', 'Kata sandi berhasil diubah.');
            redirect('user/profile.php');
        }
    }
}

$pageTitle = 'Profil & Password';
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
        <div class="row g-4">
          <div class="col-lg-7">
            <div class="ob-card p-4">
              <h1 class="h4 fw-bold mb-3">Edit Profil</h1>

              <?php if (!empty($profileErrors)): ?>
                <div class="alert alert-danger border-0 small">
                  <ul class="mb-0 ps-3">
                    <?php foreach ($profileErrors as $err): ?>
                      <li><?= e($err) ?></li>
                    <?php endforeach; ?>
                  </ul>
                </div>
              <?php endif; ?>

              <form method="POST">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="update_profile">
                <div class="mb-3">
                  <label class="form-label small fw-semibold">Nama Lengkap</label>
                  <input type="text" name="name" class="form-control" value="<?= e($userRow['name']) ?>" required>
                </div>
                <div class="mb-3">
                  <label class="form-label small fw-semibold">Email</label>
                  <input type="email" name="email" class="form-control" value="<?= e($userRow['email']) ?>" required>
                </div>
                <div class="mb-3">
                  <label class="form-label small fw-semibold">No. HP / WhatsApp</label>
                  <input type="text" name="phone" class="form-control" value="<?= e($userRow['phone']) ?>" required>
                </div>
                <div class="mb-4">
                  <label class="form-label small fw-semibold">Alamat</label>
                  <textarea name="address" rows="2" class="form-control"><?= e($userRow['address'] ?? '') ?></textarea>
                </div>
                <button type="submit" class="btn btn-gold">
                  <i class="bi bi-save me-1"></i> Simpan Perubahan
                </button>
              </form>
            </div>
          </div>

          <div class="col-lg-5">
            <div class="ob-card p-4">
              <h2 class="h4 fw-bold mb-3">Ubah Password</h2>

              <?php if (!empty($passErrors)): ?>
                <div class="alert alert-danger border-0 small">
                  <ul class="mb-0 ps-3">
                    <?php foreach ($passErrors as $err): ?>
                      <li><?= e($err) ?></li>
                    <?php endforeach; ?>
                  </ul>
                </div>
              <?php endif; ?>

              <form method="POST">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="change_password">
                <div class="mb-3">
                  <label class="form-label small fw-semibold">Password Saat Ini</label>
                  <input type="password" name="current_password" class="form-control" required>
                </div>
                <div class="mb-3">
                  <label class="form-label small fw-semibold">Password Baru</label>
                  <input type="password" name="new_password" class="form-control" minlength="6" required>
                </div>
                <div class="mb-4">
                  <label class="form-label small fw-semibold">Konfirmasi Password Baru</label>
                  <input type="password" name="confirm_password" class="form-control" minlength="6" required>
                </div>
                <button type="submit" class="btn btn-outline-gold w-100">
                  <i class="bi bi-key me-1"></i> Perbarui Password
                </button>
              </form>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
