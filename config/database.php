<?php
declare(strict_types=1);

// Deteksi lingkungan
$isLocal = in_array($_SERVER['HTTP_HOST'] ?? '', [
    'localhost',
    '127.0.0.1',
    'localhost:8080',
], true);

// Konfigurasi database lokal dan hosting
if ($isLocal) {
    $config = [
        'host'     => 'localhost',
        'name'     => 'barbershop_db',
        'user'     => 'root',
        'pass'     => '',
        'charset'  => 'utf8mb4',
    ];
} else {
    $config = [
        'host'     => getenv('DB_HOST') ?: 'sql103.infinityfree.com',
        'name'     => getenv('DB_NAME') ?: 'if0_43793149_db_sostudio',
        'user'     => getenv('DB_USER') ?: 'if0_43793149',
        'pass'     => getenv('DB_PASS') ?: 'EIzQksRKONY',
        'charset'  => 'utf8mb4',
    ];
}

define('DB_HOST', $config['host']);
define('DB_NAME', $config['name']);
define('DB_USER', $config['user']);
define('DB_PASS', $config['pass']);
define('DB_CHARSET', $config['charset']);

function getDB(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST .
               ';dbname=' . DB_NAME .
               ';charset=' . DB_CHARSET;

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $e) {
            error_log('Database connection error: ' . $e->getMessage());

            http_response_code(500);
            exit('Koneksi database gagal. Periksa konfigurasi database.');
        }
    }

    return $pdo;
}
