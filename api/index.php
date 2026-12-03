<?php
// Ambil path URL yang diminta pengunjung
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// Jika membuka halaman utama (/), arahkan ke index.php di root
if ($uri === '/' || $uri === '') {
    chdir(dirname(__DIR__));
    require __DIR__ . '/../index.php';
    exit;
}

// Cek apakah file PHP yang diminta ada di folder utama atau subfolder (admin, guru, dll)
$targetFile = realpath(__DIR__ . '/..' . $uri);
$rootDir = realpath(__DIR__ . '/..');

if ($targetFile && strpos($targetFile, $rootDir) === 0 && is_file($targetFile) && pathinfo($targetFile, PATHINFO_EXTENSION) === 'php') {
    // Ubah direktori kerja ke lokasi file asli agar include/require relatif tidak error
    chdir(dirname($targetFile));
    require $targetFile;
    exit;
}

// Jika file tidak ditemukan
http_response_code(404);
echo "404 Not Found";
