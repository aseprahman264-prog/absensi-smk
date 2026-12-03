<?php

/** @var mysqli $conn */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. Ambil ID User dari session, default ke ID 3 (Asep Rahman) jika belum login
$id_session = (isset($_SESSION['id_user'])) ? $_SESSION['id_user'] : 3;

// 2. Query Data Admin
$query_admin = mysqli_query($conn, "SELECT * FROM admin WHERE id_user = '$id_session'");
$g_admin = mysqli_fetch_assoc($query_admin);

// Pastikan $g_admin adalah array agar editor tidak bingung (Type Hinting)
if (!$g_admin) {
    $g_admin = [];
}

// Sekarang akses ini tidak akan memunculkan warning 'Expected int' lagi
$nama_admin   = isset($g_admin['nama_lengkap']) ? $g_admin['nama_lengkap'] : 'Admin';
$foto_admin   = (!empty($g_admin['foto'])) ? $g_admin['foto'] : 'default.png';
$role_admin   = isset($g_admin['role']) ? $g_admin['role'] : 'Staff';

// 3. Query Data Sekolah
$query_school = mysqli_query($conn, "SELECT * FROM setting_sekolah WHERE id_setting = 1");
$g_school = mysqli_fetch_assoc($query_school);

// Set default jika data kosong biar nggak error
$nama_admin   = isset($g_admin['nama_lengkap']) ? $g_admin['nama_lengkap'] : 'Admin';
$foto_admin   = (!empty($g_admin['foto'])) ? $g_admin['foto'] : 'default.png';
$role_admin   = isset($g_admin['role']) ? $g_admin['role'] : 'Staff';
$nama_sekolah = isset($g_school['nama_sekolah']) ? $g_school['nama_sekolah'] : 'Sistem Absensi';
$logo_sekolah = (!empty($g_school['logo_sekolah'])) ? $g_school['logo_sekolah'] : 'default_logo.png';

// Penanda Halaman Aktif
$current_page = basename($_SERVER['PHP_SELF']);
