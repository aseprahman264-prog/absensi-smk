<?php
// /absensi-smk/includes/config.php

$host = getenv('DB_HOST') ?: "localhost";
$user = getenv('DB_USER') ?: "root";
$pass = getenv('DB_PASS') !== false ? getenv('DB_PASS') : "";
$db   = getenv('DB_NAME') ?: "absensi_smk";
$port = getenv('DB_PORT') ?: 3306;

// Inisialisasi koneksi
$conn = mysqli_init();

if (getenv('DB_HOST')) {
    // Koneksi SSL untuk Aiven (Production Vercel)
    mysqli_ssl_set($conn, NULL, NULL, NULL, NULL, NULL);
    if (!mysqli_real_connect($conn, $host, $user, $pass, $db, (int)$port, NULL, MYSQLI_CLIENT_SSL_DONT_VERIFY_SERVER_CERT)) {
        die("Koneksi ke database gagal: " . mysqli_connect_error());
    }
} else {
    // Koneksi standar untuk XAMPP lokal
    if (!mysqli_real_connect($conn, $host, $user, $pass, $db, (int)$port)) {
        die("Koneksi ke database gagal: " . mysqli_connect_error());
    }
}

// Format waktu Indonesia
date_default_timezone_set('Asia/Jakarta');

// --- FUNGSI TEMA WARNA OTOMATIS ---
function getTemaJurusan($nama_jurusan)
{
    // Ubah ke huruf besar agar pencarian akurat (Case Insensitive)
    $jurusan = strtoupper($nama_jurusan);

    // 1. Logika untuk TKJ (Mencari kata TKJ atau KOMPUTER)
    if (strpos($jurusan, 'TKJ') !== false || strpos($jurusan, 'KOMPUTER') !== false) {
        return [
            'utama' => '#4318FF', // Biru Elegant
            'soft'  => 'rgba(67, 24, 255, 0.1)'
        ];
    }
    // 2. Logika untuk TKR (Mencari kata TKR, KENDARAAN, atau OTOMOTIF)
    elseif (strpos($jurusan, 'TKR') !== false || strpos($jurusan, 'KENDARAAN') !== false || strpos($jurusan, 'OTOMOTIF') !== false) {
        return [
            'utama' => '#FF9100', // Orange Sporty
            'soft'  => 'rgba(255, 145, 0, 0.1)'
        ];
    }
    // 3. Logika untuk RPL (Mencari kata RPL atau PERANGKAT LUNAK)
    elseif (strpos($jurusan, 'RPL') !== false || strpos($jurusan, 'PERANGKAT LUNAK') !== false) {
        return [
            'utama' => '#2D336B', // Navy Modern
            'soft'  => 'rgba(45, 51, 107, 0.1)'
        ];
    }
    // 4. Warna Default (Jika tidak ada yang cocok)
    else {
        return [
            'utama' => '#05CD99', // Hijau Fresh
            'soft'  => 'rgba(5, 205, 153, 0.1)'
        ];
    }
}

function hitungPesanBelumTerbaca($id_penerima, $role_penerima, $conn)
{
    $sql = "SELECT COUNT(*) as total FROM pesan 
            WHERE id_penerima = '$id_penerima' 
            AND role_penerima = '$role_penerima' 
            AND status_pesan = 'unread'";
    $query = mysqli_query($conn, $sql);
    $data = mysqli_fetch_assoc($query);
    return $data['total'];
}
