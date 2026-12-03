<?php

/** @var mysqli $conn */

include '../../includes/config.php';
header('Content-Type: application/json');
date_default_timezone_set('Asia/Jakarta');

$tgl = date('Y-m-d');

// Ambil semua daftar kelas
$q_kelas = mysqli_query($conn, "SELECT * FROM kelas ORDER BY nama_kelas ASC");
$response = array();

if ($q_kelas && mysqli_num_rows($q_kelas) > 0) {
  while ($k = mysqli_fetch_assoc($q_kelas)) {
    $id_kelas = $k['id_kelas'];

    // 1. Ambil daftar NIS siswa AKTIF di kelas ini
    $q_siswa_aktif = mysqli_query($conn, "SELECT nis FROM siswa WHERE id_kelas = '$id_kelas' AND (status = 'Aktif' OR status = 'aktif')");

    $total_siswa = 0;
    $total_hadir = 0;

    if ($q_siswa_aktif) {
      $total_siswa = mysqli_num_rows($q_siswa_aktif);

      $list_nis = array();
      while ($s = mysqli_fetch_assoc($q_siswa_aktif)) {
        $list_nis[] = "'" . mysqli_real_escape_string($conn, $s['nis']) . "'";
      }

      // 2. Hitung siswa aktif yang sudah absen masuk hari ini
      if (!empty($list_nis)) {
        $string_nis = implode(',', $list_nis);
        $q_hadir = mysqli_query($conn, "SELECT COUNT(DISTINCT nis) as total FROM absensi_siswa 
                                        WHERE id_kelas = '$id_kelas' 
                                        AND tanggal = '$tgl' 
                                        AND jam_masuk IS NOT NULL AND jam_masuk != '00:00:00'
                                        AND nis IN ($string_nis)");
        if ($q_hadir) {
          $d_hadir = mysqli_fetch_assoc($q_hadir);
          $total_hadir = (int)$d_hadir['total'];
        }
      }
    }

    $percent = ($total_siswa > 0) ? round(($total_hadir / $total_siswa) * 100) : 0;

    // Tampung ke array untuk di-encode ke JSON
    $response[] = array(
      'nama_kelas' => $k['nama_kelas'],
      'hadir'      => $total_hadir,
      'total'      => $total_siswa,
      'percent'    => $percent
    );
  }
}

// Kembalikan format JSON
echo json_encode($response);
