<?php
include '../../includes/config.php';

/** @var mysqli $conn */

header('Content-Type: application/json');
date_default_timezone_set('Asia/Jakarta');

$tgl_sekarang = date('Y-m-d');

// 1. Hitung TOTAL SISWA AKTIF dari tabel siswa
$q_total_siswa = mysqli_query($conn, "SELECT COUNT(*) as total FROM siswa WHERE status = 'Aktif' OR status = 'aktif'");
$d_total_siswa = mysqli_fetch_assoc($q_total_siswa);
$total_siswa_aktif = (int)($d_total_siswa['total'] ?? 0);

// 2. Hitung SISWA AKTIF HADIR HARI INI
$q_siswa_hadir = mysqli_query($conn, "SELECT COUNT(DISTINCT a.nis) as total 
                                      FROM absensi_siswa a 
                                      JOIN siswa s ON a.nis = s.nis 
                                      WHERE a.tanggal LIKE '$tgl_sekarang%' 
                                      AND (s.status = 'Aktif' OR s.status = 'aktif') 
                                      AND a.jam_masuk IS NOT NULL 
                                      AND a.jam_masuk != '00:00:00'");
$d_siswa_hadir = mysqli_fetch_assoc($q_siswa_hadir);
$siswa_hadir   = (int)($d_siswa_hadir['total'] ?? 0);

// 3. Hitung SISWA AKTIF TERLAMBAT HARI INI
$q_siswa_late  = mysqli_query($conn, "SELECT COUNT(DISTINCT a.nis) as total 
                                      FROM absensi_siswa a 
                                      JOIN siswa s ON a.nis = s.nis 
                                      WHERE a.tanggal LIKE '$tgl_sekarang%' 
                                      AND (s.status = 'Aktif' OR s.status = 'aktif') 
                                      AND LOWER(a.status) LIKE '%terlambat%'");
$d_siswa_late  = mysqli_fetch_assoc($q_siswa_late);
$siswa_late    = (int)($d_siswa_late['total'] ?? 0);

// 4. Hitung SISWA TEPAT WAKTU & ALPA (Sinkron dengan Siswa Aktif)
$siswa_tepat = max(0, $siswa_hadir - $siswa_late);
$siswa_alpa  = max(0, $total_siswa_aktif - $siswa_hadir);

// 5. Hitung STATISTIK GURU
$q_total_guru = mysqli_query($conn, "SELECT COUNT(*) as total FROM guru");
$d_total_guru = mysqli_fetch_assoc($q_total_guru);
$total_guru   = (int)($d_total_guru['total'] ?? 0);

$q_guru_hadir = mysqli_query($conn, "SELECT COUNT(DISTINCT nip) as total FROM absensi_guru WHERE tanggal LIKE '$tgl_sekarang%' AND jam_masuk IS NOT NULL AND jam_masuk != '00:00:00'");
$d_guru_hadir = mysqli_fetch_assoc($q_guru_hadir);
$guru_hadir   = (int)($d_guru_hadir['total'] ?? 0);

// Respon JSON Lengkap dan Sinkron ke Dashboard RFID
echo json_encode([
    'siswa'           => $siswa_hadir,
    'siswa_total'     => $total_siswa_aktif,
    'guru'            => $guru_hadir,
    'guru_total'      => $total_guru,
    'tepat_siswa'     => $siswa_tepat,
    'terlambat_siswa' => $siswa_late,
    'alpa_siswa'      => $siswa_alpa,
    'terlambat'       => $siswa_late, // Kompatibilitas versi lama
    'total'           => $siswa_hadir + $guru_hadir
]);
