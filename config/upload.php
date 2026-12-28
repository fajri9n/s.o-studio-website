<?php
declare(strict_types=1);

/**
 * Mengunggah gambar dengan validasi ekstensi, MIME type, dan ukuran file.
 * Mengembalikan array ['success' => bool, 'path' => string|null, 'error' => string|null]
 */
function uploadImage(array $file, string $subFolder = 'uploads', int $maxBytes = 2097152): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        $errorMessages = [
            UPLOAD_ERR_INI_SIZE   => 'Ukuran file melebihi batas server.',
            UPLOAD_ERR_FORM_SIZE  => 'Ukuran file terlalu besar.',
            UPLOAD_ERR_PARTIAL    => 'File hanya terunggah sebagian.',
            UPLOAD_ERR_NO_FILE    => 'Tidak ada file yang dipilih.',
        ];
        return [
            'success' => false,
            'path'    => null,
            'error'   => $errorMessages[$file['error'] ?? 0] ?? 'Gagal mengunggah file.',
        ];
    }

    if (($file['size'] ?? 0) <= 0 || $file['size'] > $maxBytes) {
        return [
            'success' => false,
            'path'    => null,
            'error'   => 'Ukuran gambar maksimal ' . round($maxBytes / 1048576, 1) . ' MB.',
        ];
    }

    $tmpPath = $file['tmp_name'] ?? '';
    if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
        return ['success' => false, 'path' => null, 'error' => 'File upload tidak valid.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($tmpPath);

    $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    if (!isset($allowedMimes[$mime])) {
        return [
            'success' => false,
            'path'    => null,
            'error'   => 'Format gambar harus JPG, PNG, atau WEBP.',
        ];
    }

    if (@getimagesize($tmpPath) === false) {
        return ['success' => false, 'path' => null, 'error' => 'File bukan gambar yang valid.'];
    }

    $ext = $allowedMimes[$mime];
    $cleanFolder = trim(str_replace(['..', '\\'], ['', '/'], $subFolder), '/');
    $targetDir = __DIR__ . '/../assets/images/' . $cleanFolder;

    if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
        return ['success' => false, 'path' => null, 'error' => 'Gagal membuat direktori penyimpanan.'];
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $ext;
    $destination = $targetDir . '/' . $filename;

    if (!move_uploaded_file($tmpPath, $destination)) {
        return ['success' => false, 'path' => null, 'error' => 'Gagal menyimpan file gambar.'];
    }

    return [
        'success' => true,
        'path'    => 'assets/images/' . $cleanFolder . '/' . $filename,
        'error'   => null,
    ];
}

function deleteUploadedImage(?string $relativePath): void
{
    if ($relativePath === null || $relativePath === '') {
        return;
    }
    if (!str_starts_with($relativePath, 'assets/images/uploads/')) {
        return;
    }
    $fullPath = realpath(__DIR__ . '/../' . $relativePath);
    $baseUploads = realpath(__DIR__ . '/../assets/images/uploads');
    if ($fullPath !== false && $baseUploads !== false && str_starts_with($fullPath, $baseUploads) && is_file($fullPath)) {
        @unlink($fullPath);
    }
}
