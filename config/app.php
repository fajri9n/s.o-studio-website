<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Jakarta');

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    session_start();
}

require_once __DIR__ . '/database.php';

/**
 * Menghitung base URL aplikasi secara otomatis agar berjalan di subfolder XAMPP mana pun.
 */
function baseUrl(string $path = ''): string
{
    static $base = null;

    if ($base === null) {
        $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
        $scriptFile = str_replace('\\', '/', realpath($_SERVER['SCRIPT_FILENAME'] ?? '') ?: '');
        $appRoot    = str_replace('\\', '/', realpath(__DIR__ . '/..') ?: '');

        if ($appRoot !== '' && $scriptFile !== '' && stripos($scriptFile, $appRoot) === 0) {
            $relScript = substr($scriptFile, strlen($appRoot));
            if ($relScript !== '' && strlen($scriptName) >= strlen($relScript)
                && strcasecmp(substr($scriptName, -strlen($relScript)), $relScript) === 0) {
                $base = rtrim(substr($scriptName, 0, strlen($scriptName) - strlen($relScript)), '/');
            }
        }

        if ($base === null) {
            $docRoot = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '');
            if ($docRoot !== '' && $appRoot !== '' && stripos($appRoot, $docRoot) === 0) {
                $relative = trim(substr($appRoot, strlen($docRoot)), '/');
                $base = $relative === '' ? '' : '/' . $relative;
            } else {
                $base = '';
            }
        }
    }

    $cleanPath = ltrim($path, '/');
    return $cleanPath === '' ? ($base === '' ? '/' : $base . '/') : $base . '/' . $cleanPath;
}

function redirect(string $path): never
{
    header('Location: ' . baseUrl($path));
    exit;
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function formatRupiah(float|int|string $amount): string
{
    return 'Rp ' . number_format((float) $amount, 0, ',', '.');
}

function formatTanggalIndo(string $date): string
{
    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    $ts = strtotime($date);
    if ($ts === false) {
        return $date;
    }
    $hari = [
        'Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa',
        'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu'
    ];
    $namaHari = $hari[date('l', $ts)] ?? '';
    return $namaHari . ', ' . date('d', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts);
}

function namaHariByNumber(int $dayNumber): string
{
    $days = [
        1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis',
        5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'
    ];
    return $days[$dayNumber] ?? '-';
}

function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

function verifyCsrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403);
        setFlash('danger', 'Sesi keamanan tidak valid (CSRF token kedaluwarsa). Silakan ulangi kembali.');
        $referer = $_SERVER['HTTP_REFERER'] ?? '';
        if ($referer !== '') {
            header('Location: ' . $referer);
        } else {
            header('Location: ' . baseUrl('index.php'));
        }
        exit;
    }
}

function isLoggedIn(): bool
{
    return isset($_SESSION['user']['id'], $_SESSION['user']['role']);
}

function currentUser(): ?array
{
    return $_SESSION['user'] ?? null;
}

function refreshSessionUser(int $userId): void
{
    $stmt = getDB()->prepare('SELECT id, name, email, phone, role, address, is_active FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    if ($user && (int) $user['is_active'] === 1) {
        $_SESSION['user'] = [
            'id'      => (int) $user['id'],
            'name'    => $user['name'],
            'email'   => $user['email'],
            'phone'   => $user['phone'],
            'role'    => $user['role'],
            'address' => $user['address'] ?? '',
        ];
    }
}

function requireLogin(): void
{
    if (!isLoggedIn()) {
        setFlash('warning', 'Silakan login terlebih dahulu untuk mengakses halaman tersebut.');
        redirect('auth/login.php');
    }
    $stmt = getDB()->prepare('SELECT is_active, role FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$_SESSION['user']['id']]);
    $row = $stmt->fetch();
    if (!$row || (int) $row['is_active'] !== 1) {
        unset($_SESSION['user']);
        setFlash('danger', 'Akun Anda tidak aktif atau tidak ditemukan.');
        redirect('auth/login.php');
    }
}

function isAdminRole(?string $role = null): bool
{
    $r = $role ?? ($_SESSION['user']['role'] ?? '');
    return in_array($r, ['admin', 'super_admin'], true);
}

function isSuperAdmin(): bool
{
    return ($_SESSION['user']['role'] ?? '') === 'super_admin';
}

function roleLabel(string $role): string
{
    return match ($role) {
        'super_admin' => 'Super Admin',
        'admin'       => 'Admin',
        'customer'    => 'Pelanggan',
        default       => ucfirst($role),
    };
}

function requireAdmin(): void
{
    requireLogin();
    if (!isAdminRole()) {
        setFlash('danger', 'Akses ditolak. Halaman ini khusus untuk Administrator.');
        redirect('user/dashboard.php');
    }
}

function requireSuperAdmin(): void
{
    requireAdmin();
    if (!isSuperAdmin()) {
        setFlash('danger', 'Akses ditolak. Fitur ini hanya tersedia untuk Super Admin.');
        redirect('admin/index.php');
    }
}

function requireCustomer(): void
{
    requireLogin();
    if (isAdminRole()) {
        redirect('admin/index.php');
    }
}

function getSettings(): array
{
    static $settings = null;

    if ($settings === null) {
        $settings = [];
        try {
            $stmt = getDB()->query('SELECT setting_key, setting_value FROM settings');
            foreach ($stmt->fetchAll() as $row) {
                $settings[$row['setting_key']] = $row['setting_value'];
            }
        } catch (Throwable $e) {
            $settings = [];
        }
    }

    return $settings;
}

function setting(string $key, string $default = ''): string
{
    $all = getSettings();
    return isset($all[$key]) && $all[$key] !== '' ? (string) $all[$key] : $default;
}

function bookingStatusBadge(string $status): string
{
    return match ($status) {
        'Menunggu'     => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
        'Dikonfirmasi' => 'bg-primary-subtle text-primary-emphasis border border-primary-subtle',
        'Selesai'      => 'bg-success-subtle text-success-emphasis border border-success-subtle',
        'Ditolak'      => 'bg-danger-subtle text-danger-emphasis border border-danger-subtle',
        'Dibatalkan'   => 'bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle',
        default        => 'bg-light text-dark',
    };
}

function paymentStatusBadge(string $status): string
{
    return match ($status) {
        'Belum Dibayar'       => 'bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle',
        'Menunggu Verifikasi' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
        'Lunas'               => 'bg-success-subtle text-success-emphasis border border-success-subtle',
        'Ditolak'             => 'bg-danger-subtle text-danger-emphasis border border-danger-subtle',
        'Dikembalikan'        => 'bg-info-subtle text-info-emphasis border border-info-subtle',
        default               => 'bg-light text-dark',
    };
}
